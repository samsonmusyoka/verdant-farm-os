<?php
declare(strict_types=1);

/**
 * Shared bootstrap for the CLI test scripts in tests/.
 * Runs against the database configured in .env (or real environment variables).
 * Usage: php tests/run.php   (from the farm-system directory)
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$_SESSION = $_SESSION ?? [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$GLOBALS['__test_results'] = ['passed' => 0, 'failed' => 0, 'messages' => []];

function test_assert(bool $condition, string $label): bool
{
    if ($condition) {
        $GLOBALS['__test_results']['passed']++;
        echo "  \033[32mPASS\033[0m {$label}\n";
    } else {
        $GLOBALS['__test_results']['failed']++;
        $GLOBALS['__test_results']['messages'][] = $label;
        echo "  \033[31mFAIL\033[0m {$label}\n";
    }
    return $condition;
}

function test_same(mixed $expected, mixed $actual, string $label): bool
{
    return test_assert($expected === $actual, $label . ($expected === $actual ? '' : ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'));
}

/** Run a callable and capture any throwable. */
function test_capture(callable $fn): ?Throwable
{
    try {
        $fn();
        return null;
    } catch (Throwable $e) {
        return $e;
    }
}

function test_summary(string $suite): int
{
    $r = $GLOBALS['__test_results'];
    echo "\n{$suite}: {$r['passed']} passed, {$r['failed']} failed\n";
    return $r['failed'] === 0 ? 0 : 1;
}
