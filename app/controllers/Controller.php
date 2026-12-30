<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Services\AuditService;

abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'app'): void
    {
        View::render($template, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path, int $status = 302): never
    {
        Response::redirect($path, $status);
    }

    protected function back(string $fallback = '/dashboard'): never
    {
        Response::back($fallback);
    }

    protected function flashSuccess(string $message): void
    {
        \flash_set('success', $message);
    }

    protected function flashError(string $message): void
    {
        \flash_set('error', $message);
    }

    protected function failValidation(array $errors, array $old = [], string $message = 'Please correct the highlighted fields.', string $fallback = ''): never
    {
        $_SESSION['_old'] = $old;
        $_SESSION['_errors'] = $errors;
        \flash_set('error', $message . ' ' . implode(' ', array_slice($errors, 0, 3)));
        $this->back($fallback ?: '/dashboard');
    }

    protected function currentFarmId(): ?int
    {
        return Auth::currentFarmId();
    }

    protected function audit(string $action, string $entity, ?int $entityId = null, ?array $old = null, ?array $new = null): void
    {
        AuditService::log($action, $entity, $entityId, $old, $new);
    }

    protected function requireFarmAccess(int $farmId): void
    {
        if (!in_array($farmId, Auth::farmIds(), true)) {
            abort(403, 'You do not have access to this farm.');
        }
    }
}
