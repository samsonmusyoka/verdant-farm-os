<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use Throwable;

final class AnnouncementService
{
    public static function targetIds(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($value)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $value), static fn(int $v): bool => $v > 0)));
    }

    /** @return int[] active user IDs targeted by an announcement */
    public static function audienceUserIds(array $announcement): array
    {
        $users = DB::fetchAll('SELECT id, role_id, farm_id FROM users WHERE is_active = 1');
        $type = $announcement['audience_type'] ?? 'all';
        $farmFilter = !empty($announcement['farm_id']) ? (int) $announcement['farm_id'] : null;

        if ($type === 'all' && !$farmFilter) {
            return array_map('intval', array_column($users, 'id'));
        }
        if ($type === 'users') {
            $allowed = self::targetIds($announcement['target_users'] ?? null);
            return array_values(array_map('intval', array_column(array_filter($users, static fn(array $u): bool => in_array((int) $u['id'], $allowed, true)), 'id')));
        }
        if ($type === 'roles') {
            $roles = self::targetIds($announcement['target_roles'] ?? null);
            return array_values(array_map('intval', array_column(array_filter($users, static fn(array $u): bool => in_array((int) $u['role_id'], $roles, true)), 'id')));
        }
        // all (scoped to a farm) or farms
        $farmIds = $type === 'farms' ? self::targetIds($announcement['target_farms'] ?? null) : [$farmFilter];
        if ($farmFilter) {
            $farmIds[] = $farmFilter;
        }
        $farmIds = array_values(array_unique(array_filter($farmIds)));
        if (!$farmIds) {
            return [];
        }
        $access = DB::fetchAll('SELECT user_id, farm_id FROM user_farm_access WHERE farm_id IN (' . implode(',', array_fill(0, count($farmIds), '?')) . ')', $farmIds);
        $ids = [];
        foreach ($users as $u) {
            if (in_array((int) $u['farm_id'], $farmIds, true)) {
                $ids[] = (int) $u['id'];
            }
        }
        foreach ($access as $a) {
            $ids[] = (int) $a['user_id'];
        }
        $activeIds = array_map('intval', array_column($users, 'id'));
        return array_values(array_unique(array_filter($ids, static fn(int $id): bool => in_array($id, $activeIds, true))));
    }

    public static function targetsUser(array $announcement, array $user, array $farmIds = []): bool
    {
        $type = $announcement['audience_type'] ?? 'all';
        if ($type === 'all') {
            if (!empty($announcement['farm_id'])) {
                return in_array((int) $announcement['farm_id'], $farmIds, true);
            }
            return true;
        }
        return match ($type) {
            'roles' => in_array((int) $user['role_id'], self::targetIds($announcement['target_roles'] ?? null), true),
            'farms' => count(array_intersect(self::targetIds($announcement['target_farms'] ?? null), $farmIds)) > 0,
            'users' => in_array((int) $user['id'], self::targetIds($announcement['target_users'] ?? null), true),
            default => false,
        };
    }

    public static function isActive(array $announcement, ?int $now = null): bool
    {
        $now ??= time();
        $publish = $announcement['publish_at'] ? strtotime((string) $announcement['publish_at']) : null;
        $expires = $announcement['expires_at'] ? strtotime((string) $announcement['expires_at']) : null;
        return ($announcement['status'] ?? '') === 'published' && $publish !== null && $publish <= $now && ($expires === null || $expires >= $now);
    }

    public static function isExpired(array $announcement, ?int $now = null): bool
    {
        $now ??= time();
        return ($announcement['status'] ?? '') === 'archived' || ($announcement['status'] ?? '') === 'published' && $announcement['expires_at'] && strtotime((string) $announcement['expires_at']) < $now;
    }

    /** @return array<int,array<string,mixed>> all announcements visible to a user (drafts only for publishers) */
    public static function visibleFor(array $user, bool $includeDrafts = false): array
    {
        $farmIds = Auth::farmIds();
        $rows = DB::fetchAll('SELECT a.*, u.name AS author_name FROM announcements a LEFT JOIN users u ON u.id = a.created_by ORDER BY a.is_pinned DESC, COALESCE(a.publish_at, a.created_at) DESC, a.id DESC');
        $canPublish = Auth::can('announcements.publish');
        $out = [];
        foreach ($rows as $row) {
            if (in_array($row['status'], ['draft', 'scheduled'], true) && !($canPublish || $includeDrafts)) {
                continue;
            }
            if (!$canPublish && $row['status'] === 'published' && !self::targetsUser($row, $user, $farmIds)) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    /** @return array<int,array<string,mixed>> active published announcements targeted to user with `is_read` flag */
    public static function activeForUser(array $user): array
    {
        $farmIds = Auth::farmIds();
        $read = array_fill_keys(array_map('intval', array_column(DB::fetchAll('SELECT announcement_id FROM announcement_reads WHERE user_id = ?', [(int) $user['id']]), 'announcement_id')), true);
        $out = [];
        foreach (self::visibleFor($user) as $row) {
            if (self::isActive($row) && self::targetsUser($row, $user, $farmIds)) {
                $row['is_read'] = isset($read[(int) $row['id']]);
                $out[] = $row;
            }
        }
        return $out;
    }

    public static function unreadCount(int $userId): int
    {
        $user = DB::fetch('SELECT * FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            return 0;
        }
        return count(array_filter(self::activeForUser($user), static fn(array $a): bool => empty($a['is_read'])));
    }

    public static function markRead(int $announcementId, int $userId): void
    {
        DB::execute('INSERT IGNORE INTO announcement_reads (announcement_id, user_id, read_at) VALUES (?, ?, NOW())', [$announcementId, $userId]);
    }

    public static function publish(int $id, bool $forceNow = true): bool
    {
        $ann = DB::fetch('SELECT * FROM announcements WHERE id = ?', [$id]);
        if (!$ann || $ann['status'] === 'archived') {
            return false;
        }
        $publishAt = $ann['publish_at'];
        if ($forceNow || !$publishAt || strtotime((string) $publishAt) > time()) {
            $publishAt = date('Y-m-d H:i:s');
        }
        DB::update('announcements', ['status' => 'published', 'publish_at' => $publishAt, 'updated_by' => Auth::id()], 'id = ?', [$id]);
        $ann['status'] = 'published';
        $ann['publish_at'] = $publishAt;
        $userIds = self::audienceUserIds($ann);
        if (!empty($ann['created_by'])) {
            self::markRead($id, (int) $ann['created_by']);
        }
        $body = trim(preg_replace('/\s+/', ' ', strip_tags((string) $ann['body'])));
        foreach ($userIds as $uid) {
            if ((int) $uid === (int) ($ann['created_by'] ?? 0)) {
                continue;
            }
            NotificationService::notify(
                $uid,
                'announcement',
                ($ann['priority'] === 'urgent' ? 'Urgent announcement: ' : 'Announcement: ') . $ann['title'],
                mb_strimwidth($body, 0, 180, '…'),
                '/announcements/' . $id,
                $ann['farm_id'] ? (int) $ann['farm_id'] : null
            );
        }
        AuditService::log('publish', 'announcement', $id, ['status' => $ann['status']], ['status' => 'published', 'publish_at' => $publishAt, 'audience' => count($userIds)]);
        return true;
    }

    /** Publish any scheduled announcements whose time has arrived. */
    public static function publishDue(): void
    {
        try {
            $due = DB::fetchAll("SELECT id FROM announcements WHERE status = 'scheduled' AND publish_at IS NOT NULL AND publish_at <= NOW()");
            foreach ($due as $row) {
                self::publish((int) $row['id'], false);
            }
        } catch (Throwable $e) {
            Logger::exception($e, ['job' => 'publishDue']);
        }
    }

    /** @return array{total:int,read:int,readers:array<int,array<string,mixed>>} */
    public static function readStats(array $announcement): array
    {
        $userIds = self::audienceUserIds($announcement);
        if (!$userIds) {
            return ['total' => 0, 'read' => 0, 'readers' => []];
        }
        $ph = implode(',', array_fill(0, count($userIds), '?'));
        $users = DB::fetchAll("SELECT u.id, u.name, u.email, r.name AS role_name, ar.read_at FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN announcement_reads ar ON ar.user_id = u.id AND ar.announcement_id = ? WHERE u.id IN ($ph) ORDER BY (ar.read_at IS NULL), u.name", array_merge([(int) $announcement['id']], $userIds));
        $read = count(array_filter($users, static fn(array $u): bool => !empty($u['read_at'])));
        return ['total' => count($users), 'read' => $read, 'readers' => $users];
    }
}
