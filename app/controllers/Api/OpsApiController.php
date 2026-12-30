<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\OpsService;
use Throwable;

final class OpsApiController extends ApiController
{
    public function index(string $table = ''): void
    {
        OpsService::definition($table);
        $result = OpsService::paginate($table, $_GET);
        $this->ok([
            'rows' => $result['rows'], 'meta' => [
                'total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages'],
                'per_page' => $result['per_page'], 'sort' => $result['sort'], 'dir' => $result['dir'], 'search' => $result['search'],
            ],
        ]);
    }

    public function show(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        $this->ok(OpsService::find($table, (int) $id));
    }

    public function store(string $table = ''): void
    {
        OpsService::definition($table);
        try {
            $id = OpsService::create($table, $this->payload());
            $this->ok(OpsService::find($table, $id), 'Record created.', 201);
        } catch (ValidationException $e) {
            $this->fail('Validation failed.', $e->errors, 422);
        } catch (Throwable $e) {
            $this->fail($e->getMessage(), [], 422);
        }
    }

    public function update(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        try {
            OpsService::update($table, (int) $id, $this->payload());
            $this->ok(OpsService::find($table, (int) $id), 'Record updated.');
        } catch (ValidationException $e) {
            $this->fail('Validation failed.', $e->errors, 422);
        } catch (Throwable $e) {
            $this->fail($e->getMessage(), [], 422);
        }
    }

    public function destroy(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        try {
            OpsService::delete($table, (int) $id);
            $this->ok(['id' => (int) $id], 'Record deleted.');
        } catch (Throwable $e) {
            $this->fail($e->getMessage(), [], 422);
        }
    }

    public function bulk(string $table = ''): void
    {
        OpsService::definition($table);
        $payload = $this->payload();
        $action = (string) ($payload['action'] ?? '');
        $ids = (array) ($payload['ids'] ?? []);
        $status = isset($payload['status']) ? (string) $payload['status'] : null;
        if ($action === 'delete' && !Auth::can(OpsService::permissionFor($table, 'delete'))) {
            $this->fail('You do not have permission to delete these records.', [], 403);
        }
        try {
            $count = OpsService::bulk($table, $action, $ids, $status);
            $this->ok(['affected' => $count], $count . ' record(s) updated.');
        } catch (Throwable $e) {
            $this->fail($e->getMessage(), [], 422);
        }
    }

    public function inline(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        $payload = $this->payload();
        $field = (string) ($payload['field'] ?? '');
        try {
            $row = OpsService::inlineUpdate($table, (int) $id, $field, $payload['value'] ?? null);
            $this->ok($row, 'Saved.');
        } catch (ValidationException $e) {
            $this->fail('Validation failed.', $e->errors, 422);
        } catch (Throwable $e) {
            $this->fail($e->getMessage(), [], 422);
        }
    }

    public function options(string $table = '', string $field = ''): void
    {
        OpsService::definition($table);
        $this->ok(OpsService::options($table, $field, trim((string) ($_GET['q'] ?? ''))));
    }
}
