<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

final class SmsService
{
    public const MAX_MESSAGE = 480;
    public const FARM_ID = 1;
    public const SEGMENT_LENGTH = 160;

    /** @return array<string,string> */
    public static function audiences(): array
    {
        return [
            'all' => 'All active members',
            'role' => 'Members with a role',
            'farm' => 'Members with access to a farm',
            'users' => 'Selected members',
        ];
    }

    /** @return array{driver:string,api_url:string,api_key:string,sender_id:string,country_code:string} */
    public static function config(): array
    {
        $driver = self::setting('sms_driver', 'log');
        $countryCode = self::setting('sms_country_code', '+254');
        if (!preg_match('/^\+\d{1,4}$/', $countryCode)) {
            $countryCode = '+254';
        }
        return [
            'driver' => in_array($driver, ['log', 'http'], true) ? $driver : 'log',
            'api_url' => self::setting('sms_api_url', ''),
            'api_key' => self::setting('sms_api_key', ''),
            'sender_id' => self::setting('sms_sender_id', ''),
            'country_code' => $countryCode,
        ];
    }

    public static function setting(string $key, string $default = ''): string
    {
        $value = DB::fetchColumn('SELECT setting_value FROM settings WHERE farm_id = ? AND setting_key = ?', [self::FARM_ID, $key]);
        return $value === null ? $default : (string) $value;
    }

    public static function putSetting(string $key, string $value): void
    {
        MediaService::putSetting(self::FARM_ID, $key, $value);
    }

