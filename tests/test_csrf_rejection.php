<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\CSRF;
use App\Core\HttpException;
use App\Core\Request;

echo "== CSRF rejection on state-changing requests ==\n";

$token = bin2hex(random_bytes(32));
$_SESSION['_csrf'] = $token;

// 1) POST without any token → 419.
Request::setInstance(new Request('POST', '/admin/ops/plots', [], []));
$e = test_capture(static fn() => CSRF::validate());
test_assert($e instanceof HttpException, 'POST without a token throws HttpException');
test_same(419, $e instanceof HttpException ? $e->status : 0, 'missing token is rejected with HTTP 419');

// 2) POST with a wrong token → 419.
Request::setInstance(new Request('POST', '/admin/ops/plots', [], ['csrf_token' => 'wrong-token']));
$e = test_capture(static fn() => CSRF::validate());
test_same(419, $e instanceof HttpException ? $e->status : 0, 'invalid token is rejected with HTTP 419');

// 3) POST with the session token in the body → accepted.
Request::setInstance(new Request('POST', '/admin/ops/plots', [], ['csrf_token' => $token]));
$e = test_capture(static fn() => CSRF::validate());
test_assert($e === null, 'valid token in the form body is accepted');

// 4) POST with the token in the X-CSRF-Token header (AJAX/API) → accepted.
$_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
Request::setInstance(new Request('POST', '/api/v1/ops/plots', [], []));
$e = test_capture(static fn() => CSRF::validate());
test_assert($e === null, 'valid X-CSRF-Token header is accepted for AJAX/API requests');
unset($_SERVER['HTTP_X_CSRF_TOKEN']);

// 5) PUT without a token → 419 (method override via _method).
Request::setInstance(new Request('POST', '/api/v1/ops/plots/1', [], ['_method' => 'PUT']));
$e = test_capture(static fn() => CSRF::validate());
test_same(419, $e instanceof HttpException ? $e->status : 0, 'PUT (via _method override) without a token is rejected with HTTP 419');

// 6) GET requests are never blocked by CSRF.
Request::setInstance(new Request('GET', '/admin/ops/plots', [], []));
$e = test_capture(static fn() => CSRF::validate());
test_assert($e === null, 'GET requests pass through without a token');

// 7) Tokens are bound to the session: a token from a different session fails.
$_SESSION['_csrf'] = bin2hex(random_bytes(32));
Request::setInstance(new Request('POST', '/login', [], ['csrf_token' => $token]));
$e = test_capture(static fn() => CSRF::validate());
test_same(419, $e instanceof HttpException ? $e->status : 0, 'a token from another session is rejected');

exit(test_summary('CSRF protection'));
