<?php
declare(strict_types=1);

/**
 * Verdant Farm OS bootstrap — configuration, autoloading, error handling,
 * secure session cookies. Web requests enter through public/index.php.
 */
define('BASE_PATH', dirname(__DIR__));
define('APP_START', microtime(true));

// Lightweight .env loader (real environment variables always win).
$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if (getenv($k) === false) {
            $v = trim($v, "\"'");
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

$GLOBALS['__config'] = require BASE_PATH . '/config/config.php';

require_once BASE_PATH . '/app/core/helpers.php';
require_once BASE_PATH . '/app/core/Request.php'; // Request, Response, HttpException, ErrorRenderer + helpers

date_default_timezone_set((string) config('app.timezone', 'UTC'));

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

// Storage directories (best-effort; deployment should pre-create these).
foreach (['storage/logs', 'storage/backups', 'storage/exports', 'public/assets/uploads'] as $dir) {
    if (!is_dir(BASE_PATH . '/' . $dir)) {
        @mkdir(BASE_PATH . '/' . $dir, 0775, true);
    }
}

// Never expose PHP errors to users; everything goes to storage/logs.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $https = (string) config('session.secure', false) === '1';
    session_name((string) config('session.name', 'verdant_session'));
    session_set_cookie_params([
        'lifetime' => (int) config('session.lifetime', 0),
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => (string) config('session.samesite', 'Lax'),
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}
