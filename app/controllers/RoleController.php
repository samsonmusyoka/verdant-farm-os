<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;

final class RoleController extends Controller
{
    public function index(): void
    {
        $roles = DB::fetchAll(
            'SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count,
                    (SELECT COUNT(*) FROM permissions) AS total_permissions
             FROM roles r ORDER BY r.id'
        );
        $this->view('admin/roles/index', ['title' => 'Roles & permissions', 'roles' => $roles, 'canManage' => Auth::can('roles.manage')]);
    }

    public function create(): void
    {
        $this->view('admin/roles/form', ['title' => 'New role', 'role' => null, 'errors' => $_SESSION['_errors'] ?? []]);
        unset($_SESSION['_errors']);
    }

    public function store(): void
    {
        $post = $_POST;
        $data = $this->payload($post);
        $errors = $this->validate($data, null);
        if ($errors) {
            $this->failValidation($errors, $post, 'Role could not be created.', '/admin/roles/create');
        }
        $id = DB::insert('roles', array_merge($data, ['is_system' => 0, 'created_by' => Auth::id(), 'updated_by' => Auth::id()]));
        AuditService::log('create', 'role', $id, null, array_merge($data, ['id' => $id]));
        $this->flashSuccess('Role created. Tick the permissions it should grant.');
        $this->redirect('/admin/roles/' . $id . '/permissions');
    }

    public function edit(string $id = ''): void
    {
        $role = DB::fetch('SELECT * FROM roles WHERE id = ?', [(int) $id]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $this->view('admin/roles/form', ['title' => 'Edit role', 'role' => $role, 'errors' => $_SESSION['_errors'] ?? []]);
        unset($_SESSION['_errors']);
    }

    public function update(string $id = ''): void
    {
        $role = DB::fetch('SELECT * FROM roles WHERE id = ?', [(int) $id]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $post = $_POST;
        $data = $this->payload($post);
        $errors = $this->validate($data, $role);
        if ($errors) {
            $this->failValidation($errors, $post, 'Role could not be saved.', '/admin/roles/' . (int) $id . '/edit');
        }
        $data['updated_by'] = Auth::id();
        if ($role['slug'] === 'admin' && $data['slug'] !== 'admin') {
            $this->flashError('The built-in Admin role slug cannot be changed.');
            $this->redirect('/admin/roles/' . (int) $id . '/edit');
        }
        DB::update('roles', $data, 'id = ?', [(int) $id]);
        AuditService::log('update', 'role', (int) $id, $role, $data);
        $this->flashSuccess('Role updated.');
        $this->redirect('/admin/roles');
    }

    public function destroy(string $id = ''): void
    {
        $role = DB::fetch('SELECT * FROM roles WHERE id = ?', [(int) $id]);
        if (!$role) {
            $this->flashError('Role not found.');
            $this->redirect('/admin/roles');
        }
        if ((int) $role['is_system'] === 1 || $role['slug'] === 'admin') {
            $this->flashError('System roles cannot be deleted.');
            $this->redirect('/admin/roles');
        }
        $users = (int) DB::fetchColumn('SELECT COUNT(*) FROM users WHERE role_id = ?', [(int) $id]);
        if ($users > 0) {
            $this->flashError('This role is assigned to ' . $users . ' user(s). Reassign them before deleting the role.');
            $this->redirect('/admin/roles');
        }
        try {
            DB::delete('roles', 'id = ?', [(int) $id]);
            AuditService::log('delete', 'role', (int) $id, $role, null);
            $this->flashSuccess('Role deleted.');
        } catch (\Throwable $e) {
            $this->flashError('This role is referenced by other records and cannot be deleted.');
        }
        $this->redirect('/admin/roles');
    }

    public function permissions(string $id = ''): void
    {
        $role = DB::fetch('SELECT * FROM roles WHERE id = ?', [(int) $id]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $permissions = DB::fetchAll('SELECT * FROM permissions ORDER BY sort_order, id');
        $granted = array_fill_keys(array_map('intval', array_column(DB::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = ?', [(int) $id]), 'permission_id')), true);
        $grouped = [];
        foreach ($permissions as $perm) {
            $grouped[$perm['module']][] = $perm;
        }
        $this->view('admin/roles/permissions', [
            'title' => 'Permissions · ' . $role['name'], 'role' => $role, 'grouped' => $grouped, 'granted' => $granted,
            'totalPermissions' => count($permissions),
        ]);
    }

    public function savePermissions(string $id = ''): void
    {
        $role = DB::fetch('SELECT * FROM roles WHERE id = ?', [(int) $id]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $input = request()->post('permission_ids', []);
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }
        $valid = array_fill_keys(array_map('intval', array_column(DB::fetchAll('SELECT id FROM permissions'), 'id')), true);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $input), static fn(int $pid): bool => isset($valid[$pid]))));
        $old = array_map('intval', array_column(DB::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = ?', [(int) $id]), 'permission_id'));
        DB::transaction(function () use ($id, $ids): void {
            DB::execute('DELETE FROM role_permissions WHERE role_id = ?', [(int) $id]);
            foreach ($ids as $pid) {
                DB::insert('role_permissions', ['role_id' => (int) $id, 'permission_id' => $pid]);
            }
            DB::update('roles', ['updated_by' => Auth::id()], 'id = ?', [(int) $id]);
        });
        sort($old);
        sort($ids);
        AuditService::log('update', 'role_permissions', (int) $id, ['permission_ids' => $old], ['permission_ids' => $ids]);
        if (request()->wantsJson()) {
            Response::ok(['count' => count($ids)], 'Permissions saved. Changes take effect immediately.');
        }
        $this->flashSuccess('Permissions saved for ' . $role['name'] . '. Changes take effect immediately.');
        $this->redirect('/admin/roles/' . (int) $id . '/permissions');
    }

    private function payload(array $post): array
    {
        return [
            'name' => trim((string) ($post['name'] ?? '')),
            'slug' => strtolower(trim((string) ($post['slug'] ?? ''))),
            'description' => trim((string) ($post['description'] ?? '')) ?: null,
        ];
    }

    /** @return array<string,string> */
    private function validate(array $data, ?array $existing): array
    {
        $slugRule = 'required|max:80|unique:roles,slug' . ($existing ? ',' . (int) $existing['id'] : '');
        $errors = Validator::validate($data, ['name' => 'required|max:80|unique:roles,name' . ($existing ? ',' . (int) $existing['id'] : ''), 'slug' => $slugRule, 'description' => 'nullable|max:255']);
        if ($data['slug'] !== '' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $data['slug'])) {
            $errors['slug'] = 'Use lowercase letters, numbers and single hyphens (e.g. farm-supervisor).';
        }
        return $errors;
    }
}
