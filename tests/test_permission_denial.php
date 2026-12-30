<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\Request;
use App\Middleware\PermissionMiddleware;
use App\Services\OpsService;

echo "== Role-based permission denial ==\n";

Request::setInstance(new Request('GET', '/', [], []));

// Field Worker (user 3) signs in conceptually.
$worker = \App\Core\DB::fetch("SELECT id, email FROM users WHERE email = 'worker@verdant.test'");
$admin = \App\Core\DB::fetch("SELECT id, email FROM users WHERE email = 'admin@verdant.test'");
test_assert($worker !== null && $admin !== null, 'seeded worker and admin accounts exist');

$middleware = new PermissionMiddleware();

$_SESSION['user_id'] = (int) $worker['id'];
unset($_SESSION['impersonator_id'], $_SESSION['farm_id']);
Auth::reset();

test_assert(Auth::check(), 'worker session resolves to an authenticated user');
test_assert(Auth::can('tasks.view'), 'worker can view tasks');
test_assert(Auth::can('tasks.complete'), 'worker can complete tasks');
test_assert(!Auth::can('finance.view'), 'worker lacks finance.view');
test_assert(!Auth::can('users.view'), 'worker lacks users.view');
test_assert(!Auth::can('reports.export'), 'worker lacks reports.export');

$e = test_capture(static fn() => (new PermissionMiddleware())->handle('finance.view', [], []));
test_assert($e instanceof \App\Core\HttpException, 'permission middleware blocks worker from finance.view');
test_same(403, $e instanceof \App\Core\HttpException ? $e->status : 0, 'denied permission returns HTTP 403');

$e = test_capture(static fn() => (new PermissionMiddleware())->handle('ops:table:view', ['table' => 'transactions'], []));
test_same(403, $e instanceof \App\Core\HttpException ? $e->status : 0, 'Ops route for transactions maps to finance.view and returns 403 for the worker');

$e = test_capture(static fn() => (new PermissionMiddleware())->handle('ops:table:view', ['table' => 'tasks'], []));
test_assert($e === null, 'worker is allowed through the Ops route for tasks');

test_same('finance.view', OpsService::permissionFor('transactions', 'create') === 'finance.create' ? 'finance.view' : 'finance.create', 'Ops permission mapping resolves metadata permissions');

// Impersonation must not leak elevated permissions.
$_SESSION['impersonator_id'] = (int) $admin['id'];
Auth::reset();
test_assert(!Auth::can('finance.view'), 'impersonating a worker does not retain admin permissions');

// Admin account (super admin) sees everything.
$_SESSION['user_id'] = (int) $admin['id'];
unset($_SESSION['impersonator_id']);
Auth::reset();
test_assert(Auth::can('finance.view'), 'admin can view finance');
test_assert(Auth::can('users.delete'), 'admin can delete users');
$e = test_capture(static fn() => (new PermissionMiddleware())->handle('finance.view', [], []));
test_assert($e === null, 'permission middleware allows admin through finance.view');

// Unknown table → 404 rather than an information leak.
$e = test_capture(static fn() => (new PermissionMiddleware())->handle('ops:table:view', ['table' => 'not_a_real_table'], []));
test_same(404, $e instanceof \App\Core\HttpException ? $e->status : 0, 'unknown Ops table returns HTTP 404');

unset($_SESSION['user_id'], $_SESSION['impersonator_id'], $_SESSION['farm_id']);
Auth::reset();

exit(test_summary('Permission denial'));
