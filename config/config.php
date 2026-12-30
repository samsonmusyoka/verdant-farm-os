<?php
declare(strict_types=1);

/**
 * Verdant Farm OS application configuration.
 * Copy .env.example to .env (or set real environment variables) in production.
 */
$bool = static fn(string $key, bool $default = false): bool => filter_var(getenv($key) ?: ($default ? 'true' : 'false'), FILTER_VALIDATE_BOOL);
$root = dirname(__DIR__);

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'Verdant Farm OS',
        'tagline' => 'Every acre. Every animal. One living dashboard.',
        'env' => getenv('APP_ENV') ?: 'production',
        'debug' => $bool('APP_DEBUG', false),
        'url' => rtrim(getenv('APP_URL') ?: '', '/'),
        'timezone' => getenv('APP_TIMEZONE') ?: 'Africa/Nairobi',
        'key' => getenv('APP_KEY') ?: 'change-this-key-before-production',
        'version' => '1.0.0',
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'farm_system',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name' => 'verdant_session',
        'lifetime' => 0,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
        'samesite' => 'Lax',
    ],
    'security' => [
        'throttle_attempts' => 5,
        'throttle_window' => 60,
        'throttle_lockout' => 60,
        'api_rate_limit' => 180,
        'api_rate_window' => 60,
        'password_min' => 8,
    ],
    'uploads' => [
        'video_ext' => ['mp4', 'webm'],
        'image_ext' => ['jpg', 'jpeg', 'png', 'webp'],
        'document_ext' => ['pdf'],
        'max_video' => 10 * 1024 * 1024,
        'max_image' => 3 * 1024 * 1024,
        'max_document' => 10 * 1024 * 1024,
    ],
    'paths' => [
        'root' => $root,
        'public' => $root . '/public',
        'storage' => $root . '/storage',
        'logs' => $root . '/storage/logs',
        'backups' => $root . '/storage/backups',
        'exports' => $root . '/storage/exports',
        'views' => $root . '/app/views',
    ],
];
