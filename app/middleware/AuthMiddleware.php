<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                throw new \App\Core\HttpException(401, 'Authentication required.');
            }
            \flash_set('error', 'Please sign in to continue.');
            \App\Core\Response::redirect('/login');
        }
    }
}
