<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\OpsService;

final class OpsController extends Controller
{
    public function dataManager(): void
    {
        $groups = [];
        foreach (OpsService::groupedTables() as $group => $tables) {
            foreach ($tables as $table => $def) {
                if (Auth::can(OpsService::permissionFor($table, 'view'))) {
                    $groups[$group][$table] = $def;
                }
            }
        }
        $this->view('admin/data', ['title' => 'Data manager', 'groups' => $groups]);
    }

    public function index(string $table = ''): void
    {
        $def = OpsService::definition($table);
        $result = OpsService::paginate($table, $_GET);
        $statusOptions = $def['fields']['status']['options'] ?? [];
        $this->view('ops/index', [
            'title' => $def['label'],
            'table' => $table,
            'def' => $def,
            'result' => $result,
            'statusOptions' => $statusOptions,
            'canCreate' => Auth::can(OpsService::permissionFor($table, 'create')),
            'canUpdate' => Auth::can(OpsService::permissionFor($table, 'update')),
            'canDelete' => Auth::can(OpsService::permissionFor($table, 'delete')),
        ]);
    }

    public function create(string $table = ''): void
    {
        $def = OpsService::definition($table);
        $fields = OpsService::prepareFields($table);
        $row = [];
        foreach ($fields as $name => $meta) {
            $row[$name] = $meta['type'] === 'checkbox' ? 0 : '';
        }
        if (isset($fields['farm_id'])) {
            $row['farm_id'] = $this->currentFarmId() ?? '';
        }
        $this->view('ops/form', [
            'title' => 'New ' . strtolower((string) $def['singular']),
            'table' => $table, 'def' => $def, 'fields' => $fields, 'row' => $row,
            'mode' => 'create', 'errors' => $_SESSION['_errors'] ?? [],
        ]);
        unset($_SESSION['_errors']);
    }

    public function store(string $table = ''): void
    {
        OpsService::definition($table);
        $this->guardWrite($table);
        try {
            $id = OpsService::create($table, $_POST);
            $this->flashSuccess('Record created successfully.');
            $this->redirect('/admin/ops/' . $table . '/' . $id . '/edit');
        } catch (ValidationException $e) {
            $this->failValidation($e->errors, $_POST, 'Please correct the highlighted fields.', '/admin/ops/' . $table . '/create');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $_SESSION['_old'] = $_POST;
            $this->redirect('/admin/ops/' . $table . '/create');
        }
    }

    public function edit(string $table = '', string $id = ''): void
    {
        $def = OpsService::definition($table);
        $row = OpsService::find($table, (int) $id);
        $fields = OpsService::prepareFields($table);
        $this->view('ops/form', [
            'title' => 'Edit ' . strtolower((string) $def['singular']),
            'table' => $table, 'def' => $def, 'fields' => $fields, 'row' => $row,
            'mode' => 'edit', 'errors' => $_SESSION['_errors'] ?? [],
        ]);
        unset($_SESSION['_errors']);
    }

    public function update(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        $this->guardWrite($table);
        try {
            OpsService::update($table, (int) $id, $_POST);
            $this->flashSuccess('Changes saved.');
            $this->redirect('/admin/ops/' . $table . '/' . $id . '/edit');
        } catch (ValidationException $e) {
            $this->failValidation($e->errors, $_POST, 'Please correct the highlighted fields.', '/admin/ops/' . $table . '/' . $id . '/edit');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $this->redirect('/admin/ops/' . $table . '/' . $id . '/edit');
        }
    }

    public function destroy(string $table = '', string $id = ''): void
    {
        OpsService::definition($table);
        try {
            OpsService::delete($table, (int) $id);
            $this->flashSuccess('Record deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/admin/ops/' . $table);
    }

    public function bulk(string $table = ''): void
    {
        OpsService::definition($table);
        $action = (string) request()->post('action', '');
        $rawIds = request()->post('ids', []);
        $ids = is_array($rawIds) ? $rawIds : array_map('trim', explode(',', (string) $rawIds));
        $status = (string) request()->post('status', '');
        try {
            if ($action === 'delete') {
                if (!Auth::can(OpsService::permissionFor($table, 'delete'))) {
                    throw new \RuntimeException('You do not have permission to delete these records.');
                }
            } elseif (!Auth::can(OpsService::permissionFor($table, 'update'))) {
                throw new \RuntimeException('You do not have permission to change these records.');
            }
            $count = OpsService::bulk($table, $action, $ids, $status ?: null);
            $this->flashSuccess($count . ' record(s) updated.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->back('/admin/ops/' . $table);
    }

    public function export(string $table = ''): void
    {
        OpsService::definition($table);
        $csv = OpsService::exportCsv($table, $_GET);
        Response::download($table . '-export-' . date('Ymd-His') . '.csv', $csv, 'text/csv; charset=utf-8');
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $groups = [];
        if ($q !== '') {
            foreach (OpsService::groupedTables() as $group => $tables) {
                foreach ($tables as $table => $def) {
                    if (empty($def['search']) || !Auth::can(OpsService::permissionFor($table, 'view'))) {
                        continue;
                    }
                    $res = OpsService::paginate($table, ['q' => $q, 'per_page' => 5, 'page' => 1]);
                    if ($res['rows']) {
                        $groups[] = ['group' => $group, 'table' => $table, 'label' => $def['label'], 'icon' => $def['icon'] ?? 'database', 'rows' => $res['rows'], 'total' => $res['total'], 'columns' => array_slice($def['list'] ?? [], 0, 4), 'def' => $def];
                    }
                }
            }
        }
        $people = [];
        if ($q !== '' && Auth::can('users.view')) {
            $people = DB::fetchAll('SELECT u.id, u.name, u.email, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.name LIMIT 8', ['%' . $q . '%', '%' . $q . '%']);
        }
        $this->view('admin/search', ['title' => 'Search', 'q' => $q, 'groups' => $groups, 'people' => $people]);
    }

    private function guardWrite(string $table): void
    {
        // Belt-and-braces: route middleware already checked create/update; verify farm access handled in service.
        if (!Auth::check()) {
            abort(401);
        }
    }
}
