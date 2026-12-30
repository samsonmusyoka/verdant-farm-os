<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\CommunityService;

final class CommunityController extends Controller
{
    public function index(): void
    {
        $channels = CommunityService::channels();
        $channelId = (int) ($_GET['channel'] ?? 0);
        $channel = null;
        foreach ($channels as $c) {
            if ((int) $c['id'] === $channelId) {
                $channel = $c;
                break;
            }
        }
        if (!$channel && $channels) {
            $channel = $channels[0];
        }
        $viewerId = (int) Auth::id();
        $messages = [];
        if ($channel) {
            $rows = DB::fetchAll(
                CommunityService::selectSql() . ' WHERE m.channel_id = ? AND m.is_hidden = 0 ORDER BY m.id DESC LIMIT 60',
                [(int) $channel['id']]
            );
            foreach (array_reverse($rows) as $row) {
                $messages[] = CommunityService::present($row, $viewerId);
            }
        }
        $ban = CommunityService::activeBan($viewerId);
        $this->view('community/index', [
            'title' => 'Community',
            'channels' => $channels,
            'channel' => $channel,
            'messages' => $messages,
            'memberCount' => (int) DB::fetchColumn('SELECT COUNT(*) FROM users WHERE is_active = 1'),
            'isModerator' => Auth::can('community.manage'),
            'ban' => $ban,
            'canPost' => $channel !== null && $ban === null,
        ]);
    }

