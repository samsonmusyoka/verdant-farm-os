<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\NotificationService;

final class TaskController extends Controller
{
    public function index(): void
    {
        $farms = Auth::farmIds();
        if (!$farms) {
            $this->view('tasks/index', ['title' => 'Tasks', 'tasks' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'filters' => [], 'canAssign' => false]);
            return;
        }
        $ph = implode(',', array_fill(0, count($farms), '?'));
        $params = $farms;
        $where = ["t.farm_id IN ($ph)"];
        if (!Auth::can('tasks.assign')) {
            $uid = (int) Auth::id();
            $where[] = 'EXISTS (SELECT 1 FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ? LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id WHERE ta.task_id = t.id AND (ta.user_id = ? OR cm.employee_id IS NOT NULL))';
            $params[] = $uid;
            $params[] = $uid;
        }
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => in_array((string) ($_GET['status'] ?? ''), ['pending', 'in_progress', 'completed', 'cancelled'], true) ? (string) $_GET['status'] : '',
            'priority' => in_array((string) ($_GET['priority'] ?? ''), ['low', 'medium', 'high', 'urgent'], true) ? (string) $_GET['priority'] : '',
        ];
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
                          WHERE ta.task_id = t.id), 'Unassigned') AS assignees
             FROM tasks t JOIN farms f ON f.id = t.farm_id WHERE $whereSql
             ORDER BY FIELD(t.status,'in_progress','pending','completed','cancelled'), t.due_date ASC, t.id DESC LIMIT $perPage OFFSET $offset",
            $params
        );
        $this->view('tasks/index', [
            'title' => 'Tasks', 'tasks' => $tasks, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => $filters, 'canAssign' => Auth::can('tasks.assign'), 'canCreate' => Auth::can('tasks.create'),
            'canComplete' => Auth::can('tasks.complete'),
            'farmOptions' => DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . implode(',', array_fill(0, count($farms), '?')) . ') ORDER BY name', $farms),
            'userOptions' => Auth::can('tasks.assign') ? DB::fetchAll('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name') : [],
            'crewOptions' => Auth::can('tasks.assign') ? DB::fetchAll('SELECT id, name FROM crews WHERE farm_id IN (' . implode(',', array_fill(0, count($farms), '?')) . ') ORDER BY name', $farms) : [],
            'sopOptions' => DB::fetchAll('SELECT id, title FROM sop_documents WHERE farm_id IN (' . implode(',', array_fill(0, count($farms), '?')) . ') ORDER BY title', $farms),
        ]);
    }

    public function show(string $id = ''): void
    {
        $task = $this->accessibleTask((int) $id);
        $assignees = DB::fetchAll('SELECT ta.*, u.name AS user_name, c.name AS crew_name FROM task_assignments ta LEFT JOIN users u ON u.id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id WHERE ta.task_id = ?', [(int) $id]);
        $logs = DB::fetchAll('SELECT tl.*, e.name AS employee_name FROM time_logs tl JOIN employees e ON e.id = tl.employee_id WHERE tl.task_id = ? ORDER BY tl.work_date DESC', [(int) $id]);
        $sop = $task['sop_document_id'] ? DB::fetch('SELECT * FROM sop_documents WHERE id = ?', [(int) $task['sop_document_id']]) : null;
        $this->view('tasks/show', [
            'title' => $task['title'], 'task' => $task, 'assignees' => $assignees, 'logs' => $logs, 'sop' => $sop,
            'canComplete' => Auth::can('tasks.complete'), 'canAssign' => Auth::can('tasks.assign'),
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
        $userId = (int) ($post['assign_user_id'] ?? 0);
        $crewId = (int) ($post['assign_crew_id'] ?? 0);
        if ($data['farm_id'] && !in_array($data['farm_id'], Auth::farmIds(), true)) {
            $errors['farm_id'] = 'You do not have access to the selected farm.';
        }
        if ($errors) {
            $this->failValidation($errors, $post, 'Task could not be created.', '/tasks');
        }
        try {
            $taskId = DB::transaction(static function () use ($data, $userId, $crewId): int {
                $data['created_by'] = Auth::id();
                $data['updated_by'] = Auth::id();
                $id = DB::insert('tasks', $data);
                if ($userId > 0) {
                    DB::insert('task_assignments', ['task_id' => $id, 'user_id' => $userId, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                }
                if ($crewId > 0) {
                    DB::insert('task_assignments', ['task_id' => $id, 'crew_id' => $crewId, 'assigned_by' => Auth::id(), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
                }
                AuditService::log('create', 'task', $id, null, array_merge($data, ['id' => $id, 'assign_user_id' => $userId, 'assign_crew_id' => $crewId]));
                return $id;
            });
            if ($userId > 0) {
                NotificationService::notify($userId, 'task_assigned', 'New task assigned: ' . $data['title'], 'Due ' . fmt_date($data['due_date']) . ' · ' . pretty_label($data['priority']) . ' priority.', '/tasks/' . $taskId, $data['farm_id']);
            }
            if ($crewId > 0) {
                $members = DB::fetchAll('SELECT e.user_id FROM crew_members cm JOIN employees e ON e.id = cm.employee_id WHERE cm.crew_id = ? AND e.user_id IS NOT NULL', [$crewId]);
                foreach ($members as $member) {
                    if ((int) $member['user_id'] !== $userId) {
                        NotificationService::notify((int) $member['user_id'], 'task_assigned', 'New crew task: ' . $data['title'], 'Due ' . fmt_date($data['due_date']) . '.', '/tasks/' . $taskId, $data['farm_id']);
                    }
                }
            }
            $this->flashSuccess('Task created' . (($userId || $crewId) ? ' and assignees notified.' : '.'));
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks');
    }

    public function complete(string $id = ''): void
    {
        try {
            $task = $this->accessibleTask((int) $id);
            if ($task['status'] === 'completed') {
                $this->flashSuccess('Task was already completed.');
                $this->redirect('/tasks');
            }
            DB::update('tasks', ['status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'updated_by' => Auth::id()], 'id = ?', [(int) $id]);
            $hours = (float) request()->post('hours', 0);
            if ($hours > 0) {
                $empId = DB::fetchColumn('SELECT id FROM employees WHERE user_id = ? LIMIT 1', [Auth::id()]);
                if ($empId) {
                    DB::insert('time_logs', [
                        'farm_id' => (int) $task['farm_id'], 'task_id' => (int) $id, 'employee_id' => (int) $empId, 'user_id' => Auth::id(),
                        'work_date' => date('Y-m-d'), 'hours' => $hours, 'hourly_rate' => (float) DB::fetchColumn('SELECT hourly_rate FROM employees WHERE id = ?', [(int) $empId]),
                        'description' => 'Time logged on task: ' . $task['title'], 'approved' => 0, 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
                    ]);
                }
            }
            if (!empty($task['created_by']) && (int) $task['created_by'] !== (int) Auth::id()) {
                NotificationService::notify((int) $task['created_by'], 'task_completed', 'Task completed: ' . $task['title'], (Auth::user()['name'] ?? 'A team member') . ' marked this task complete.', '/tasks/' . (int) $id, (int) $task['farm_id']);
            }
            AuditService::log('update', 'task', (int) $id, ['status' => $task['status']], ['status' => 'completed', 'completed_at' => date('Y-m-d H:i:s')]);
            $this->flashSuccess('Task marked complete.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/tasks');
    }

    public function updateStatus(string $id = ''): void
    {
        try {
            $task = $this->accessibleTask((int) $id);
            $status = (string) request()->post('status', '');
            if (!in_array($status, ['pending', 'in_progress', 'cancelled'], true)) {
                throw new \RuntimeException('Invalid status transition.');
            }
            DB::update('tasks', ['status' => $status, 'updated_by' => Auth::id()], 'id = ?', [(int) $id]);
            AuditService::log('update', 'task', (int) $id, ['status' => $task['status']], ['status' => $status]);
            $this->flashSuccess('Task status updated to ' . pretty_label($status) . '.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/tasks');
    }

    public function destroy(string $id = ''): void
    {
        try {
            $task = $this->accessibleTask((int) $id);
            DB::transaction(static function () use ($id, $task): void {
                DB::execute('DELETE FROM task_assignments WHERE task_id = ?', [(int) $id]);
                DB::delete('tasks', 'id = ?', [(int) $id]);
                AuditService::log('delete', 'task', (int) $id, $task, null);
            });
            $this->flashSuccess('Task deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/tasks');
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
