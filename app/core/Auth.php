<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $userCache = null;
    private static ?array $permissionCache = null;
    private static ?array $farmCache = null;

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    /** The real administrator when impersonating, otherwise the current user. */
    public static function actorId(): ?int
    {
        return isset($_SESSION['impersonator_id']) ? (int) $_SESSION['impersonator_id'] : self::id();
    }

    public static function isImpersonating(): bool
    {
        return isset($_SESSION['impersonator_id']);
    }

    public static function user(): ?array
    {
        if (self::$userCache !== null) {
            return self::$userCache;
        }
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $user = DB::fetch(
            'SELECT u.*, r.name AS role_name, r.slug AS role_slug, f.name AS farm_name, f.currency AS currency
             FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN farms f ON f.id = u.farm_id
             WHERE u.id = ? AND u.is_active = 1',
            [$id]
        );
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return self::$userCache = $user;
    }

    /** @return array{ok:bool,message:string,locked?:bool,retry_after?:int} */
    public static function attempt(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = request()->ip();
        $max = (int) config('security.throttle_attempts', 5);
        $window = (int) config('security.throttle_window', 60);
        $lockout = (int) config('security.throttle_lockout', 60);

        $fails = (int) DB::fetchColumn(
            "SELECT COUNT(*) FROM sessions_log WHERE ip_address = ? AND email = ? AND event = 'login_failed' AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)",
            [$ip, $email, $window]
        );
        if ($fails >= $max) {
            $last = DB::fetchColumn(
                "SELECT created_at FROM sessions_log WHERE ip_address = ? AND email = ? AND event = 'login_failed' ORDER BY id DESC LIMIT 1",
                [$ip, $email]
            );
            $remaining = $last ? ($lockout - (time() - strtotime((string) $last))) : $lockout;
            if ($remaining > 0) {
                self::logSession(null, $email, 'lockout');
                return ['ok' => false, 'locked' => true, 'retry_after' => $remaining, 'message' => "Too many failed attempts. Try again in {$remaining} seconds."];
            }
        }

        $user = DB::fetch('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            self::logSession($user['id'] ?? null, $email, 'login_failed');
            return ['ok' => false, 'message' => 'The email or password is incorrect.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_BCRYPT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_BCRYPT)], 'id = ?', [$user['id']]);
        }

        session_regenerate_id(true);
        self::reset();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['theme'] = $user['theme'] ?: 'dark';
        unset($_SESSION['impersonator_id']);
        $farms = self::farmIdsFor((int) $user['id'], (int) $user['is_super_admin']);
        $_SESSION['farm_id'] = in_array((int) $user['farm_id'], $farms, true) ? (int) $user['farm_id'] : ($farms[0] ?? null);
        CSRF::rotate();
        DB::update('users', ['last_login_at' => date('Y-m-d H:i:s'), 'updated_by' => $user['id']], 'id = ?', [$user['id']]);
        self::logSession((int) $user['id'], $email, 'login_success');
        return ['ok' => true, 'message' => 'Welcome back, ' . $user['name'] . '.'];
    }

    public static function logout(): void
    {
        $id = self::id();
        if ($id) {
            self::logSession($id, (string) (self::user()['email'] ?? ''), 'logout');
        }
        self::reset();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ((int) $user['is_super_admin'] === 1) {
            return true;
        }
        $permissions = self::permissions();
        return isset($permissions[$permission]);
    }

    /** @return array<string,true> */
    public static function permissions(): array
    {
        if (self::$permissionCache !== null) {
            return self::$permissionCache;
        }
        $user = self::user();
        if (!$user) {
            return self::$permissionCache = [];
        }
        if ((int) $user['is_super_admin'] === 1) {
            $keys = DB::fetchAll('SELECT permission_key FROM permissions');
            return self::$permissionCache = array_fill_keys(array_column($keys, 'permission_key'), true);
        }
        $rows = DB::fetchAll(
            'SELECT p.permission_key FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
            [(int) $user['role_id']]
        );
        $permissions = array_fill_keys(array_column($rows, 'permission_key'), true);
        $overrides = DB::fetchAll(
            'SELECT p.permission_key, up.effect FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = ?',
            [(int) $user['id']]
        );
        foreach ($overrides as $override) {
            if ($override['effect'] === 'deny') {
                unset($permissions[$override['permission_key']]);
            } else {
                $permissions[$override['permission_key']] = true;
            }
        }
        return self::$permissionCache = $permissions;
    }

    /** @return int[] Farm IDs the current user may access. Super Admin bypasses scoping. */
    public static function farmIds(): array
    {
        if (self::$farmCache !== null) {
            return self::$farmCache;
        }
        $user = self::user();
        if (!$user) {
            return self::$farmCache = [];
        }
        return self::$farmCache = self::farmIdsFor((int) $user['id'], (int) $user['is_super_admin'], $user['farm_id'] ?? null);
    }

    /** @return int[] */
    private static function farmIdsFor(int $userId, int $superAdmin, mixed $homeFarm = null): array
    {
        if ($superAdmin === 1) {
            return array_map('intval', array_column(DB::fetchAll('SELECT id FROM farms ORDER BY id'), 'id'));
        }
        $ids = array_map('intval', array_column(DB::fetchAll('SELECT farm_id FROM user_farm_access WHERE user_id = ?', [$userId]), 'farm_id'));
        if ($homeFarm && !in_array((int) $homeFarm, $ids, true)) {
            $ids[] = (int) $homeFarm;
        }
        sort($ids);
        return array_values(array_unique($ids));
    }

    public static function currentFarmId(): ?int
    {
        $farms = self::farmIds();
        $current = isset($_SESSION['farm_id']) ? (int) $_SESSION['farm_id'] : null;
        return ($current && in_array($current, $farms, true)) ? $current : ($farms[0] ?? null);
    }

    public static function switchFarm(int $farmId): bool
    {
        if (!in_array($farmId, self::farmIds(), true)) {
            return false;
        }
        $_SESSION['farm_id'] = $farmId;
        return true;
    }

    public static function impersonate(int $userId): bool
    {
        $real = self::user();
        if (!$real || (int) $real['id'] === $userId) {
            return false;
        }
        $target = DB::fetch('SELECT * FROM users WHERE id = ? AND is_active = 1', [$userId]);
        if (!$target || (int) $target['is_super_admin'] === 1) {
            return false;
        }
        $_SESSION['impersonator_id'] = (int) ($_SESSION['impersonator_id'] ?? $real['id']);
        $_SESSION['user_id'] = (int) $target['id'];
        $farms = self::farmIdsFor((int) $target['id'], (int) $target['is_super_admin'], $target['farm_id']);
        $_SESSION['farm_id'] = in_array((int) $target['farm_id'], $farms, true) ? (int) $target['farm_id'] : ($farms[0] ?? null);
        self::reset();
        return true;
    }

    public static function stopImpersonating(): bool
    {
        if (!isset($_SESSION['impersonator_id'])) {
            return false;
        }
        $adminId = (int) $_SESSION['impersonator_id'];
        unset($_SESSION['impersonator_id']);
        $_SESSION['user_id'] = $adminId;
        $admin = DB::fetch('SELECT * FROM users WHERE id = ?', [$adminId]);
        if (!$admin) {
            self::logout();
            return false;
        }
        $farms = self::farmIdsFor($adminId, (int) $admin['is_super_admin'], $admin['farm_id']);
        $_SESSION['farm_id'] = in_array((int) $admin['farm_id'], $farms, true) ? (int) $admin['farm_id'] : ($farms[0] ?? null);
        self::reset();
        return true;
    }

    public static function reset(): void
    {
        self::$userCache = null;
        self::$permissionCache = null;
        self::$farmCache = null;
    }

    private static function logSession(?int $userId, string $email, string $event): void
    {
        DB::insert('sessions_log', [
            'user_id' => $userId,
            'email' => $email,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'event' => $event,
        ]);
    }
}
