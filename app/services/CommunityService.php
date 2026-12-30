<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class CommunityService
{
    public const MAX_BODY = 1000;

    /** @return array<int,array<string,mixed>> */
    public static function channels(): array
    {
        return DB::fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM community_messages m WHERE m.channel_id = c.id AND m.is_hidden = 0) AS message_count,
                    (SELECT MAX(m.id) FROM community_messages m WHERE m.channel_id = c.id AND m.is_hidden = 0) AS latest_id
             FROM community_channels c ORDER BY c.sort_order, c.id'
        );
    }

    public static function findChannel(int $id): ?array
    {
        $row = DB::fetch('SELECT * FROM community_channels WHERE id = ?', [$id]);
        return $row ?: null;
    }

    /** Active (non-expired) mute for a member, if any. */
    public static function activeBan(int $userId): ?array
    {
        $row = DB::fetch(
            'SELECT b.*, u.name AS banned_by_name FROM community_bans b LEFT JOIN users u ON u.id = b.banned_by
             WHERE b.user_id = ? AND (b.expires_at IS NULL OR b.expires_at > NOW())',
            [$userId]
        );
        return $row ?: null;
    }

    /**
     * Normalise a community_messages row (joined with author/role) for chat feeds and JSON.
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function present(array $row, ?int $viewerId = null): array
    {
        $author = (string) ($row['author_name'] ?? 'Member');
        $created = (string) ($row['created_at'] ?? '');
        return [
            'id' => (int) ($row['id'] ?? 0),
            'channel_id' => (int) ($row['channel_id'] ?? 0),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'author' => $author,
            'author_role' => (string) ($row['author_role'] ?? ''),
            'initials' => initials($author),
            'body' => (string) ($row['body'] ?? ''),
            'created_at' => $created,
            'time_label' => fmt_date($created, 'M j, H:i'),
            'mine' => $viewerId !== null && (int) ($row['user_id'] ?? 0) === $viewerId,
        ];
    }

    /** SQL fragment selecting message rows joined with author + role. */
    public static function selectSql(): string
    {
        return 'SELECT m.id, m.channel_id, m.user_id, m.body, m.created_at, m.is_hidden, m.hidden_reason, m.hidden_at,
                       u.name AS author_name, r.name AS author_role
                FROM community_messages m
                JOIN users u ON u.id = m.user_id
                LEFT JOIN roles r ON r.id = u.role_id';
    }
}
