<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\DB;
use App\Services\CommunityService;

final class CommunityApiController extends ApiController
{
    /** GET /api/v1/community/messages?channel=ID&after_id=N — feed used for polling. */
    public function messages(): void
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
        if (!$channel) {
            $this->ok(['channel' => null, 'messages' => [], 'latest_id' => 0, 'channels' => []]);
        }
        $channelId = (int) $channel['id'];
        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
        $limit = min(80, max(1, (int) ($_GET['limit'] ?? 60)));
        if ($afterId > 0) {
            $rows = DB::fetchAll(
                CommunityService::selectSql() . " WHERE m.channel_id = ? AND m.is_hidden = 0 AND m.id > ? ORDER BY m.id ASC LIMIT $limit",
                [$channelId, $afterId]
            );
        } else {
            $rows = DB::fetchAll(
                CommunityService::selectSql() . " WHERE m.channel_id = ? AND m.is_hidden = 0 ORDER BY m.id DESC LIMIT $limit",
                [$channelId]
            );
            $rows = array_reverse($rows);
        }
        $viewerId = (int) Auth::id();
        $messages = array_map(static fn(array $row): array => CommunityService::present($row, $viewerId), $rows);
        $latestId = $messages ? max(array_column($messages, 'id')) : $afterId;
        $this->ok([
            'channel' => ['id' => $channelId, 'name' => (string) $channel['name']],
            'messages' => $messages,
            'latest_id' => $latestId,
        ]);
    }
}
