<?php
declare(strict_types=1);

namespace App\Core;

final class CSRF
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function verify(?string $token): bool
    {
        $session = $_SESSION['_csrf'] ?? '';
        return is_string($token) && $token !== '' && is_string($session) && $session !== '' && hash_equals($session, $token);
    }

    /** Validate every state-changing request (form field or X-CSRF-Token header). */
    public static function validate(): void
    {
        $method = strtoupper(request()->method());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $token = request()->header('X-CSRF-Token') ?? request()->post('csrf_token');
        if (!self::verify(is_string($token) ? $token : null)) {
            throw new HttpException(419, 'Your session expired or the security token is invalid. Refresh the page and try again.');
        }
    }
}
