<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Services\OpsService;

final class PermissionMiddleware
{
    /**
     * Enforce the @permission declared on a route. `ops:{table}:{action}`
     * resolves against config/ops.php metadata before checking the user's
     * effective permissions (role grants + per-user allow/deny overrides).
     */
    public function handle(string $permission, array $params, array $route = []): void
    {
        if (str_starts_with($permission, 'ops:')) {
            $parts = explode(':', $permission);
            $table = (string) ($parts[1] ?? '');
            $action = (string) ($parts[2] ?? 'view');
            $table = $table === 'table' ? ($params['table'] ?? '') : $table;
            if (!OpsService::tableExists($table)) {
                throw new HttpException(404, 'Unknown data table.');
            }
            $permission = OpsService::permissionFor($table, (string) $action);
        }
        if (!Auth::can($permission)) {
            if (request()->wantsJson()) {
                throw new HttpException(403, 'You do not have permission to perform this action (' . $permission . ').');
            }
            throw new HttpException(403, 'You do not have permission to access this area. Required permission: ' . $permission . '.');
        }
    }
}
