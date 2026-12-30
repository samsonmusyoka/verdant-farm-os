<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\NotificationService;

final class MessageController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $uid = (int) $user['id'];
        $threads = [];
        $rows = DB::fetchAll(
            "SELECT m.*, u.name AS sender_name,
                (SELECT COUNT(*) FROM message_recipients mr WHERE mr.message_id = m.id AND mr.user_id = ? AND mr.read_at IS NULL) AS unread_for_me
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.parent_id IS NULL AND (
                m.sender_id = ? OR EXISTS (SELECT 1 FROM message_recipients mr WHERE mr.message_id = m.id AND mr.user_id = ?)
                OR (m.message_type = 'group' AND m.recipient_role_id = ?)
             )
             ORDER BY m.updated_at DESC, m.id DESC LIMIT 60",
            [$uid, $uid, $uid, (int) $user['role_id']]
        );
        // Crew group membership for the current user.
        $crewIds = array_map('intval', array_column(DB::fetchAll('SELECT cm.crew_id FROM crew_members cm JOIN employees e ON e.id = cm.employee_id WHERE e.user_id = ?', [$uid]), 'crew_id'));
        foreach ($rows as $row) {
            $unread = (int) $row['unread_for_me'];
            if ($unread === 0 && $row['message_type'] === 'group' && (int) $row['sender_id'] !== $uid && ($row['recipient_role_id'] !== null || in_array((int) $row['crew_id'], $crewIds, true))) {
                $unread = 1;
            }
            $row['unread_for_me'] = $unread;
            $row['reply_count'] = (int) DB::fetchColumn('SELECT COUNT(*) FROM messages WHERE parent_id = ?', [(int) $row['id']]);
            $threads[] = $row;
        }
        $this->view('messages/index', ['title' => 'Messages', 'threads' => $threads]);
    }

    public function create(): void
    {
        $this->view('messages/create', [
            'title' => 'New message',
            'users' => DB::fetchAll('SELECT u.id, u.name, u.email, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.is_active = 1 AND u.id <> ? ORDER BY u.name', [(int) Auth::id()]),
            'roles' => DB::fetchAll('SELECT id, name FROM roles ORDER BY name'),
            'crews' => DB::fetchAll('SELECT c.id, c.name FROM crews c WHERE c.farm_id IN (' . $this->ph() . ') ORDER BY c.name', Auth::farmIds() ?: [0]),
            'replyTo' => null,
        ]);
    }

    public function store(): void
    {
        $post = $_POST;
        $type = (string) ($post['message_type'] ?? 'direct') === 'group' ? 'group' : 'direct';
        $data = [
            'message_type' => $type,
            'subject' => trim((string) ($post['subject'] ?? '')) ?: null,
            'body' => trim((string) ($post['body'] ?? '')),
            'recipient_user_id' => (int) ($post['recipient_user_id'] ?? 0),
            'recipient_role_id' => (int) ($post['recipient_role_id'] ?? 0) ?: null,
            'crew_id' => (int) ($post['crew_id'] ?? 0) ?: null,
        ];
        $errors = $this->validateMessage($data);
        if ($errors) {
            $this->failValidation($errors, $post, 'Message could not be sent.', '/messages/create');
        }
        try {
            $id = $this->createMessage($data, null);
            $this->flashSuccess('Message sent.');
            $this->redirect('/messages/' . $id);
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $_SESSION['_old'] = $post;
            $this->redirect('/messages/create');
        }
    }

    public function show(string $id = ''): void
    {
        $message = DB::fetch('SELECT m.*, u.name AS sender_name, r.name AS role_name, c.name AS crew_name FROM messages m JOIN users u ON u.id = m.sender_id LEFT JOIN roles r ON r.id = m.recipient_role_id LEFT JOIN crews c ON c.id = m.crew_id WHERE m.id = ?', [(int) $id]);
        if (!$message) {
            abort(404, 'Message not found.');
        }
        $rootId = $message['parent_id'] ? (int) $message['parent_id'] : (int) $message['id'];
        $root = $message['parent_id'] ? DB::fetch('SELECT m.*, u.name AS sender_name, r.name AS role_name, c.name AS crew_name FROM messages m JOIN users u ON u.id = m.sender_id LEFT JOIN roles r ON r.id = m.recipient_role_id LEFT JOIN crews c ON c.id = m.crew_id WHERE m.id = ?', [$rootId]) : $message;
        if (!$root || !$this->canView($root, Auth::user())) {
            abort(403, 'You are not a participant in this conversation.');
        }
        $replies = DB::fetchAll('SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.parent_id = ? ORDER BY m.created_at, m.id', [$rootId]);
        foreach (array_merge([$root], $replies) as $item) {
            $this->markThreadRead((int) $item['id'], (int) Auth::id());
        }
        $participants = DB::fetchAll('SELECT DISTINCT u.id, u.name FROM users u WHERE u.id IN (SELECT sender_id FROM messages WHERE id = ? OR parent_id = ?)', [$rootId, $rootId]);
        $this->view('messages/show', ['title' => $root['subject'] ?: 'Conversation', 'root' => $root, 'replies' => $replies, 'participants' => $participants]);
    }

    public function reply(string $id = ''): void
    {
        $message = DB::fetch('SELECT * FROM messages WHERE id = ?', [(int) $id]);
        if (!$message) {
            abort(404, 'Message not found.');
        }
        $rootId = $message['parent_id'] ? (int) $message['parent_id'] : (int) $message['id'];
        $root = $message['parent_id'] ? DB::fetch('SELECT * FROM messages WHERE id = ?', [$rootId]) : $message;
        if (!$root || !$this->canView($root, Auth::user())) {
            abort(403, 'You are not a participant in this conversation.');
        }
        $body = trim((string) request()->post('body', ''));
        if ($body === '') {
            $this->flashError('Write a reply before sending.');
            $this->redirect('/messages/' . $rootId);
        }
        // Reply recipients: everyone in the thread except the sender.
        $userIds = [];
        foreach (DB::fetchAll('SELECT sender_id FROM messages WHERE id = ? OR parent_id = ?', [$rootId, $rootId]) as $row) {
            $userIds[] = (int) $row['sender_id'];
        }
        if ((int) $root['message_type'] === 'direct') {
            $original = DB::fetchAll('SELECT mr.user_id FROM message_recipients mr JOIN messages m ON m.id = mr.message_id WHERE m.id = ? OR m.parent_id = ?', [$rootId, $rootId]);
            foreach ($original as $row) {
                $userIds[] = (int) $row['user_id'];
            }
        } elseif (!empty($root['recipient_role_id'])) {
            $userIds = array_merge($userIds, $this->roleUserIds((int) $root['recipient_role_id']));
        } elseif (!empty($root['crew_id'])) {
            $userIds = array_merge($userIds, $this->crewUserIds((int) $root['crew_id']));
        }
        $userIds = array_values(array_unique(array_filter($userIds, static fn(int $uid): bool => $uid > 0 && $uid !== (int) Auth::id())));
        $replyId = DB::transaction(function () use ($root, $rootId, $body, $userIds): int {
            $replyId = DB::insert('messages', [
                'farm_id' => $root['farm_id'], 'sender_id' => Auth::id(), 'subject' => $root['subject'] ? (str_starts_with((string) $root['subject'], 'RE: ') ? $root['subject'] : 'RE: ' . $root['subject']) : null,
                'body' => $body, 'parent_id' => $rootId, 'message_type' => $root['message_type'],
                'recipient_role_id' => $root['recipient_role_id'], 'crew_id' => $root['crew_id'], 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            foreach ($userIds as $uid) {
                DB::insert('message_recipients', ['message_id' => $replyId, 'user_id' => $uid]);
            }
            DB::update('messages', ['updated_at' => date('Y-m-d H:i:s'), 'updated_by' => Auth::id()], 'id = ?', [$rootId]);
            AuditService::log('create', 'message', $replyId, null, ['parent_id' => $rootId, 'recipients' => count($userIds)]);
            return $replyId;
        });
        foreach ($userIds as $uid) {
            NotificationService::notify($uid, 'message', 'New reply: ' . ($root['subject'] ?: 'Direct message'), mb_strimwidth($body, 0, 160, '…'), '/messages/' . $rootId, $root['farm_id'] ? (int) $root['farm_id'] : null);
        }
        $this->flashSuccess('Reply sent.');
        $this->redirect('/messages/' . $rootId);
    }

    /** @param array<string,mixed>|null $parent */
    private function createMessage(array $data, ?array $parent): int
    {
        $senderId = (int) Auth::id();
        if ($data['message_type'] === 'direct') {
            $recipients = [$data['recipient_user_id']];
        } elseif (!empty($data['recipient_role_id'])) {
            $recipients = $this->roleUserIds((int) $data['recipient_role_id']);
        } else {
            $recipients = $this->crewUserIds((int) $data['crew_id']);
        }
        $recipients = array_values(array_unique(array_filter($recipients, static fn(int $uid): bool => $uid > 0 && $uid !== $senderId)));
        $messageId = DB::transaction(function () use ($data, $recipients, $senderId): int {
            $id = DB::insert('messages', [
                'farm_id' => Auth::currentFarmId(), 'sender_id' => $senderId, 'subject' => $data['subject'], 'body' => $data['body'],
                'parent_id' => null, 'message_type' => $data['message_type'],
                'recipient_role_id' => $data['message_type'] === 'group' ? $data['recipient_role_id'] : null,
                'crew_id' => $data['message_type'] === 'group' ? $data['crew_id'] : null,
                'created_by' => $senderId, 'updated_by' => $senderId,
            ]);
            foreach ($recipients as $uid) {
                DB::insert('message_recipients', ['message_id' => $id, 'user_id' => $uid]);
            }
            AuditService::log('create', 'message', $id, null, ['type' => $data['message_type'], 'recipients' => count($recipients), 'subject' => $data['subject']]);
            return $id;
        });
        foreach ($recipients as $uid) {
            NotificationService::notify($uid, 'message', 'New message: ' . ($data['subject'] ?: Auth::user()['name']), mb_strimwidth($data['body'], 0, 160, '…'), '/messages/' . $messageId, Auth::currentFarmId());
        }
        return $messageId;
    }

    /** @return array<string,string> */
    private function validateMessage(array $data): array
    {
        $errors = Validator::validate($data, ['body' => 'required|max:5000', 'subject' => 'nullable|max:180'], ['body' => 'Message']);
        if ($data['message_type'] === 'direct') {
            if ($data['recipient_user_id'] <= 0 || !DB::fetchColumn('SELECT id FROM users WHERE id = ? AND is_active = 1', [$data['recipient_user_id']])) {
                $errors['recipient_user_id'] = 'Choose a recipient.';
            }
        } else {
            if (empty($data['recipient_role_id']) && empty($data['crew_id'])) {
                $errors['recipient_role_id'] = 'Choose a role or crew for this group message.';
            }
            if (!empty($data['recipient_role_id']) && !DB::fetchColumn('SELECT id FROM roles WHERE id = ?', [(int) $data['recipient_role_id']])) {
                $errors['recipient_role_id'] = 'That role does not exist.';
            }
            if (!empty($data['crew_id']) && !DB::fetchColumn('SELECT id FROM crews WHERE id = ?', [(int) $data['crew_id']])) {
                $errors['crew_id'] = 'That crew does not exist.';
            }
        }
        return $errors;
    }

    private function canView(array $message, array $user): bool
    {
        $uid = (int) $user['id'];
        if ((int) $message['sender_id'] === $uid) {
            return true;
        }
        if (DB::fetchColumn('SELECT 1 FROM message_recipients WHERE message_id IN (SELECT id FROM messages WHERE id = ? OR parent_id = ?) AND user_id = ? LIMIT 1', [(int) $message['id'], (int) $message['id'], $uid])) {
            return true;
        }
        if ($message['message_type'] === 'group') {
            if (!empty($message['recipient_role_id']) && (int) $message['recipient_role_id'] === (int) $user['role_id']) {
                return true;
            }
            if (!empty($message['crew_id'])) {
                $inCrew = DB::fetchColumn('SELECT 1 FROM crew_members cm JOIN employees e ON e.id = cm.employee_id WHERE cm.crew_id = ? AND e.user_id = ? LIMIT 1', [(int) $message['crew_id'], $uid]);
                if ($inCrew) {
                    return true;
                }
            }
        }
        return false;
    }

    private function markThreadRead(int $messageId, int $userId): void
    {
        DB::execute('INSERT INTO message_recipients (message_id, user_id, read_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE read_at = COALESCE(read_at, NOW())', [$messageId, $userId]);
    }

    /** @return int[] */
    private function roleUserIds(int $roleId): array
    {
        return array_map('intval', array_column(DB::fetchAll('SELECT id FROM users WHERE role_id = ? AND is_active = 1', [$roleId]), 'id'));
    }

    /** @return int[] */
    private function crewUserIds(int $crewId): array
    {
        return array_map('intval', array_column(DB::fetchAll('SELECT DISTINCT e.user_id FROM crew_members cm JOIN employees e ON e.id = cm.employee_id WHERE cm.crew_id = ? AND e.user_id IS NOT NULL', [$crewId]), 'user_id'));
    }

    private function ph(): string
    {
        $ids = Auth::farmIds();
        return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
    }
}
