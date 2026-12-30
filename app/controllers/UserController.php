<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;

final class UserController extends Controller
{
    public function index(): void
    {
        $filters = ['q' => trim((string) ($_GET['q'] ?? '')), 'role_id' => (int) ($_GET['role_id'] ?? 0), 'status' => (string) ($_GET['status'] ?? '')];
        $where = ['1 = 1'];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.job_title LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if ($filters['role_id'] > 0) {
            $where[] = 'u.role_id = ?';
            $params[] = $filters['role_id'];
        }
        if ($filters['status'] === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($filters['status'] === 'inactive') {
            $where[] = 'u.is_active = 0';
        }
        $whereSql = implode(' AND ', $where);
        $perPage = 15;
        $total = (int) DB::fetchColumn("SELECT COUNT(*) FROM users u WHERE $whereSql", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        $users = DB::fetchAll(
            "SELECT u.*, r.name AS role_name, f.name AS farm_name,
                (SELECT GROUP_CONCAT(fa.name ORDER BY fa.name SEPARATOR ', ') FROM user_farm_access ufa JOIN farms fa ON fa.id = ufa.farm_id WHERE ufa.user_id = u.id) AS extra_farms
             FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN farms f ON f.id = u.farm_id
             WHERE $whereSql ORDER BY u.name LIMIT $perPage OFFSET $offset",
            $params
        );
        $this->view('admin/users/index', [
            'title' => 'Users', 'users' => $users, 'roles' => DB::fetchAll('SELECT id, name FROM roles ORDER BY name'),
            'filters' => $filters, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'canCreate' => Auth::can('users.create'), 'canUpdate' => Auth::can('users.update'),
            'canDelete' => Auth::can('users.delete'), 'canOverrides' => Auth::can('users.assign_permissions'),
            'canImpersonate' => Auth::can('admin.impersonate'),
        ]);
    }

    public function create(): void
    {
        $this->view('admin/users/form', [
            'title' => 'New user', 'user' => null, 'farmIds' => [$this->currentFarmId()],
            'roles' => DB::fetchAll('SELECT id, name, slug, description FROM roles ORDER BY name'),
            'farms' => DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . $this->ph() . ') ORDER BY name', Auth::farmIds() ?: [0]),
            'errors' => $_SESSION['_errors'] ?? [],
        ]);
        unset($_SESSION['_errors']);
    }

    public function store(): void
    {
        $post = $_POST;
        $data = $this->payload($post, null);
        $errors = $this->validate($data, null);
        $farmIds = $this->farmIdsFrom($post);
        if ($errors) {
            $this->failValidation($errors, $post, 'User could not be created.', '/admin/users/create');
        }
        try {
            $userId = DB::transaction(function () use ($data, $farmIds): int {
                $id = DB::insert('users', array_merge(array_diff_key($data, ['password' => true]), ['password_hash' => password_hash($data['password'], PASSWORD_BCRYPT), 'created_by' => Auth::id(), 'updated_by' => Auth::id()]));
                $this->syncFarms($id, $farmIds);
                AuditService::log('create', 'user', $id, null, array_diff_key($data, ['password' => true]) + ['id' => $id, 'farm_ids' => $farmIds]);
                return $id;
            });
            $this->flashSuccess('User created: ' . $data['name'] . '.');
            $this->redirect('/admin/users/' . $userId . '/edit');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $_SESSION['_old'] = array_diff_key($post, ['password' => true, 'password_confirmation' => true]);
            $this->redirect('/admin/users/create');
        }
    }

    public function edit(string $id = ''): void
    {
        $user = DB::fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        $this->guardTarget($user);
        $farmIds = array_map('intval', array_column(DB::fetchAll('SELECT farm_id FROM user_farm_access WHERE user_id = ?', [(int) $id]), 'farm_id'));
        if (!empty($user['farm_id']) && !in_array((int) $user['farm_id'], $farmIds, true)) {
            $farmIds[] = (int) $user['farm_id'];
        }
        $this->view('admin/users/form', [
            'title' => 'Edit user', 'user' => $user, 'farmIds' => $farmIds,
            'roles' => DB::fetchAll('SELECT id, name, slug, description FROM roles ORDER BY name'),
            'farms' => DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . $this->ph() . ') ORDER BY name', Auth::farmIds() ?: [0]),
            'errors' => $_SESSION['_errors'] ?? [],
            'canOverrides' => Auth::can('users.assign_permissions'), 'canImpersonate' => Auth::can('admin.impersonate'),
        ]);
        unset($_SESSION['_errors']);
    }

