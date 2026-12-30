<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    public static function log(string $level, string $message, array $context = []): void
    {
        $dir = (string) config('paths.logs', BASE_PATH . '/storage/logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function exception(Throwable $e, array $context = []): void
    {
        self::log('error', get_class($e) . ': ' . $e->getMessage(), array_merge($context, [
            'file' => $e->getFile() . ':' . $e->getLine(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'uri' => $_SERVER['REQUEST_URI'] ?? 'cli',
        ]));
    }
}
