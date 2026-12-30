<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Services\AnnouncementService;
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $uid = (int) Auth::id();
        $items = DB::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read, created_at DESC, id DESC LIMIT 100', [$uid]);
        $this->view('notifications/index', ['title' => 'Notifications', 'notifications' => $items]);
    }

    /** JSON feed for the topbar bell and urgent announcement toasts. */
    public function feed(): void
    {
        $uid = (int) Auth::id();
        $items = NotificationService::forUser($uid, 15);
        $counts = NotificationService::unreadCounts();
        $urgent = [];
        foreach (AnnouncementService::activeForUser(Auth::user()) as $ann) {
            if (!$ann['is_read'] && $ann['priority'] === 'urgent') {
                $urgent[] = ['id' => (int) $ann['id'], 'title' => $ann['title'], 'body' => mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string) $ann['body']))), 0, 180, '…'), 'url' => url('/announcements/' . $ann['id'])];
            }
        }
        Response::ok(['notifications' => $items, 'unread' => $counts, 'urgent' => $urgent]);
    }

    public function read(string $id = ''): void
    {
        NotificationService::markRead((int) $id, (int) Auth::id());
        if (request()->wantsJson()) {
            Response::ok(['unread' => NotificationService::unreadCounts()], 'Notification marked read');
        }
        $this->back('/notifications');
    }

    public function readAll(): void
    {
        NotificationService::markAllRead((int) Auth::id());
        if (request()->wantsJson()) {
            Response::ok(['unread' => NotificationService::unreadCounts()], 'All notifications marked read');
        }
        $this->back('/notifications');
    }

    public function preferences(): void
    {
        $uid = (int) Auth::id();
        $prefs = [];
        foreach (DB::fetchAll('SELECT category, in_app, email FROM notification_preferences WHERE user_id = ?', [$uid]) as $row) {
            $prefs[$row['category']] = $row;
        }
        $this->view('notifications/preferences', ['title' => 'Notification preferences', 'categories' => NotificationService::CATEGORIES, 'prefs' => $prefs]);
    }

    public function savePreferences(): void
    {
        $uid = (int) Auth::id();
        $inApp = (array) request()->post('in_app', []);
        $email = (array) request()->post('email', []);
        foreach (array_keys(NotificationService::CATEGORIES) as $category) {
            $values = [
                'in_app' => !empty($inApp[$category]) ? 1 : 0,
                'email' => !empty($email[$category]) ? 1 : 0,
                'updated_by' => $uid,
            ];
            $existing = DB::fetch('SELECT id FROM notification_preferences WHERE user_id = ? AND category = ?', [$uid, $category]);
            if ($existing) {
                DB::update('notification_preferences', $values, 'id = ?', [(int) $existing['id']]);
            } else {
                DB::insert('notification_preferences', array_merge($values, ['user_id' => $uid, 'category' => $category, 'created_by' => $uid]));
            }
        }
        $this->audit('update', 'notification_preferences', $uid, null, ['categories' => array_keys(NotificationService::CATEGORIES)]);
        $this->flashSuccess('Notification preferences saved.');
        $this->redirect('/settings/notifications');
    }
}
