<?php
/**
 * Create / edit user form.
 * Vars: $user (null for create), $farmIds, $roles, $farms, $errors, [$canOverrides, $canImpersonate].
 */
$isEdit = $user !== null;
$errors = $errors ?? [];
$val = static function (string $key, mixed $default = '') use ($user): mixed {
    if ($user !== null) {
        return $user[$key] ?? $default;
    }
    return old($key, $default);
};
$isSuper = (int) (\App\Core\Auth::user()['is_super_admin'] ?? 0) === 1;
$selectedFarmIds = array_map('intval', (array) $farmIds);
$currentRole = (int) $val('role_id', 0);
$isActive = $isEdit ? (int) $user['is_active'] === 1 : true;
$theme = (string) $val('theme', 'dark');
$canOverrides = $canOverrides ?? false;
$canImpersonate = $canImpersonate ?? false;
$canDelete = $canDelete ?? \App\Core\Auth::can('users.delete');
$isSelf = $isEdit && (int) $user['id'] === (int) (\App\Core\Auth::id() ?? 0);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/users')) ?>">Users</a><span>/</span>
    <span><?= $isEdit ? e((string) $user['name']) : 'New user' ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Users</p>
        <h1><?= $isEdit ? 'Edit user' : 'New user' ?></h1>
        <p class="subtitle"><?= $isEdit ? 'Update profile details, role, farm access and status. Leave the password blank to keep the current one.' : 'Create an account, choose its role and grant access to the farms it should see. The user can sign in immediately.' ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users')) ?>"><?= icon('back') ?> All users</a>
        <?php if ($isEdit && $canOverrides): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users/' . (int) $user['id'] . '/permissions')) ?>"><?= icon('shield') ?> Permission overrides</a><?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert" style="margin-bottom:1rem">
        <strong>Please fix the following:</strong>
        <ul style="margin:.4rem 0 0 1.1rem"><?php foreach ($errors as $msg): ?><li><?= e((string) $msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($isEdit ? '/admin/users/' . (int) $user['id'] : '/admin/users')) ?>" class="glass-card" data-dirty-check>
    <?= csrf_field() ?>
    <div class="form-grid form-grid--3">
        <div class="field">
            <label class="form-label" for="name">Full name <span class="req">*</span></label>
            <input class="form-control" type="text" id="name" name="name" maxlength="120" required value="<?= e((string) $val('name')) ?>" autocomplete="off">
        </div>
        <div class="field">
            <label class="form-label" for="email">Email address <span class="req">*</span></label>
            <input class="form-control" type="email" id="email" name="email" maxlength="160" required value="<?= e((string) $val('email')) ?>" autocomplete="off">
        </div>
        <div class="field">
            <label class="form-label" for="phone">Phone <span class="muted small">(optional)</span></label>
            <input class="form-control" type="text" id="phone" name="phone" maxlength="40" value="<?= e((string) $val('phone')) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="job_title">Job title <span class="muted small">(optional)</span></label>
            <input class="form-control" type="text" id="job_title" name="job_title" maxlength="100" value="<?= e((string) $val('job_title')) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="role_id">Role <span class="req">*</span></label>
            <select class="form-control" id="role_id" name="role_id" required>
                <option value="">— Choose a role —</option>
                <?php foreach ($roles as $role): ?>
                    <?php if (!$isSuper && ($role['slug'] ?? '') === 'admin' && $currentRole !== (int) $role['id']) { continue; } ?>
                    <option value="<?= (int) $role['id'] ?>"<?= $currentRole === (int) $role['id'] ? ' selected' : '' ?>><?= e((string) $role['name']) ?><?= !empty($role['description']) ? ' — ' . e(mb_strimwidth((string) $role['description'], 0, 48, '…')) : '' ?></option>
                <?php endforeach; ?>
            </select>
            <p class="form-hint"><?= $isSuper ? 'As a Super Admin you can assign any role, including Admin. Tick “Super Admin” below to also grant admin-level access that bypasses farm scoping.' : 'Role permissions are managed under Roles &amp; permissions; changes apply immediately. Only a Super Admin can assign the Admin role.' ?></p>
        </div>
        <div class="field">
            <label class="form-label" for="hourly_rate">Hourly rate <span class="muted small">(for labour cost calculations)</span></label>
            <input class="form-control" type="number" id="hourly_rate" name="hourly_rate" step="0.01" min="0" max="100000" value="<?= e((string) $val('hourly_rate', '0')) ?>">
        </div>
        <div class="field">
            <label class="form-label" for="password">Password <?= $isEdit ? '<span class="muted small">(leave blank to keep current)</span>' : '<span class="req">*</span>' ?></label>
            <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="200" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password" placeholder="<?= $isEdit ? '••••••••' : 'Minimum 8 characters, mixed case and a number' ?>">
        </div>
        <div class="field">
            <label class="form-label" for="farm_id">Home farm</label>
            <select class="form-control" id="farm_id" name="farm_id">
                <option value="">— None —</option>
                <?php foreach ($farms as $farm): ?>
                    <option value="<?= (int) $farm['id'] ?>"<?= (int) $val('farm_id', 0) === (int) $farm['id'] ? ' selected' : '' ?>><?= e((string) $farm['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="form-label" for="theme">Default theme</label>
            <select class="form-control" id="theme" name="theme">
                <option value="dark"<?= $theme === 'dark' ? ' selected' : '' ?>>Dark (default)</option>
                <option value="light"<?= $theme === 'light' ? ' selected' : '' ?>>Light</option>
            </select>
        </div>
        <div class="field field--full">
            <label class="form-label">Farm access <span class="muted small">(the home farm is always included)</span></label>
            <div class="check-grid">
                <?php foreach ($farms as $farm): ?>
                    <label class="check-row"><input type="checkbox" name="farm_ids[]" value="<?= (int) $farm['id'] ?>"<?= in_array((int) $farm['id'], $selectedFarmIds, true) ? ' checked' : '' ?>> <?= e((string) $farm['name']) ?></label>
                <?php endforeach; ?>
            </div>
            <?php if (!$farms): ?><p class="form-hint">No farms are available to you.</p><?php endif; ?>
        </div>
        <div class="field">
            <label class="check-row"><input type="checkbox" name="is_active" value="1"<?= $isActive ? ' checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Account is active</label>
            <?php if ($isSelf): ?><input type="hidden" name="is_active" value="1"><p class="form-hint">You cannot deactivate your own account.</p><?php endif; ?>
            <p class="form-hint">Inactive users cannot sign in and receive no notifications.</p>
        </div>
        <?php if ($isSuper): ?>
            <div class="field">
                <label class="check-row"><input type="checkbox" name="is_super_admin" value="1"<?= (int) ($user['is_super_admin'] ?? 0) === 1 ? ' checked' : '' ?> <?= ($isSelf && (int) ($user['is_super_admin'] ?? 0) === 1) ? 'disabled' : '' ?>> Super Admin — assign Admin roles, bypass farm scoping</label>
                <?php if ($isSelf && (int) ($user['is_super_admin'] ?? 0) === 1): ?><input type="hidden" name="is_super_admin" value="1"><?php endif; ?>
                <p class="form-hint">Super Admins can create other Admins and Super Admins. Only a Super Admin can grant or revoke this.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="form-actions" style="margin-top:1rem;padding-top:1rem">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save user' : 'Create user' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/users')) ?>">Cancel</a>
    </div>