    public function update(string $id = ''): void
    {
        $user = DB::fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        $this->guardTarget($user);
        $post = $_POST;
        $data = $this->payload($post, $user);
        $errors = $this->validate($data, $user);
        if ((int) $user['id'] === (int) Auth::id() && empty($data['is_active'])) {
            $errors['is_active'] = 'You cannot deactivate your own account.';
        }
        $farmIds = $this->farmIdsFrom($post);
        if ($errors) {
            $this->failValidation($errors, array_diff_key($post, ['password' => true, 'password_confirmation' => true]), 'User could not be saved.', '/admin/users/' . (int) $id . '/edit');
        }
        try {
            DB::transaction(function () use ($id, $data, $user, $farmIds): void {
                $update = $data;
                unset($update['password']);
                if (!empty($data['password'])) {
                    $update['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
                }
                $update['updated_by'] = Auth::id();
                DB::update('users', $update, 'id = ?', [(int) $id]);
                $this->syncFarms((int) $id, $farmIds);
                AuditService::log('update', 'user', (int) $id, array_diff_key($user, ['password_hash' => true]), array_diff_key($update, ['password_hash' => true]) + ['farm_ids' => $farmIds]);
            });
            $this->flashSuccess('User updated.');
            $this->redirect('/admin/users/' . (int) $id . '/edit');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $this->redirect('/admin/users/' . (int) $id . '/edit');
        }
    }

    public function destroy(string $id = ''): void
    {
        $user = DB::fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            $this->flashError('User not found.');
            $this->redirect('/admin/users');
        }
        if ((int) $user['id'] === (int) Auth::id()) {
            $this->flashError('You cannot delete your own account.');
            $this->redirect('/admin/users');
        }
        if ((int) $user['is_super_admin'] === 1 && (int) (Auth::user()['is_super_admin'] ?? 0) !== 1) {
            $this->flashError('Only a Super Admin can delete a Super Admin account.');
            $this->redirect('/admin/users');
        }
        try {
            DB::delete('users', 'id = ?', [(int) $id]);
            AuditService::log('delete', 'user', (int) $id, array_diff_key($user, ['password_hash' => true]), null);
            $this->flashSuccess('User deleted.');
        } catch (\Throwable $e) {
            $this->flashError(str_starts_with((string) $e->getCode(), '23') ? 'This user is linked to historical records and cannot be deleted. Deactivate the account instead.' : $e->getMessage());
        }
        $this->redirect('/admin/users');
    }