    public function post(): void
    {
        $json = request()->wantsJson();
        $channelId = (int) request()->post('channel_id', 0);
        $body = trim((string) request()->post('body', ''));
        $fail = function (string $message, int $status = 422) use ($json, $channelId): never {
            if ($json) {
                Response::fail($message, ['body' => $message], $status);
            }
            $this->flashError($message);
            $this->redirect('/community' . ($channelId > 0 ? '?channel=' . $channelId : ''));
        };
        try {
            $channel = CommunityService::findChannel($channelId);
            if (!$channel) {
                $fail('That channel no longer exists.', 404);
            }
            $ban = CommunityService::activeBan((int) Auth::id());
            if ($ban !== null) {
                $until = !empty($ban['expires_at']) ? ' until ' . fmt_date((string) $ban['expires_at'], 'M j, Y H:i') : '';
                $fail('You are muted in the community chat' . $until . '.' . (!empty($ban['reason']) ? ' Reason: ' . $ban['reason'] : ''));
            }
            if ($body === '') {
                $fail('Write a message before posting.');
            }
            if (mb_strlen($body) > CommunityService::MAX_BODY) {
                $fail('Messages can be at most ' . CommunityService::MAX_BODY . ' characters.');
            }
            $id = DB::insert('community_messages', [
                'channel_id' => $channelId,
                'user_id' => Auth::id(),
                'body' => $body,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            $row = DB::fetch(CommunityService::selectSql() . ' WHERE m.id = ?', [(int) $id]);
            $message = CommunityService::present($row ?: [], (int) Auth::id());
            if ($json) {
                Response::ok(['message' => $message], 'Message posted.');
            }
            $this->redirect('/community?channel=' . $channelId . '#msg-' . (int) $id);
        } catch (HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($json) {
                Response::fail('Message could not be posted. Please try again.', [], 500);
            }
            $this->flashError('Message could not be posted. Please try again.');
            $this->redirect('/community' . ($channelId > 0 ? '?channel=' . $channelId : ''));
        }
    }

    public function manage(): void
    {
        $channels = CommunityService::channels();
        $channelId = (int) ($_GET['channel'] ?? 0);
        $view = (string) ($_GET['view'] ?? 'all');
        if (!in_array($view, ['all', 'hidden', 'visible'], true)) {
            $view = 'all';
        }
        $sql = 'SELECT m.id, m.channel_id, m.user_id, m.body, m.created_at, m.is_hidden, m.hidden_reason, m.hidden_at,
                       u.name AS author_name, r.name AS author_role, c.name AS channel_name, hb.name AS hidden_by_name
                FROM community_messages m
                JOIN users u ON u.id = m.user_id
                LEFT JOIN roles r ON r.id = u.role_id
                JOIN community_channels c ON c.id = m.channel_id
                LEFT JOIN users hb ON hb.id = m.hidden_by
                WHERE 1 = 1';
        $params = [];
        if ($channelId > 0) {
            $sql .= ' AND m.channel_id = ?';
            $params[] = $channelId;
        }
        if ($view === 'hidden') {
            $sql .= ' AND m.is_hidden = 1';
        } elseif ($view === 'visible') {
            $sql .= ' AND m.is_hidden = 0';
        }
        $sql .= ' ORDER BY m.id DESC LIMIT 100';
        $messages = DB::fetchAll($sql, $params);

        $members = DB::fetchAll(
            'SELECT u.id, u.name, u.email, u.phone, u.is_active, u.is_super_admin, r.name AS role_name,
                    b.id AS ban_id, b.reason AS ban_reason, b.banned_at, b.expires_at, b.banned_by, bb.name AS banned_by_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN community_bans b ON b.user_id = u.id
             LEFT JOIN users bb ON bb.id = b.banned_by
             ORDER BY u.is_active DESC, u.name'
        );
        $stats = [
            'messages' => (int) DB::fetchColumn('SELECT COUNT(*) FROM community_messages'),
            'hidden' => (int) DB::fetchColumn('SELECT COUNT(*) FROM community_messages WHERE is_hidden = 1'),
            'channels' => count($channels),
            'muted' => (int) DB::fetchColumn('SELECT COUNT(*) FROM community_bans WHERE expires_at IS NULL OR expires_at > NOW()'),
        ];
        $this->view('community/manage', [
            'title' => 'Community moderation',
            'channels' => $channels,
            'messages' => $messages,
            'members' => $members,
            'stats' => $stats,
            'filters' => ['channel' => $channelId, 'view' => $view],
        ]);
    }

    public function moderate(string $id = ''): void
    {
        $msg = DB::fetch(
            'SELECT m.*, c.name AS channel_name, u.name AS author_name
             FROM community_messages m JOIN community_channels c ON c.id = m.channel_id JOIN users u ON u.id = m.user_id
             WHERE m.id = ?',
            [(int) $id]
        );
        if (!$msg) {
            abort(404, 'Message not found.');
        }
        $action = (string) request()->post('action', '');
        $reason = trim((string) request()->post('reason', ''));
        if (mb_strlen($reason) > 255) {
            $reason = mb_substr($reason, 0, 255);
        }
        try {
            if ($action === 'hide') {
                DB::update('community_messages', [
                    'is_hidden' => 1, 'hidden_reason' => $reason !== '' ? $reason : null,
                    'hidden_by' => Auth::id(), 'hidden_at' => date('Y-m-d H:i:s'), 'updated_by' => Auth::id(),
                ], 'id = ?', [(int) $id]);
                AuditService::log('update', 'community_message', (int) $id, ['is_hidden' => 0], ['is_hidden' => 1, 'reason' => $reason, 'channel' => $msg['channel_name']]);
                $this->flashSuccess('Message hidden from the chat. Members no longer see it.');
            } elseif ($action === 'restore') {
                DB::update('community_messages', [
                    'is_hidden' => 0, 'hidden_reason' => null, 'hidden_by' => null, 'hidden_at' => null, 'updated_by' => Auth::id(),
                ], 'id = ?', [(int) $id]);
                AuditService::log('update', 'community_message', (int) $id, ['is_hidden' => 1], ['is_hidden' => 0]);
                $this->flashSuccess('Message restored to the chat.');
            } elseif ($action === 'delete') {
                DB::delete('community_messages', 'id = ?', [(int) $id]);
                AuditService::log('delete', 'community_message', (int) $id, ['body' => mb_substr((string) $msg['body'], 0, 500), 'author' => $msg['author_name'], 'channel' => $msg['channel_name']], null);
                $this->flashSuccess('Message deleted permanently.');
            } else {
                $this->flashError('Unknown moderation action.');
            }
        } catch (\Throwable $e) {
            $this->flashError('Moderation action failed. Please try again.');
        }
        $this->back('/community/manage');
    }

    public function createChannel(): void
    {
        $name = trim((string) request()->post('name', ''));
        $description = trim((string) request()->post('description', '')) ?: null;
        $sort = (int) request()->post('sort_order', 0);
        $errors = [];
        if ($name === '' || mb_strlen($name) > 80) {
            $errors[] = 'Channel name is required (max 80 characters).';
        }
        if ($description !== null && mb_strlen($description) > 255) {
            $errors[] = 'Channel description must be 255 characters or fewer.';
        }
        if (!$errors && DB::fetchColumn('SELECT id FROM community_channels WHERE name = ?', [$name])) {
            $errors[] = 'A channel with that name already exists.';
        }
        if ($errors) {
            $this->flashError(implode(' ', $errors));
            $this->redirect('/community/manage');
        }
        try {
            $id = DB::insert('community_channels', [
                'name' => $name, 'description' => $description, 'sort_order' => $sort,
                'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            AuditService::log('create', 'community_channel', (int) $id, null, ['name' => $name, 'description' => $description, 'sort_order' => $sort]);
            $this->flashSuccess('Channel “' . $name . '” created.');
        } catch (\Throwable $e) {
            $this->flashError('Channel could not be created.');
        }
        $this->redirect('/community/manage');
    }

    public function updateChannel(string $id = ''): void
    {
        $channel = CommunityService::findChannel((int) $id);
        if (!$channel) {
            abort(404, 'Channel not found.');
        }
        $name = trim((string) request()->post('name', ''));
        $description = trim((string) request()->post('description', '')) ?: null;
        $sort = (int) request()->post('sort_order', 0);
        $errors = [];
        if ($name === '' || mb_strlen($name) > 80) {
            $errors[] = 'Channel name is required (max 80 characters).';
        }
        if ($description !== null && mb_strlen($description) > 255) {
            $errors[] = 'Channel description must be 255 characters or fewer.';
        }
        if (!$errors && DB::fetchColumn('SELECT id FROM community_channels WHERE name = ? AND id <> ?', [$name, (int) $id])) {
            $errors[] = 'Another channel already uses that name.';
        }
        if ($errors) {
            $this->flashError(implode(' ', $errors));
            $this->redirect('/community/manage');
        }
        try {
            DB::update('community_channels', ['name' => $name, 'description' => $description, 'sort_order' => $sort, 'updated_by' => Auth::id()], 'id = ?', [(int) $id]);
            AuditService::log('update', 'community_channel', (int) $id, $channel, ['name' => $name, 'description' => $description, 'sort_order' => $sort]);
            $this->flashSuccess('Channel updated.');
        } catch (\Throwable $e) {
            $this->flashError('Channel could not be updated.');
        }
        $this->redirect('/community/manage');
    }

    public function deleteChannel(string $id = ''): void
    {
        $channel = CommunityService::findChannel((int) $id);
        if (!$channel) {
            abort(404, 'Channel not found.');
        }
        $count = (int) DB::fetchColumn('SELECT COUNT(*) FROM community_channels');
        if ($count <= 1) {
            $this->flashError('At least one channel must remain.');
            $this->redirect('/community/manage');
        }
        try {
            DB::delete('community_channels', 'id = ?', [(int) $id]);
            AuditService::log('delete', 'community_channel', (int) $id, $channel, null);
            $this->flashSuccess('Channel “' . $channel['name'] . '” and its messages were deleted.');
        } catch (\Throwable $e) {
            $this->flashError('Channel could not be deleted.');
        }
        $this->redirect('/community/manage');
    }

    public function ban(): void
    {
        $userId = (int) request()->post('user_id', 0);
        $reason = trim((string) request()->post('reason', '')) ?: null;
        if ($reason !== null && mb_strlen($reason) > 255) {
            $reason = mb_substr($reason, 0, 255);
        }
        $days = (int) request()->post('days', 0);
        if ($days < 0 || $days > 365) {
            $days = 0;
        }
        $target = DB::fetch('SELECT id, name, is_super_admin FROM users WHERE id = ?', [$userId]);
        if (!$target) {
            $this->flashError('Choose a member to mute.');
            $this->redirect('/community/manage');
        }
        if ((int) $target['id'] === (int) Auth::id()) {
            $this->flashError('You cannot mute yourself.');
            $this->redirect('/community/manage');
        }
        if ((int) $target['is_super_admin'] === 1) {
            $this->flashError('Super admins cannot be muted.');
            $this->redirect('/community/manage');
        }
        $expires = $days > 0 ? date('Y-m-d H:i:s', strtotime('+' . $days . ' days')) : null;
        try {
            $existing = DB::fetch('SELECT id FROM community_bans WHERE user_id = ?', [$userId]);
            $data = ['user_id' => $userId, 'reason' => $reason, 'banned_by' => Auth::id(), 'banned_at' => date('Y-m-d H:i:s'), 'expires_at' => $expires, 'updated_by' => Auth::id()];
            if ($existing) {
                DB::update('community_bans', $data, 'id = ?', [(int) $existing['id']]);
                $banId = (int) $existing['id'];
            } else {
                $data['created_by'] = Auth::id();
                $banId = (int) DB::insert('community_bans', $data);
            }
            AuditService::log('update', 'community_ban', $banId, null, ['user' => $target['name'], 'reason' => $reason, 'expires_at' => $expires]);
            $this->flashSuccess($target['name'] . ' is now muted' . ($days > 0 ? ' for ' . $days . ' day(s).' : ' until unmuted.'));
        } catch (\Throwable $e) {
            $this->flashError('Member could not be muted.');
        }
        $this->redirect('/community/manage');
    }

    public function unban(string $id = ''): void
    {
        $ban = DB::fetch('SELECT b.*, u.name AS user_name FROM community_bans b JOIN users u ON u.id = b.user_id WHERE b.id = ?', [(int) $id]);
        if (!$ban) {
            $this->flashError('Mute record not found.');
            $this->redirect('/community/manage');
        }
        try {
            DB::delete('community_bans', 'id = ?', [(int) $id]);
            AuditService::log('delete', 'community_ban', (int) $id, ['user' => $ban['user_name'], 'reason' => $ban['reason']], null);
            $this->flashSuccess($ban['user_name'] . ' can chat again.');
        } catch (\Throwable $e) {
            $this->flashError('Member could not be unmuted.');
        }
        $this->redirect('/community/manage');
    }
}