</form>

<?php if ($isEdit): ?>
    <section class="glass-card" style="margin-top:1rem">
        <div class="card-head"><div><h3>Account actions</h3><p class="sub">Sensitive actions are logged in the audit trail.</p></div></div>
        <div class="flex gap-2 wrap">
            <?php if ($canImpersonate && !$isSelf && (int) $user['is_active'] === 1): ?>
                <form method="post" action="<?= e(url('/admin/users/' . (int) $user['id'] . '/impersonate')) ?>" data-confirm="Impersonate <?= e((string) $user['name']) ?>? You will see the app with their permissions until you click Stop impersonating.">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit"><?= icon('eye') ?> Impersonate user</button>
                </form>
            <?php endif; ?>
            <?php if ($canOverrides): ?>
                <a class="btn btn-ghost" href="<?= e(url('/admin/users/' . (int) $user['id'] . '/permissions')) ?>"><?= icon('shield') ?> Permission overrides</a>
            <?php endif; ?>
            <?php if ($canDelete && !$isSelf): ?>
                <form method="post" action="<?= e(url('/admin/users/' . (int) $user['id'] . '/delete')) ?>" data-confirm="Delete <?= e((string) $user['name']) ?> permanently? Accounts linked to historical records should be deactivated instead.">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger" type="submit"><?= icon('trash') ?> Delete user</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