    public function overrides(string $id = ''): void
    {
        $user = DB::fetch('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [(int) $id]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        $permissions = DB::fetchAll('SELECT * FROM permissions ORDER BY sort_order, id');
        $rolePermIds = array_map('intval', array_column(DB::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = ?', [(int) $user['role_id']]), 'permission_id'));
        $overrides = [];
        foreach (DB::fetchAll('SELECT permission_id, effect FROM user_permissions WHERE user_id = ?', [(int) $id]) as $row) {
            $overrides[(int) $row['permission_id']] = $row['effect'];
        }
        $grouped = [];
        foreach ($permissions as $perm) {
            $grouped[$perm['module']][] = $perm;
        }
        $this->view('admin/users/permissions', [
            'title' => 'Permission overrides · ' . $user['name'], 'user' => $user, 'grouped' => $grouped,
            'rolePermIds' => array_fill_keys($rolePermIds, true), 'overrides' => $overrides,
        ]);
    }

    public function saveOverrides(string $id = ''): void
    {
        $user = DB::fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        $input = request()->post('overrides', []);
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }
        $valid = array_fill_keys(array_map('intval', array_column(DB::fetchAll('SELECT id FROM permissions'), 'id')), true);
        $clean = [];
        foreach ((array) $input as $permId => $effect) {
            $permId = (int) $permId;
            if (!isset($valid[$permId])) {
                continue;
            }
            if ($effect === 'allow' || $effect === 'deny') {
                $clean[$permId] = $effect;
            }
        }
        $old = DB::fetchAll('SELECT permission_id, effect FROM user_permissions WHERE user_id = ?', [(int) $id]);
        DB::transaction(function () use ($id, $clean): void {
            DB::execute('DELETE FROM user_permissions WHERE user_id = ?', [(int) $id]);
            foreach ($clean as $permId => $effect) {
                DB::insert('user_permissions', ['user_id' => (int) $id, 'permission_id' => $permId, 'effect' => $effect, 'updated_by' => Auth::id()]);
            }
        });
        AuditService::log('update', 'user_permissions', (int) $id, ['overrides' => $old], ['overrides' => $clean]);
        if (request()->wantsJson()) {
            Response::ok(['overrides' => $clean], 'Permission overrides saved. Changes take effect immediately.');
        }
        $this->flashSuccess('Permission overrides saved. Changes take effect immediately.');
        $this->redirect('/admin/users/' . (int) $id . '/permissions');
    }

    public function impersonate(string $id = ''): void
    {
        $target = DB::fetch('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$target) {
            $this->flashError('User not found.');
            $this->redirect('/admin/users');
        }
        $realId = (int) (Auth::isImpersonating() ? $_SESSION['impersonator_id'] : Auth::id());
        if (Auth::impersonate((int) $id)) {
            AuditService::log('impersonate', 'user', (int) $id, ['admin_id' => $realId], ['impersonating' => $id, 'as' => $target['email']]);
            $this->flashSuccess('You are now viewing the app as ' . $target['name'] . '. Use "Stop impersonating" in the banner to return.');
            $this->redirect('/dashboard');
        }
        $this->flashError('That account cannot be impersonated.');
        $this->redirect('/admin/users');
    }

    public function stopImpersonating(): void
    {
        $targetId = Auth::id();
        if (Auth::stopImpersonating()) {
            AuditService::log('stop_impersonate', 'user', $targetId, ['impersonating' => $targetId], ['admin_id' => Auth::id()]);
            $this->flashSuccess('Returned to your administrator account.');
            $this->redirect('/admin/users');
        }
        $this->redirect('/dashboard');
    }

    private function payload(array $post, ?array $existing): array
    {
        $isSuper = (int) (Auth::user()['is_super_admin'] ?? 0) === 1;
        $farmId = (int) ($post['farm_id'] ?? 0) ?: null;
        return [
            'name' => trim((string) ($post['name'] ?? '')),
            'email' => strtolower(trim((string) ($post['email'] ?? ''))),
            'password' => (string) ($post['password'] ?? ''),
            'role_id' => (int) ($post['role_id'] ?? 0),
            'farm_id' => $farmId,
            'phone' => trim((string) ($post['phone'] ?? '')) ?: null,
            'job_title' => trim((string) ($post['job_title'] ?? '')) ?: null,
            'hourly_rate' => (float) ($post['hourly_rate'] ?? 0),
            'is_active' => !empty($post['is_active']) ? 1 : 0,
            'is_super_admin' => $isSuper ? (!empty($post['is_super_admin']) ? 1 : 0) : (int) ($existing['is_super_admin'] ?? 0),
            'theme' => in_array((string) ($post['theme'] ?? 'dark'), ['dark', 'light'], true) ? (string) ($post['theme'] ?? 'dark') : 'dark',
        ];
    }

    /** @return array<string,string> */
    private function validate(array $data, ?array $existing): array
    {
        $rules = [
            'name' => 'required|max:120', 'email' => 'required|email|max:160' . ($existing ? '|unique:users,email,' . (int) $existing['id'] : '|unique:users,email'),
            'role_id' => 'required|integer|exists:roles,id', 'farm_id' => 'nullable|integer|exists:farms,id',
            'phone' => 'nullable|max:40', 'job_title' => 'nullable|max:100', 'hourly_rate' => 'nullable|numeric|between:0,100000',
        ];
        $labels = ['role_id' => 'Role', 'farm_id' => 'Home farm', 'hourly_rate' => 'Hourly rate'];
        if ($existing === null) {
            $rules['password'] = 'required|password|max:200';
        } elseif ($data['password'] !== '') {
            $rules['password'] = 'password|max:200';
        }
        $check = $data;
        if ($existing && $data['password'] === '') {
            $check['password'] = 'placeholder'; // skip empty optional password
            unset($rules['password']);
        }
        $errors = Validator::validate($check, $rules, $labels);
        if ($data['farm_id'] !== null && !in_array((int) $data['farm_id'], Auth::farmIds(), true)) {
            $errors['farm_id'] = 'You do not have access to that farm.';
        }
        if (!empty($data['is_super_admin']) && (int) (Auth::user()['is_super_admin'] ?? 0) !== 1) {
            $errors['is_super_admin'] = 'Only a Super Admin can grant Super Admin access.';
        }
        if ((int) (Auth::user()['is_super_admin'] ?? 0) !== 1 && $data['role_id'] > 0) {
            $roleSlug = (string) DB::fetchColumn('SELECT slug FROM roles WHERE id = ?', [$data['role_id']]);
            $roleUnchanged = $existing !== null && (int) $existing['role_id'] === (int) $data['role_id'];
            if ($roleSlug === 'admin' && !$roleUnchanged) {
                $errors['role_id'] = 'Only a Super Admin can assign the Admin role.';
            }
        }
        if ($existing && (int) $existing['is_super_admin'] === 1 && (int) $data['is_super_admin'] !== 1 && (int) $existing['id'] === (int) Auth::id()) {
            $errors['is_super_admin'] = 'You cannot remove your own Super Admin access.';
        }
        return $errors;
    }

    /** @return int[] */
    private function farmIdsFrom(array $post): array
    {
        $ids = array_map('intval', (array) ($post['farm_ids'] ?? []));
        $home = (int) ($post['farm_id'] ?? 0);
        if ($home > 0) {
            $ids[] = $home;
        }
        $allowed = Auth::farmIds();
        return array_values(array_unique(array_filter($ids, static fn(int $id): bool => $id > 0 && in_array($id, $allowed, true))));
    }

    private function syncFarms(int $userId, array $farmIds): void
    {
        DB::execute('DELETE FROM user_farm_access WHERE user_id = ?', [$userId]);
        foreach ($farmIds as $farmId) {
            DB::insert('user_farm_access', ['user_id' => $userId, 'farm_id' => $farmId]);
        }
    }

    private function guardTarget(array $user): void
    {
        if ((int) $user['is_super_admin'] === 1 && (int) (Auth::user()['is_super_admin'] ?? 0) !== 1 && (int) $user['id'] !== (int) Auth::id()) {
            abort(403, 'Only a Super Admin can modify a Super Admin account.');
        }
    }

    private function ph(): string
    {
        $ids = Auth::farmIds();
        return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
    }
}
