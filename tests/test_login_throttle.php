<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\DB;

echo "== Login throttling (5 failed attempts → 60s lockout) ==\n";

$email = 'throttle-suite@verdant.test';
$ip = request()->ip();
DB::execute('DELETE FROM sessions_log WHERE email = ? AND ip_address = ?', [$email, $ip]);

$max = (int) config('security.throttle_attempts', 5);
test_same(5, $max, 'throttle threshold is 5 attempts');
test_same(60, (int) config('security.throttle_lockout', 60), 'lockout window is 60 seconds');

$results = [];
for ($i = 1; $i <= $max; $i++) {
    $results[] = Auth::attempt($email, 'definitely-wrong-' . $i);
}
$failures = array_filter($results, static fn(array $r): bool => $r['ok'] === false && empty($r['locked']));
test_same($max, count($failures), 'first 5 wrong passwords fail normally (no lockout flag yet)');

$locked = Auth::attempt($email, 'definitely-wrong-6');
test_assert($locked['ok'] === false, '6th attempt is rejected');
test_assert(!empty($locked['locked']), '6th attempt is flagged as locked');
test_assert((int) ($locked['retry_after'] ?? 0) > 0 && (int) $locked['retry_after'] <= $max * 12, 'lockout reports a positive retry_after in seconds');

// Even the correct password must be refused while locked out.
$correct = Auth::attempt($email, 'Admin@123');
test_assert($correct['ok'] === false && !empty($correct['locked']), 'correct password is still refused during lockout');

$logged = (int) DB::fetchColumn("SELECT COUNT(*) FROM sessions_log WHERE email = ? AND ip_address = ? AND event = 'login_failed'", [$email, $ip]);
test_assert($logged >= $max, 'failed attempts are recorded in sessions_log (' . $logged . ')');
$lockouts = (int) DB::fetchColumn("SELECT COUNT(*) FROM sessions_log WHERE email = ? AND ip_address = ? AND event = 'lockout'", [$email, $ip]);
test_assert($lockouts >= 1, 'lockout event is recorded in sessions_log');

// Clean up so the demo data is untouched.
DB::execute('DELETE FROM sessions_log WHERE email = ?', [$email]);
Auth::reset();

exit(test_summary('Login throttle'));
