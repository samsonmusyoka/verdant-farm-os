<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\NotificationService;

final class TaskController extends Controller
{
    private const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];
    private const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public function index(): void
    {
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => in_array((string) ($_GET['status'] ?? ''), self::STATUSES, true) ? (string) $_GET['status'] : '',
            'priority' => in_array((string) ($_GET['priority'] ?? ''), self::PRIORITIES, true) ? (string) $_GET['priority'] : '',
            'overdue' => ($_GET['overdue'] ?? '') === '1' ? '1' : '',
        ];
        $emptyCounts = array_fill_keys(array_merge(['all', 'overdue'], self::STATUSES), 0);
        $farms = Auth::farmIds();
        if (!$farms) {
            $this->view('tasks/index', [
                'title' => 'Tasks', 'tasks' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'filters' => $filters,
                'statusCounts' => $emptyCounts, 'canAssign' => false, 'canCreate' => false, 'canComplete' => false,
                'farmOptions' => [], 'userOptions' => [], 'crewOptions' => [], 'sopOptions' => [],
            ]);
            return;
        }
        $ph = implode(',', array_fill(0, count($farms), '?'));
        $baseWhere = ["t.farm_id IN ($ph)"];
        $baseParams = $farms;
        if (!Auth::can('tasks.assign')) {
            $uid = (int) Auth::id();
            $baseWhere[] = 'EXISTS (SELECT 1 FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ? LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id WHERE ta.task_id = t.id AND (ta.user_id = ? OR cm.employee_id IS NOT NULL))';
            $baseParams[] = $uid;
            $baseParams[] = $uid;
        }
        $params = $baseParams;
        // Status counters ignore list filters so the chips always reflect workload.
        $baseWhereSql = implode(' AND ', $baseWhere);
        $countsRow = DB::fetch(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(t.status = 'pending'), 0) AS pending,
                    COALESCE(SUM(t.status = 'in_progress'), 0) AS in_progress,
                    COALESCE(SUM(t.status = 'completed'), 0) AS completed,
                    COALESCE(SUM(t.status = 'cancelled'), 0) AS cancelled,
                    COALESCE(SUM(t.status IN ('pending','in_progress') AND t.due_date < CURDATE()), 0) AS overdue
             FROM tasks t WHERE $baseWhereSql",
            $baseParams
        ) ?: [];
        $statusCounts = [
            'all' => (int) ($countsRow['total'] ?? 0),
            'pending' => (int) ($countsRow['pending'] ?? 0),
            'in_progress' => (int) ($countsRow['in_progress'] ?? 0),
            'completed' => (int) ($countsRow['completed'] ?? 0),
            'cancelled' => (int) ($countsRow['cancelled'] ?? 0),
            'overdue' => (int) ($countsRow['overdue'] ?? 0),
        ];

        $where = $baseWhere;
        if ($filters['q'] !== '') {
            $where[] = '(t.title LIKE ? OR t.description LIKE ? OR t.category LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if ($filters['status'] !== '') {
            $where[] = 't.status = ?';
            $params[] = $filters['status'];
        }
        if ($filters['priority'] !== '') {
            $where[] = 't.priority = ?';
            $params[] = $filters['priority'];
        }
        if ($filters['overdue'] === '1') {
            $where[] = "t.status IN ('pending','in_progress') AND t.due_date < CURDATE()";
        }
        $whereSql = implode(' AND ', $where);
        $perPage = 12;
        $total = (int) DB::fetchColumn("SELECT COUNT(*) FROM tasks t WHERE $whereSql", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        $tasks = DB::fetchAll(
            "SELECT t.*, f.name AS farm_name,
                COALESCE((SELECT GROUP_CONCAT(DISTINCT COALESCE(u.name, c.name) ORDER BY COALESCE(u.name, c.name) SEPARATOR ', ')
                          FROM task_assignments ta LEFT JOIN users u ON u.id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id
                          WHERE ta.task_id = t.id), 'Unassigned') AS assignees,
                (SELECT COUNT(*) FROM task_assignments ta WHERE ta.task_id = t.id) AS assignee_count
             FROM tasks t JOIN farms f ON f.id = t.farm_id WHERE $whereSql
             ORDER BY FIELD(t.status,'in_progress','pending','completed','cancelled'), t.due_date ASC, t.id DESC LIMIT $perPage OFFSET $offset",
            $params
        );
        $farmPh = implode(',', array_fill(0, count($farms), '?'));
        $this->view('tasks/index', [
            'title' => 'Tasks', 'tasks' => $tasks, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => $filters, 'statusCounts' => $statusCounts,
            'canAssign' => Auth::can('tasks.assign'), 'canCreate' => Auth::can('tasks.create'),
            'canComplete' => Auth::can('tasks.complete'),
            'farmOptions' => DB::fetchAll("SELECT id, name FROM farms WHERE id IN ($farmPh) ORDER BY name", $farms),
            'userOptions' => Auth::can('tasks.assign') ? DB::fetchAll('SELECT id, name, email, job_title FROM users WHERE is_active = 1 ORDER BY name') : [],
            'crewOptions' => Auth::can('tasks.assign') ? DB::fetchAll("SELECT c.id, c.name, f.name AS farm_name FROM crews c JOIN farms f ON f.id = c.farm_id WHERE c.farm_id IN ($farmPh) ORDER BY c.name", $farms) : [],
            'sopOptions' => DB::fetchAll("SELECT id, title FROM sop_documents WHERE farm_id IN ($farmPh) ORDER BY title", $farms),
        ]);
    }

    public function show(string $id = ''): void
    {
        $task = $this->accessibleTask((int) $id);
        $assignees = DB::fetchAll(
            'SELECT ta.*, u.name AS user_name, u.email AS user_email, c.name AS crew_name
             FROM task_assignments ta LEFT JOIN users u ON u.id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id
             WHERE ta.task_id = ? ORDER BY ta.id',
            [(int) $id]
        );
        $logs = DB::fetchAll('SELECT tl.*, e.name AS employee_name FROM time_logs tl JOIN employees e ON e.id = tl.employee_id WHERE tl.task_id = ? ORDER BY tl.work_date DESC', [(int) $id]);
        $sop = $task['sop_document_id'] ? DB::fetch('SELECT * FROM sop_documents WHERE id = ?', [(int) $task['sop_document_id']]) : null;
        $farms = Auth::farmIds();
        $farmPh = $farms ? implode(',', array_fill(0, count($farms), '?')) : '0';
        $canAssign = Auth::can('tasks.assign');
        $this->view('tasks/show', [
            'title' => $task['title'], 'task' => $task, 'assignees' => $assignees, 'logs' => $logs, 'sop' => $sop,
            'canComplete' => Auth::can('tasks.complete'), 'canAssign' => $canAssign,
            'userOptions' => $canAssign ? DB::fetchAll('SELECT id, name, email FROM users WHERE is_active = 1 ORDER BY name') : [],
            'crewOptions' => $canAssign && $farms ? DB::fetchAll("SELECT c.id, c.name, f.name AS farm_name FROM crews c JOIN farms f ON f.id = c.farm_id WHERE c.farm_id IN ($farmPh) ORDER BY c.name", $farms) : [],
        ]);
    }

    public function store(): void
    {
        $post = $_POST;
        $data = [
            'farm_id' => (int) ($post['farm_id'] ?? 0), 'title' => trim((string) ($post['title'] ?? '')),
            'description' => trim((string) ($post['description'] ?? '')) ?: null,
            'category' => trim((string) ($post['category'] ?? '')) ?: null,
            'priority' => (string) ($post['priority'] ?? 'medium'), 'due_date' => trim((string) ($post['due_date'] ?? '')),
            'status' => in_array((string) ($post['status'] ?? 'pending'), ['pending', 'in_progress'], true) ? (string) ($post['status'] ?? 'pending') : 'pending',
            'planting_id' => (int) ($post['planting_id'] ?? 0) ?: null, 'sop_document_id' => (int) ($post['sop_document_id'] ?? 0) ?: null,
        ];
        $errors = Validator::validate($data, [
            'farm_id' => 'required|integer|exists:farms,id', 'title' => 'required|max:180', 'description' => 'nullable|max:4000',
            'category' => 'nullable|max:80', 'priority' => 'required|in:low,medium,high,urgent', 'due_date' => 'required|date',
            'planting_id' => 'nullable|integer|exists:plantings,id', 'sop_document_id' => 'nullable|integer|exists:sop_documents,id',
        ], ['farm_id' => 'Farm', 'due_date' => 'Due date', 'planting_id' => 'Planting', 'sop_document_id' => 'SOP']);
        $farms = Auth::farmIds();
        $userIds = $this->idList($post['assign_user_ids'] ?? [], $post['assign_user_id'] ?? null);
        $crewIds = $this->idList($post['assign_crew_ids'] ?? [], $post['assign_crew_id'] ?? null);
        if ($data['farm_id'] && !in_array($data['farm_id'], $farms, true)) {
            $errors['farm_id'] = 'You do not have access to the selected farm.';
        }
        $validUsers = [];
        if ($userIds) {
            $ph = implode(',', array_fill(0, count($userIds), '?'));
            $validUsers = array_map('intval', array_column(DB::fetchAll("SELECT id FROM users WHERE is_active = 1 AND id IN ($ph)", $userIds), 'id'));
            if (count($validUsers) !== count($userIds)) {
                $errors['assign_user_ids'] = 'One or more selected people are not active users.';
            }
        }
        $validCrews = [];
        if ($crewIds) {
            if (!$farms) {
                $errors['assign_crew_ids'] = 'You cannot assign crews.';
            } else {
                $farmPh = implode(',', array_fill(0, count($farms), '?'));
                $crewPh = implode(',', array_fill(0, count($crewIds), '?'));
                $validCrews = array_map('intval', array_column(DB::fetchAll("SELECT id FROM crews WHERE farm_id IN ($farmPh) AND id IN ($crewPh)", array_merge($farms, $crewIds)), 'id'));
                if (count($validCrews) !== count($crewIds)) {
                    $errors['assign_crew_ids'] = 'One or more selected crews are not available on your farms.';
                }
            }
        }
        if ($errors) {
            $this->failValidation($errors, $post, 'Task could not be created.', '/tasks');
        }
        try {
            $taskId = DB::transaction(static function () use ($data, $validUsers, $validCrews): int {
                $data['created_by'] = Auth::id();
                $data['updated_by'] = Auth::id();
                $id = DB::insert('tasks', $data);
                foreach ($validUsers as $uid) {
                    DB::insert('task_assignments', ['task_id' => $id, 'user_id' => $uid, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                }
                foreach ($validCrews as $cid) {
                    DB::insert('task_assignments', ['task_id' => $id, 'crew_id' => $cid, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                }
                AuditService::log('create', 'task', $id, null, array_merge($data, ['id' => $id, 'assign_user_ids' => $validUsers, 'assign_crew_ids' => $validCrews]));
                return $id;
            });
            $notified = $this->notifyAssignees($taskId, $data['title'], $data['due_date'], $data['priority'], (int) $data['farm_id'], $validUsers, $validCrews);
            $this->flashSuccess('Task created' . ($notified > 0 ? ' — ' . $notified . ' assignee(s) notified.' : '.'));
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks');
    }

    public function addAssignees(string $id = ''): void
    {
        $taskId = (int) $id;
        try {
            $task = $this->accessibleTask($taskId);
            if (in_array($task['status'], ['completed', 'cancelled'], true)) {
                throw new \RuntimeException('Reopen the task before adding assignees.');
            }
            $post = $_POST;
            $userIds = $this->idList($post['assign_user_ids'] ?? [], $post['assign_user_id'] ?? null);
            $crewIds = $this->idList($post['assign_crew_ids'] ?? [], $post['assign_crew_id'] ?? null);
            if (!$userIds && !$crewIds) {
                throw new \RuntimeException('Choose at least one person or crew to assign.');
            }
            $existingUsers = array_map('intval', array_column(DB::fetchAll('SELECT user_id FROM task_assignments WHERE task_id = ? AND user_id IS NOT NULL', [$taskId]), 'user_id'));
            $existingCrews = array_map('intval', array_column(DB::fetchAll('SELECT crew_id FROM task_assignments WHERE task_id = ? AND crew_id IS NOT NULL', [$taskId]), 'crew_id'));
            $addedUsers = [];
            $addedCrews = [];
            if ($userIds) {
                $ph = implode(',', array_fill(0, count($userIds), '?'));
                $valid = array_map('intval', array_column(DB::fetchAll("SELECT id FROM users WHERE is_active = 1 AND id IN ($ph)", $userIds), 'id'));
                foreach ($valid as $uid) {
                    if (in_array($uid, $existingUsers, true)) {
                        continue;
                    }
                    DB::insert('task_assignments', ['task_id' => $taskId, 'user_id' => $uid, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                    $addedUsers[] = $uid;
                    $existingUsers[] = $uid;
                }
            }
            if ($crewIds) {
                $farms = Auth::farmIds();
                if ($farms) {
                    $farmPh = implode(',', array_fill(0, count($farms), '?'));
                    $crewPh = implode(',', array_fill(0, count($crewIds), '?'));
                    $valid = array_map('intval', array_column(DB::fetchAll("SELECT id FROM crews WHERE farm_id IN ($farmPh) AND id IN ($crewPh)", array_merge($farms, $crewIds)), 'id'));
                    foreach ($valid as $cid) {
                        if (in_array($cid, $existingCrews, true)) {
                            continue;
                        }
                        DB::insert('task_assignments', ['task_id' => $taskId, 'crew_id' => $cid, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                        $addedCrews[] = $cid;
                        $existingCrews[] = $cid;
                    }
                }
            }
            if (!$addedUsers && !$addedCrews) {
                throw new \RuntimeException('Those people or crews are already assigned to this task.');
            }
            $notified = $this->notifyAssignees($taskId, (string) $task['title'], (string) $task['due_date'], (string) $task['priority'], (int) $task['farm_id'], $addedUsers, $addedCrews);
            AuditService::log('update', 'task', $taskId, null, ['assignees_added' => ['users' => $addedUsers, 'crews' => $addedCrews]]);
            $this->flashSuccess('Assignee(s) added' . ($notified > 0 ? ' and notified.' : '.'));
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks/' . $taskId);
    }

    public function removeAssignee(string $id = '', string $assignmentId = ''): void
    {
        $taskId = (int) $id;
        try {
            $this->accessibleTask($taskId);
            $row = DB::fetch(
                'SELECT ta.*, u.name AS user_name, c.name AS crew_name FROM task_assignments ta
                 LEFT JOIN users u ON u.id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id
                 WHERE ta.id = ? AND ta.task_id = ?',
                [(int) $assignmentId, $taskId]
            );
            if (!$row) {
                throw new \RuntimeException('Assignment not found on this task.');
            }
            DB::delete('task_assignments', 'id = ?', [(int) $assignmentId]);
            $label = (string) ($row['user_name'] ?? $row['crew_name'] ?? 'Assignee');
            AuditService::log('update', 'task', $taskId, ['assignee' => $label], ['assignee_removed' => $label]);
            $this->flashSuccess('Assignee removed: ' . $label . '.');
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks/' . $taskId);
    }

    public function start(string $id = ''): void
    {
        $taskId = (int) $id;
        try {
            $task = $this->accessibleTask($taskId);
            if ($task['status'] === 'in_progress') {
                $this->flashSuccess('Task is already in progress.');
                $this->back('/tasks');
            }
            if ($task['status'] !== 'pending') {
                throw new \RuntimeException('Only pending tasks can be started. Reopen the task first.');
            }
            DB::update('tasks', ['status' => 'in_progress', 'completed_at' => null, 'updated_by' => Auth::id()], 'id = ?', [$taskId]);
            AuditService::log('update', 'task', $taskId, ['status' => $task['status']], ['status' => 'in_progress']);
            $this->flashSuccess('Task started — status is now In progress.');
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/tasks');
    }

    public function complete(string $id = ''): void
    {
        $taskId = (int) $id;
        try {
            $task = $this->accessibleTask($taskId);
            if ($task['status'] === 'completed') {
                $this->flashSuccess('Task was already completed.');
                $this->redirect('/tasks');
            }
            if ($task['status'] === 'cancelled') {
                throw new \RuntimeException('This task is cancelled. Reopen it before completing.');
            }
            $now = date('Y-m-d H:i:s');
            DB::update('tasks', ['status' => 'completed', 'completed_at' => $now, 'updated_by' => Auth::id()], 'id = ?', [$taskId]);
            $hours = (float) request()->post('hours', 0);
            if ($hours > 0) {
                $empId = DB::fetchColumn('SELECT id FROM employees WHERE user_id = ? LIMIT 1', [Auth::id()]);
                if ($empId) {
                    DB::insert('time_logs', [
                        'farm_id' => (int) $task['farm_id'], 'task_id' => $taskId, 'employee_id' => (int) $empId, 'user_id' => Auth::id(),
                        'work_date' => date('Y-m-d'), 'hours' => $hours, 'hourly_rate' => (float) DB::fetchColumn('SELECT hourly_rate FROM employees WHERE id = ?', [(int) $empId]),
                        'description' => 'Time logged on task: ' . $task['title'], 'approved' => 0, 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
                    ]);
                }
            }
            if (!empty($task['created_by']) && (int) $task['created_by'] !== (int) Auth::id()) {
                NotificationService::notify((int) $task['created_by'], 'task_completed', 'Task completed: ' . $task['title'], (Auth::user()['name'] ?? 'A team member') . ' marked this task complete.', '/tasks/' . $taskId, (int) $task['farm_id']);
            }
            AuditService::log('update', 'task', $taskId, ['status' => $task['status']], ['status' => 'completed', 'completed_at' => $now]);
            $this->flashSuccess('Task marked complete.');
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/tasks');
    }

    public function updateStatus(string $id = ''): void
    {
        $taskId = (int) $id;
        try {
            $task = $this->accessibleTask($taskId);
            $status = (string) request()->post('status', '');
            if (!in_array($status, self::STATUSES, true)) {
                throw new \RuntimeException('Invalid status transition.');
            }
            if ($status === $task['status']) {
                $this->flashSuccess('Status unchanged — the task is already ' . pretty_label($status) . '.');
                $this->back('/tasks');
            }
            $now = date('Y-m-d H:i:s');
            $update = ['status' => $status, 'updated_by' => Auth::id()];
            $update['completed_at'] = $status === 'completed' ? $now : null;
            DB::update('tasks', $update, 'id = ?', [$taskId]);
            if ($status === 'completed' && !empty($task['created_by']) && (int) $task['created_by'] !== (int) Auth::id()) {
                NotificationService::notify((int) $task['created_by'], 'task_completed', 'Task completed: ' . $task['title'], (Auth::user()['name'] ?? 'A team member') . ' marked this task complete.', '/tasks/' . $taskId, (int) $task['farm_id']);
            }
            if ($status === 'cancelled' || $task['status'] === 'cancelled') {
                $assignees = DB::fetchAll('SELECT ta.user_id, c.name AS crew_name FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id WHERE ta.task_id = ?', [$taskId]);
                $label = $status === 'cancelled' ? 'Task cancelled: ' : 'Task reopened: ';
                $body = $status === 'cancelled' ? 'This task was cancelled by ' . (Auth::user()['name'] ?? 'a manager') . '.' : 'This task is active again (' . pretty_label($status) . ').';
                foreach ($assignees as $a) {
                    if (!empty($a['user_id']) && (int) $a['user_id'] !== (int) Auth::id()) {
                        NotificationService::notify((int) $a['user_id'], 'task_assigned', $label . $task['title'], $body, '/tasks/' . $taskId, (int) $task['farm_id']);
                    }
                }
            }
            AuditService::log('update', 'task', $taskId, ['status' => $task['status']], ['status' => $status, 'completed_at' => $update['completed_at']]);
            $message = match ($status) {
                'completed' => 'Task marked complete.',
                'cancelled' => 'Task cancelled.',
                'in_progress' => 'Task moved to In progress.',
                default => 'Task reopened and set back to Pending.',
            };
            $this->flashSuccess($message);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/tasks');
    }

    public function destroy(string $id = ''): void
    {
        $taskId = (int) $id;
        try {
            $task = $this->accessibleTask($taskId);
            if ((int) DB::fetchColumn('SELECT COUNT(*) FROM time_logs WHERE task_id = ?', [$taskId]) > 0) {
                $this->flashError('This task has time logs and cannot be deleted. Cancel the task instead.');
                $this->redirect('/tasks/' . $taskId);
            }
            DB::transaction(static function () use ($taskId, $task): void {
                DB::execute('DELETE FROM task_assignments WHERE task_id = ?', [$taskId]);
                DB::delete('tasks', 'id = ?', [$taskId]);
                AuditService::log('delete', 'task', $taskId, $task, null);
            });
            $this->flashSuccess('Task deleted.');
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks');
    }

    /**
     * Normalise a scalar/array of ids from form input into a unique list of positive ints.
     * @param mixed $multiple
     * @param mixed $single
     * @return int[]
     */
    private function idList(mixed $multiple, mixed $single = null): array
    {
        $raw = [];
        if (is_array($multiple)) {
            $raw = $multiple;
        } elseif ($multiple !== null && $multiple !== '') {
            $raw[] = $multiple;
        }
        if ($single !== null && $single !== '') {
            $raw[] = $single;
        }
        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    /**
     * Notify directly assigned users and crew members; returns the number of people notified.
     * @param int[] $userIds
     * @param int[] $crewIds
     */
    private function notifyAssignees(int $taskId, string $title, string $dueDate, string $priority, int $farmId, array $userIds, array $crewIds): int
    {
        $people = [];
        foreach ($userIds as $uid) {
            $people[(int) $uid] = true;
        }
        foreach ($crewIds as $cid) {
            $members = DB::fetchAll('SELECT e.user_id FROM crew_members cm JOIN employees e ON e.id = cm.employee_id WHERE cm.crew_id = ? AND e.user_id IS NOT NULL', [$cid]);
            foreach ($members as $member) {
                $people[(int) $member['user_id']] = true;
            }
        }
        unset($people[(int) Auth::id()]);
        foreach (array_keys($people) as $uid) {
            NotificationService::notify($uid, 'task_assigned', 'New task assigned: ' . $title, 'Due ' . fmt_date($dueDate) . ' · ' . pretty_label($priority) . ' priority.', '/tasks/' . $taskId, $farmId);
        }
        return count($people);
    }

    /** Fetch a task the current user is allowed to see (farm + assignee scoping). */
    private function accessibleTask(int $id): array
    {
        $task = DB::fetch('SELECT t.*, f.name AS farm_name FROM tasks t JOIN farms f ON f.id = t.farm_id WHERE t.id = ?', [$id]);
        if (!$task || !in_array((int) $task['farm_id'], Auth::farmIds(), true)) {
            abort(404, 'Task not found.');
        }
        if (!Auth::can('tasks.assign')) {
            $uid = (int) Auth::id();
            $ok = (int) DB::fetchColumn(
                'SELECT COUNT(*) FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ? LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id WHERE ta.task_id = ? AND (ta.user_id = ? OR cm.employee_id IS NOT NULL)',
                [$uid, $id, $uid]
            );
            if ($ok === 0) {
                abort(403, 'This task is not assigned to you.');
            }
        }
        return $task;
    }
}
