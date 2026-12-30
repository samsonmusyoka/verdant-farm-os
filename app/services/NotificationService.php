<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

final class NotificationService
{
    public const CATEGORIES = [
        'tasks' => 'Tasks & field work',
        'announcements' => 'Announcements',
        'inventory' => 'Inventory & stock',
        'finance' => 'Finance & procurement',
        'system' => 'System',
    ];

    private const TYPE_CATEGORY = [
        'task_assigned' => 'tasks', 'overdue_task' => 'tasks', 'task_completed' => 'tasks',
        'announcement' => 'announcements', 'low_stock' => 'inventory', 'expiring_stock' => 'inventory',
        'payment_due' => 'finance', 'purchase_order_received' => 'finance', 'registration_request' => 'system',
    ];

    public static function categoryFor(string $type): string
    {
        return self::TYPE_CATEGORY[$type] ?? 'system';
    }

    public static function notify(int $userId, string $type, string $title, string $body = '', ?string $link = null, ?int $farmId = null, bool $ignorePreferences = false): ?int
    {
        $category = self::categoryFor($type);
        if (!$ignorePreferences) {
            $pref = DB::fetch('SELECT in_app FROM notification_preferences WHERE user_id = ? AND category = ?', [$userId, $category]);
            if ($pref && (int) $pref['in_app'] === 0) {
                return null;
            }
        }
        try {
            return DB::insert('notifications', [
                'user_id' => $userId, 'farm_id' => $farmId, 'type' => $type, 'title' => mb_substr($title, 0, 180),
                'body' => mb_substr($body, 0, 500), 'link' => $link ? mb_substr($link, 0, 255) : null, 'is_read' => 0,
                'created_by' => Auth::actorId(),
            ]);
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['notify_user' => $userId, 'type' => $type]);
            return null;
        }
    }

    /** @param int[] $userIds */
    public static function notifyUsers(array $userIds, string $type, string $title, string $body = '', ?string $link = null, ?int $farmId = null): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            self::notify($uid, $type, $title, $body, $link, $farmId);
        }
    }

    public static function unreadCount(int $userId): int
    {
        return (int) DB::fetchColumn('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function forUser(int $userId, int $limit = 12): array
    {
        $limit = max(1, min(100, $limit));
        return DB::fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read, created_at DESC, id DESC LIMIT $limit", [$userId]);
    }

    public static function markRead(int $id, int $userId): bool
    {
        return DB::execute('UPDATE notifications SET is_read = 1, read_at = NOW(), updated_by = ? WHERE id = ? AND user_id = ?', [$userId, $id, $userId]) > 0;
    }

    public static function markAllRead(int $userId): int
    {
        return DB::execute('UPDATE notifications SET is_read = 1, read_at = NOW(), updated_by = ? WHERE user_id = ? AND is_read = 0', [$userId, $userId]);
    }

    /** @return array{notifications:int,announcements:int} */
    public static function unreadCounts(): array
    {
        $id = Auth::id();
        if (!$id) {
            return ['notifications' => 0, 'announcements' => 0];
        }
        return ['notifications' => self::unreadCount($id), 'announcements' => AnnouncementService::unreadCount($id)];
    }

    /**
     * Generate deduplicated operational alerts for the current user:
     * low-stock items and overdue tasks. Runs on dashboard/report loads.
     */
    public static function scanOperationalAlerts(): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }
        $uid = (int) $user['id'];
        $farmIds = Auth::farmIds();
        if (!$farmIds) {
            return;
        }
        try {
            $hasToday = static fn(string $type, string $link): bool => (bool) DB::fetchColumn(
                'SELECT 1 FROM notifications WHERE user_id = ? AND type = ? AND link = ? AND created_at >= CURDATE() LIMIT 1',
                [$uid, $type, $link]
            );
            if (Auth::can('inventory.view') && !$hasToday('low_stock', '/inventory')) {
                $ph = implode(',', array_fill(0, count($farmIds), '?'));
                $low = DB::fetchAll("SELECT name, quantity_on_hand, reorder_level, unit FROM inventory_items WHERE farm_id IN ($ph) AND quantity_on_hand <= reorder_level ORDER BY name LIMIT 5", $farmIds);
                if ($low) {
                    $first = $low[0];
                    $body = count($low) . ' item(s) at or below reorder level. Lowest: ' . $first['name'] . ' (' . fmt_num((float) $first['quantity_on_hand'], 1) . ' ' . $first['unit'] . ' / reorder ' . fmt_num((float) $first['reorder_level'], 1) . ').';
                    self::notify($uid, 'low_stock', 'Low stock alert: ' . count($low) . ' item(s) need reordering', $body, '/inventory', Auth::currentFarmId());
                }
            }
            if (Auth::can('tasks.view') && !$hasToday('overdue_task', '/tasks')) {
                $ph = implode(',', array_fill(0, count($farmIds), '?'));
                $assignedOnly = !Auth::can('tasks.assign');
                $sql = "SELECT DISTINCT t.id, t.title, t.due_date FROM tasks t
                        LEFT JOIN task_assignments ta ON ta.task_id = t.id
                        LEFT JOIN employees e ON e.user_id = ?
                        LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id
                        WHERE t.farm_id IN ($ph) AND t.due_date < CURDATE() AND t.status IN ('pending','in_progress')";
                $params = array_merge([$uid], $farmIds);
                if ($assignedOnly) {
                    $sql .= ' AND (ta.user_id = ? OR cm.employee_id IS NOT NULL)';
                    $params[] = $uid;
                }
                $sql .= ' ORDER BY t.due_date LIMIT 6';
                $overdue = DB::fetchAll($sql, $params);
                if ($overdue) {
                    $body = count($overdue) . ' overdue task(s). Earliest: ' . $overdue[0]['title'] . ' (due ' . fmt_date($overdue[0]['due_date']) . ').';
                    self::notify($uid, 'overdue_task', 'Overdue task alert: ' . count($overdue) . ' task(s) past due', $body, '/tasks', Auth::currentFarmId());
                }
            }
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['job' => 'scanOperationalAlerts']);
        }
    }
}