    /** Normalise a phone number to +digits (E.164-style). Returns null when it is missing or invalid. */
    public static function normalizePhone(?string $phone, ?string $countryCode = null): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return null;
        }
        $countryCode = $countryCode ?: '+254';
        $compact = (string) preg_replace('/[^\d+]/', '', $raw);
        if ($compact === '') {
            return null;
        }
        if (str_starts_with($compact, '+')) {
            $out = '+' . (string) preg_replace('/\D/', '', substr($compact, 1));
        } elseif (str_starts_with($compact, '00')) {
            $out = '+' . (string) preg_replace('/\D/', '', substr($compact, 2));
        } elseif (str_starts_with($compact, '0')) {
            $out = $countryCode . ltrim((string) preg_replace('/\D/', '', $compact), '0');
        } else {
            $out = '+' . (string) preg_replace('/\D/', '', $compact);
        }
        $digits = (string) preg_replace('/\D/', '', $out);
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }
        return '+' . $digits;
    }

    /**
     * Resolve an audience selection to active members.
     *
     * @param string      $type      all|role|farm|users
     * @param string      $value     role id, farm id or comma-separated user ids
     * @param int[]|null  $farmScope Farms the sender may target (null = unrestricted, e.g. super admin)
     * @return array<int,array<string,mixed>>
     */
    public static function resolveAudience(string $type, string $value, ?array $farmScope = null): array
    {
        $sql = 'SELECT DISTINCT u.id, u.name, u.email, u.phone, u.farm_id, u.is_super_admin, r.name AS role_name
                FROM users u JOIN roles r ON r.id = u.role_id';
        $where = ['u.is_active = 1'];
        $params = [];
        if ($type === 'role') {
            $roleId = (int) $value;
            if ($roleId <= 0) {
                return [];
            }
            $where[] = 'u.role_id = ?';
            $params[] = $roleId;
        } elseif ($type === 'farm') {
            $farmId = (int) $value;
            if ($farmId <= 0) {
                return [];
            }
            if ($farmScope !== null && !in_array($farmId, $farmScope, true)) {
                return [];
            }
            $where[] = '(u.farm_id = ? OR EXISTS (SELECT 1 FROM user_farm_access ufa WHERE ufa.user_id = u.id AND ufa.farm_id = ?))';
            $params[] = $farmId;
            $params[] = $farmId;
        } elseif ($type === 'users') {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $value)))));
            if (!$ids) {
                return [];
            }
            $where[] = 'u.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        } elseif ($type === 'all') {
            if ($farmScope !== null) {
                if (!$farmScope) {
                    return [];
                }
                $ph = implode(',', array_fill(0, count($farmScope), '?'));
                $where[] = "(u.farm_id IN ($ph) OR EXISTS (SELECT 1 FROM user_farm_access ufa WHERE ufa.user_id = u.id AND ufa.farm_id IN ($ph)))";
                $params = array_merge($params, $farmScope, $farmScope);
            }
        } else {
            return [];
        }
        return DB::fetchAll($sql . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY u.name, u.id', $params);
    }

    /**
     * Resolve audience plus phone validation for previews and sending.
     *
     * @param int[]|null $farmScope
     * @return array{recipients:array<int,array<string,mixed>>,total:int,valid:int,invalid:int}
     */
    public static function preview(string $type, string $value, ?array $farmScope = null): array
    {
        $config = self::config();
        $users = self::resolveAudience($type, $value, $farmScope);
        $recipients = [];
        $valid = 0;
        foreach ($users as $user) {
            $raw = trim((string) ($user['phone'] ?? ''));
            $phone = self::normalizePhone($raw, $config['country_code']);
            if ($phone !== null) {
                $valid++;
            }
            $recipients[] = [
                'user_id' => (int) $user['id'],
                'name' => (string) $user['name'],
                'role_name' => (string) ($user['role_name'] ?? ''),
                'phone_raw' => $raw,
                'phone' => $phone,
                'valid' => $phone !== null,
            ];
        }
        return ['recipients' => $recipients, 'total' => count($recipients), 'valid' => $valid, 'invalid' => count($recipients) - $valid];
    }

    public static function describeAudience(string $type, ?string $value): string
    {
        $value = trim((string) $value);
        if ($type === 'role') {
            $name = $value !== '' ? DB::fetchColumn('SELECT name FROM roles WHERE id = ?', [(int) $value]) : null;
            return $name ? 'Role: ' . $name : 'Role #' . (int) $value;
        }
        if ($type === 'farm') {
            $name = $value !== '' ? DB::fetchColumn('SELECT name FROM farms WHERE id = ?', [(int) $value]) : null;
            return $name ? 'Farm: ' . $name : 'Farm #' . (int) $value;
        }
        if ($type === 'users') {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $value)))));
            return count($ids) . ' selected member(s)';
        }
        return 'All active members';
    }

    /**
     * Create a campaign, queue one row per recipient and deliver through the configured driver.
     *
     * @param int[]|null $farmScope
     * @return array{campaign_id:int,status:string,total:int,sent:int,failed:int,provider:string}
     */
    public static function send(string $title, string $message, string $audienceType, string $audienceValue, ?array $farmScope = null, ?int $farmId = null): array
    {
        $config = self::config();
        $preview = self::preview($audienceType, $audienceValue, $farmScope);
        $recipients = $preview['recipients'];
        $campaignId = (int) DB::transaction(static function () use ($title, $message, $audienceType, $audienceValue, $config, $farmId, $recipients): int {
            return (int) DB::insert('sms_campaigns', [
                'farm_id' => $farmId,
                'title' => $title,
                'message' => $message,
                'audience_type' => $audienceType,
                'audience_value' => $audienceValue !== '' ? mb_substr($audienceValue, 0, 255) : null,
                'provider' => $config['driver'],
                'status' => 'queued',
                'total_recipients' => count($recipients),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });
        $sent = 0;
        $failed = 0;
        foreach ($recipients as $recipient) {
            $storedPhone = $recipient['phone'] ?? ($recipient['phone_raw'] !== '' ? mb_substr((string) $recipient['phone_raw'], 0, 40) : '—');
            $rowId = (int) DB::insert('sms_messages', [
                'campaign_id' => $campaignId,
                'user_id' => (int) $recipient['user_id'],
                'recipient_name' => mb_substr((string) $recipient['name'], 0, 160),
                'phone' => mb_substr((string) $storedPhone, 0, 40),
                'status' => 'pending',
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            if (empty($recipient['valid']) || empty($recipient['phone'])) {
                DB::update('sms_messages', ['status' => 'failed', 'error' => 'Missing or invalid phone number in member profile'], 'id = ?', [$rowId]);
                $failed++;
                continue;
            }
            $result = self::deliver((string) $recipient['phone'], $message, $config);
            if ($result['ok']) {
                DB::update('sms_messages', ['status' => 'sent', 'provider_message_id' => $result['id'], 'sent_at' => date('Y-m-d H:i:s'), 'error' => null], 'id = ?', [$rowId]);
                $sent++;
            } else {
                DB::update('sms_messages', ['status' => 'failed', 'error' => mb_substr($result['error'], 0, 255)], 'id = ?', [$rowId]);
                $failed++;
            }
        }
        $total = count($recipients);
        $status = ($total > 0 && $sent === $total) ? 'sent' : ($sent > 0 ? 'partial' : 'failed');
        DB::update('sms_campaigns', [
            'status' => $status, 'sent_count' => $sent, 'failed_count' => $failed,
            'sent_at' => date('Y-m-d H:i:s'), 'updated_by' => Auth::id(),
        ], 'id = ?', [$campaignId]);
        AuditService::log('create', 'sms_campaign', $campaignId, null, [
            'title' => $title, 'audience' => $audienceType . ':' . $audienceValue,
            'total' => $total, 'sent' => $sent, 'failed' => $failed, 'provider' => $config['driver'],
        ]);
        return ['campaign_id' => $campaignId, 'status' => $status, 'total' => $total, 'sent' => $sent, 'failed' => $failed, 'provider' => $config['driver']];
    }

    /** Human-readable summary of the active gateway configuration. */
    public static function describeGateway(array $config): string
    {
        if ($config['driver'] === 'log') {
            return 'Log driver (outbox only — no real texts leave the server)';
        }
        $host = parse_url($config['api_url'], PHP_URL_HOST) ?: 'gateway';
        return 'HTTP gateway · ' . $host
            . ($config['sender_id'] !== '' ? ' · sender ' . $config['sender_id'] : '')
            . ($config['api_key'] !== '' ? ' · API key saved' : ' · no API key');
    }

    /** @return array{campaigns:int,sent:int,failed:int,last_sent:?string} */
    public static function stats(): array    {
        $row = DB::fetch('SELECT COUNT(*) AS campaigns, COALESCE(SUM(sent_count), 0) AS sent, COALESCE(SUM(failed_count), 0) AS failed, MAX(sent_at) AS last_sent FROM sms_campaigns') ?: [];
        return [
            'campaigns' => (int) ($row['campaigns'] ?? 0),
            'sent' => (int) ($row['sent'] ?? 0),
            'failed' => (int) ($row['failed'] ?? 0),
            'last_sent' => isset($row['last_sent']) && $row['last_sent'] !== null ? (string) $row['last_sent'] : null,
        ];
    }

    /**
     * Deliver one SMS through the configured driver.
     * @param array{driver:string,api_url:string,api_key:string,sender_id:string,country_code:string} $config
     * @return array{ok:bool,id:?string,error:string}
     */
    private static function deliver(string $phone, string $message, array $config): array
    {
        if ($config['driver'] === 'log') {
            $id = 'log-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
            self::writeLog($phone, $message, $id);
            return ['ok' => true, 'id' => $id, 'error' => ''];
        }
        $url = trim($config['api_url']);
        if ($url === '' || !preg_match('~^https?://~i', $url)) {
            return ['ok' => false, 'id' => null, 'error' => 'SMS gateway URL is not configured.'];
        }
        $payload = (string) json_encode([
            'to' => $phone,
            'message' => $message,
            'sender_id' => $config['sender_id'] !== '' ? $config['sender_id'] : null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($config['api_key'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $config['api_key'];
        }
        $response = null;
        $code = 0;
        $transportError = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'id' => null, 'error' => 'Could not initialise the HTTP client.'];
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $transportError = (string) curl_error($ch);
            curl_close($ch);
            $response = is_string($raw) ? $raw : null;
        } else {
            $context = stream_context_create(['http' => [
                'method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $payload,
                'timeout' => 15, 'ignore_errors' => true,
            ]]);
            $raw = @file_get_contents($url, false, $context);
            $response = is_string($raw) ? $raw : null;
            $statusLine = $http_response_header[0] ?? '';
            if (preg_match('~HTTP/\S+\s+(\d{3})~', (string) $statusLine, $m)) {
                $code = (int) $m[1];
            }
            if ($raw === false) {
                $transportError = 'Gateway unreachable.';
            }
        }
        if ($response === null) {
            return ['ok' => false, 'id' => null, 'error' => $transportError !== '' ? $transportError : 'Gateway did not respond.'];
        }
        $decoded = json_decode($response, true);
        $providerId = '';
        if (is_array($decoded)) {
            $candidate = $decoded['id'] ?? $decoded['message_id'] ?? $decoded['messageId'] ?? ($decoded['data']['id'] ?? '');
            $providerId = is_scalar($candidate) ? (string) $candidate : '';
            if (array_key_exists('success', $decoded) && in_array($decoded['success'], [false, 0, '0', 'false'], true)) {
                $error = (string) ($decoded['message'] ?? $decoded['error'] ?? 'Gateway rejected the message.');
                return ['ok' => false, 'id' => $providerId !== '' ? mb_substr($providerId, 0, 160) : null, 'error' => $error];
            }
        }
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'id' => $providerId !== '' ? mb_substr($providerId, 0, 160) : null, 'error' => ''];
        }
        $error = is_array($decoded) ? (string) ($decoded['message'] ?? $decoded['error'] ?? ('Gateway returned HTTP ' . $code . '.')) : ('Gateway returned HTTP ' . $code . '.');
        return ['ok' => false, 'id' => $providerId !== '' ? mb_substr($providerId, 0, 160) : null, 'error' => $error];
    }

    private static function writeLog(string $phone, string $message, string $id): void
    {
        try {
            $dir = BASE_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $line = '[' . date('Y-m-d H:i:s') . '] ' . $id . ' to=' . $phone . ' ' . str_replace(["\r", "\n"], ' ', $message) . PHP_EOL;
            @file_put_contents($dir . '/sms.log', $line, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // Logging failures must never break sending.
        }
    }
}
