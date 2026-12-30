<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Services\AnnouncementService;

final class AnnouncementApiController extends ApiController
{
    public function index(): void
    {
        $items = AnnouncementService::activeForUser(Auth::user());
        $this->ok(['announcements' => $items, 'unread' => AnnouncementService::unreadCount((int) Auth::id())]);
    }

    public function read(string $id = ''): void
    {
        AnnouncementService::markRead((int) $id, (int) Auth::id());
        $this->ok(['unread' => AnnouncementService::unreadCount((int) Auth::id())], 'Announcement marked read.');
    }
}
