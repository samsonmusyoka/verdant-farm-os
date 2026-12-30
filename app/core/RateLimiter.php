<?php
declare(strict_types=1);

namespace App\Core;

/** Simple sliding-window rate limiter (session-backed for web/API). */
final class RateLimiter
{
    /** @return array{allowed:bool,retry_after:int,remaining:int} */
    public static function hit(string $key, int $max, int $windowSeconds): array
    {
        $now = time();
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        $bucket = $_SESSION['_rate'][$key] ?? [];
        $bucket = array_values(array_filter((array) $bucket, static fn($t) => is_int($t) && $t > $now - $windowSeconds));
        if (count($bucket) >= $max) {
            $_SESSION['_rate'][$key] = $bucket;
            return ['allowed' => false, 'retry_after' => max(1, ($bucket[0] + $windowSeconds) - $now), 'remaining' => 0];
        }
        $bucket[] = $now;
        $_SESSION['_rate'][$key] = $bucket;
        return ['allowed' => true, 'retry_after' => 0, 'remaining' => max(0, $max - count($bucket))];
    }
}
