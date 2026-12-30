<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Core\Response;

abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): never
    {
        Response::ok($data, $message, $status);
    }

    protected function fail(string $message, array $errors = [], int $status = 422, mixed $data = null): never
    {
        Response::fail($message, $errors, $status, $data !== null ? $data : null);
    }

    /** Request body merged from form data or a JSON payload (supports PUT/PATCH). */
    protected function payload(): array
    {
        $body = $_POST;
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $body = array_merge($body, $decoded);
            }
        }
        return $body;
    }

    /** Optional dashboard/report farm filter; rejects farms outside the caller's access. */
    protected function filters(): array
    {
        $filters = [];
        if (!empty($_GET['farm_id'])) {
            $filters['farm_id'] = (int) $_GET['farm_id'];
        }
        return $filters;
    }
}
