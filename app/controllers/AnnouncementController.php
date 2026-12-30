<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use App\Services\AnnouncementService;
use App\Services\AuditService;

final class AnnouncementController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $canPublish = Auth::can('announcements.publish');
        $rows = AnnouncementService::visibleFor($user);
        $readIds = array_fill_keys(array_map('intval', array_column(DB::fetchAll('SELECT announcement_id FROM announcement_reads WHERE user_id = ?', [(int) $user['id']]), 'announcement_id')), true);
        foreach ($rows as &$row) {
            $row['is_read'] = isset($readIds[(int) $row['id']]);
            $row['stats'] = $canPublish ? AnnouncementService::readStats($row) : null;
        }
        unset($row);
        $this->view('announcements/index', [
            'title' => 'Announcements', 'announcements' => $rows,
            'canCreate' => Auth::can('announcements.create'), 'canPublish' => $canPublish, 'canDelete' => Auth::can('announcements.delete'),
        ]);
    }

    public function create(): void
    {
        $this->view('announcements/form', [
            'title' => 'New announcement', 'announcement' => null,
            'roles' => DB::fetchAll('SELECT id, name FROM roles ORDER BY name'),
            'farms' => DB::fetchAll('SELECT id, name FROM farms ORDER BY name'),
            'users' => DB::fetchAll('SELECT id, name, email FROM users WHERE is_active = 1 ORDER BY name'),
            'errors' => $_SESSION['_errors'] ?? [],
        ]);
        unset($_SESSION['_errors']);
    }

    public function store(): void
    {
        $data = $this->payload();
        $errors = $this->validatePayload($data);
        if ($errors) {
            $this->failValidation($errors, $_POST, 'Announcement could not be saved.', '/announcements/create');
        }
        $action = (string) request()->post('submit_action', 'draft');
        $data['status'] = 'draft';
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        $attachment = $this->handleAttachment();
        if ($attachment !== null) {
            $data['attachment_path'] = $attachment;
        }
        $id = DB::insert('announcements', $data);
        AuditService::log('create', 'announcement', $id, null, $data);
        if ($action === 'publish') {
            AnnouncementService::publish($id, true);
            $this->flashSuccess('Announcement published and notifications delivered.');
        } elseif ($action === 'schedule') {
            DB::update('announcements', ['status' => 'scheduled', 'updated_by' => Auth::id()], 'id = ?', [$id]);
            $this->flashSuccess('Announcement scheduled for ' . fmt_date($data['publish_at'], 'M j, Y H:i') . '.');
        } else {
            $this->flashSuccess('Draft saved.');
        }
        $this->redirect('/announcements/' . $id);
    }

    public function show(string $id = ''): void
    {
        $announcement = DB::fetch('SELECT a.*, u.name AS author_name FROM announcements a LEFT JOIN users u ON u.id = a.created_by WHERE a.id = ?', [(int) $id]);
        if (!$announcement) {
            abort(404, 'Announcement not found.');
        }
        $canPublish = Auth::can('announcements.publish');
        if (!$canPublish && ($announcement['status'] !== 'published' || !AnnouncementService::targetsUser($announcement, Auth::user(), Auth::farmIds()))) {
            abort(404, 'Announcement not found.');
        }
        AnnouncementService::markRead((int) $id, (int) Auth::id());
        $stats = $canPublish ? AnnouncementService::readStats($announcement) : null;
        $this->view('announcements/show', [
            'title' => $announcement['title'], 'announcement' => $announcement, 'stats' => $stats,
            'canPublish' => $canPublish, 'canCreate' => Auth::can('announcements.create'), 'canDelete' => Auth::can('announcements.delete'),
        ]);
    }

    public function edit(string $id = ''): void
    {
        $announcement = DB::fetch('SELECT * FROM announcements WHERE id = ?', [(int) $id]);
        if (!$announcement) {
            abort(404, 'Announcement not found.');
        }
        if (!Auth::can('announcements.create') && !Auth::can('announcements.publish')) {
            abort(403);
        }
        $this->view('announcements/form', [
            'title' => 'Edit announcement', 'announcement' => $announcement,
            'roles' => DB::fetchAll('SELECT id, name FROM roles ORDER BY name'),
            'farms' => DB::fetchAll('SELECT id, name FROM farms ORDER BY name'),
            'users' => DB::fetchAll('SELECT id, name, email FROM users WHERE is_active = 1 ORDER BY name'),
            'errors' => $_SESSION['_errors'] ?? [],
        ]);
        unset($_SESSION['_errors']);
    }

    public function update(string $id = ''): void
    {
        $announcement = DB::fetch('SELECT * FROM announcements WHERE id = ?', [(int) $id]);
        if (!$announcement) {
            abort(404, 'Announcement not found.');
        }
        $data = $this->payload();
        $errors = $this->validatePayload($data);
        if ($errors) {
            $this->failValidation($errors, $_POST, 'Announcement could not be saved.', '/announcements/' . (int) $id . '/edit');
        }
        $action = (string) request()->post('submit_action', 'save');
        $data['updated_by'] = Auth::id();
        $attachment = $this->handleAttachment();
        if ($attachment !== null) {
            $data['attachment_path'] = $attachment;
        }
        // Preserve publication state for already-live announcements; drafts can be published or scheduled now.
        if (in_array($announcement['status'], ['published', 'archived'], true)) {
            $data['status'] = $announcement['status'];
            DB::update('announcements', $data, 'id = ?', [(int) $id]);
        } else {
            $data['status'] = $action === 'schedule' ? 'scheduled' : 'draft';
            DB::update('announcements', $data, 'id = ?', [(int) $id]);
            if ($action === 'publish') {
                AnnouncementService::publish((int) $id, true);
            }
        }
        AuditService::log('update', 'announcement', (int) $id, $announcement, $data);
        $this->flashSuccess($action === 'publish' ? 'Announcement saved and published.' : 'Announcement saved.');
        $this->redirect('/announcements/' . (int) $id);
    }

    public function publish(string $id = ''): void
    {
        $ok = AnnouncementService::publish((int) $id, true);
        $this->flashSuccess($ok ? 'Announcement published. Target users have been notified.' : 'Announcement could not be published.');
        $this->redirect('/announcements/' . (int) $id);
    }

    public function destroy(string $id = ''): void
    {
        $announcement = DB::fetch('SELECT * FROM announcements WHERE id = ?', [(int) $id]);
        if ($announcement) {
            DB::delete('announcements', 'id = ?', [(int) $id]);
            AuditService::log('delete', 'announcement', (int) $id, $announcement, null);
            $this->flashSuccess('Announcement deleted.');
        }
        $this->redirect('/announcements');
    }

    public function read(string $id = ''): void
    {
        AnnouncementService::markRead((int) $id, (int) Auth::id());
        if (request()->wantsJson()) {
            \App\Core\Response::ok(['unread' => AnnouncementService::unreadCount((int) Auth::id())], 'Marked as read');
        }
        $this->back('/announcements');
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        $post = $_POST;
        $audience = in_array((string) ($post['audience_type'] ?? 'all'), ['all', 'roles', 'farms', 'users'], true) ? (string) $post['audience_type'] : 'all';
        $pick = static fn(string $key): array => array_values(array_unique(array_filter(array_map('intval', (array) ($post[$key] ?? [])), static fn(int $v): bool => $v > 0)));
        $farmId = (int) ($post['farm_id'] ?? 0) ?: null;
        return [
            'farm_id' => $farmId,
            'title' => trim((string) ($post['title'] ?? '')),
            'body' => trim((string) ($post['body'] ?? '')),
            'priority' => in_array((string) ($post['priority'] ?? 'normal'), ['normal', 'important', 'urgent'], true) ? (string) $post['priority'] : 'normal',
            'audience_type' => $audience,
            'target_roles' => $audience === 'roles' ? json_encode($pick('target_roles')) : null,
            'target_farms' => $audience === 'farms' ? json_encode($pick('target_farms')) : null,
            'target_users' => $audience === 'users' ? json_encode($pick('target_users')) : null,
            'is_pinned' => !empty($post['is_pinned']) ? 1 : 0,
            'publish_at' => $this->dt($post['publish_at'] ?? ''),
            'expires_at' => $this->dt($post['expires_at'] ?? ''),
        ];
    }

    private function dt(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    /** @return array<string,string> */
    private function validatePayload(array $data): array
    {
        $errors = Validator::validate($data, [
            'title' => 'required|max:200', 'body' => 'required|max:20000', 'priority' => 'required|in:normal,important,urgent',
            'audience_type' => 'required|in:all,roles,farms,users', 'farm_id' => 'nullable|integer|exists:farms,id',
            'publish_at' => 'nullable|date', 'expires_at' => 'nullable|date',
        ], ['publish_at' => 'Publish at', 'expires_at' => 'Expires at', 'audience_type' => 'Audience']);
        if ($data['publish_at'] === null && trim((string) ($_POST['publish_at'] ?? '')) !== '') {
            $errors['publish_at'] = 'Enter a valid publish date and time.';
        }
        if ($data['expires_at'] === null && trim((string) ($_POST['expires_at'] ?? '')) !== '') {
            $errors['expires_at'] = 'Enter a valid expiry date and time.';
        }
        if ($data['publish_at'] && $data['expires_at'] && $data['expires_at'] <= $data['publish_at']) {
            $errors['expires_at'] = 'The expiry time must be after the publish time.';
        }
        if ($data['audience_type'] === 'roles' && self::targetIds($data['target_roles']) === []) {
            $errors['target_roles'] = 'Select at least one role.';
        }
        if ($data['audience_type'] === 'farms' && self::targetIds($data['target_farms']) === []) {
            $errors['target_farms'] = 'Select at least one farm.';
        }
        if ($data['audience_type'] === 'users' && self::targetIds($data['target_users']) === []) {
            $errors['target_users'] = 'Select at least one user.';
        }
        if ($data['farm_id'] && !in_array((int) $data['farm_id'], Auth::farmIds(), true)) {
            $errors['farm_id'] = 'You do not have access to that farm.';
        }
        $action = (string) ($_POST['submit_action'] ?? 'draft');
        if ($action === 'schedule' && !$data['publish_at']) {
            $errors['publish_at'] = 'Choose a publish time to schedule this announcement.';
        }
        return $errors;
    }

    /** @return int[] */
    private static function targetIds(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;
        return is_array($decoded) ? array_values(array_filter(array_map('intval', $decoded))) : [];
    }

    private function handleAttachment(): ?string
    {
        $file = request()->file('attachment');
        if (!$file) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $this->flashError('Attachment upload failed.');
            return null;
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            $this->flashError('Attachment type not allowed (pdf, jpg, png only).');
            return null;
        }
        $max = $ext === 'pdf' ? (int) config('uploads.max_document', 10 * 1024 * 1024) : (int) config('uploads.max_image', 3 * 1024 * 1024);
        if ((int) $file['size'] > $max) {
            $this->flashError('Attachment is too large.');
            return null;
        }
        $name = 'announcement-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest = BASE_PATH . '/public/assets/uploads/' . $name;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            $this->flashError('Could not store the attachment.');
            return null;
        }
        return '/assets/uploads/' . $name;
    }
}

