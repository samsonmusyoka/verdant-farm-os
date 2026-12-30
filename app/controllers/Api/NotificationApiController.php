<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Services\NotificationService;

final class NotificationApiController extends ApiController
{
    public function index(): void
    {
        $uid = (int) Auth::id();
        $items = NotificationService::forUser($uid, (int) ($_GET['limit'] ?? 30));
        $this->ok(['notifications' => $items, 'unread' => NotificationService::unreadCounts()]);
    }

    public function read(string $id = ''): void
    {
        $done = NotificationService::markRead((int) $id, (int) Auth::id());
        if (!$done) {
            $this->fail('Notification not found.', [], 404);
        }
        $this->ok(['unread' => NotificationService::unreadCounts()], 'Notification marked read.');
    }

    public function readAll(): void
    {
        $count = NotificationService::markAllRead((int) Auth::id());
        $this->ok(['marked' => $count, 'unread' => NotificationService::unreadCounts()], 'All notifications marked read.');
    }
}
