<?php
declare(strict_types=1);

/**
 * Test runner: executes every tests/test_*.php script in its own PHP process
 * and aggregates the exit codes.
 *
 * Usage (from the farm-system directory):
 *   php tests/run.php
 */

$files = glob(__DIR__ . '/test_*.php') ?: [];
sort($files);

if (!$files) {
    fwrite(STDERR, "No test files found in " . __DIR__ . "\n");
    exit(1);
}

$failed = [];
foreach ($files as $file) {
    echo "\n\033[1m▶ " . basename($file) . "\033[0m\n";
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1';
    passthru($cmd, $code);
    if ($code !== 0) {
        $failed[] = basename($file);
    }
}

echo "\n==============================================\n";
if ($failed) {
    echo "\033[31mFAILED suites:\033[0m " . implode(', ', $failed) . "\n";
    exit(1);
}
echo "\033[32mAll test suites passed.\033[0m (" . count($files) . " files)\n";
exit(0);
