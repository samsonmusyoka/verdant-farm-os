<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use Throwable;

final class AuditService
{
    private const REDACTED = ['password', 'password_hash', 'password_confirmation', 'csrf_token', '_token', 'token'];

    public static function log(string $action, string $entity, ?int $entityId = null, ?array $old = null, ?array $new = null): void
    {
        try {
            DB::insert('activity_log', [
                'user_id' => Auth::actorId(),
                'action' => strtolower($action),
                'entity_type' => $entity,
                'entity_id' => $entityId,
                'old_values' => $old !== null ? json_encode(self::clean($old), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $new !== null ? json_encode(self::clean($new), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (Throwable $e) {
            Logger::exception($e, ['audit_action' => $action, 'entity' => $entity]);
        }
    }

    private static function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED, true)) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = self::clean($value);
            } elseif (is_string($value) && strlen($value) > 2000) {
                $data[$key] = mb_substr($value, 0, 2000) . '…';
            }
        }
        return $data;
    }
}
