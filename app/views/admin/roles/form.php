<?php
/**
 * Create / edit role.
 * Vars: $role (null for create), $errors.
 */
$isEdit = $role !== null;
$errors = $errors ?? [];
$val = static function (string $key, mixed $default = '') use ($role): mixed {
    if ($role !== null) {
        return $role[$key] ?? $default;
    }
    return old($key, $default);
};
$isAdminSystem = $isEdit && $role['slug'] === 'admin';
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/roles')) ?>">Roles &amp; permissions</a><span>/</span>
    <span><?= $isEdit ? e((string) $role['name']) : 'New role' ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Access control</p>
        <h1><?= $isEdit ? 'Edit role' : 'New role' ?></h1>
        <p class="subtitle"><?= $isEdit ? 'Rename the role or update its description. Permissions are edited on the dedicated matrix screen.' : 'Give the role a clear name and slug, then choose its permissions on the next screen.' ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/roles')) ?>"><?= icon('back') ?> All roles</a>
        <?php if ($isEdit): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/admin/roles/' . (int) $role['id'] . '/permissions')) ?>"><?= icon('shield') ?> Permissions</a><?php endif; ?>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert" style="margin-bottom:1rem">
        <strong>Please fix the following:</strong>
        <ul style="margin:.4rem 0 0 1.1rem"><?php foreach ($errors as $msg): ?><li><?= e((string) $msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($isEdit ? '/admin/roles/' . (int) $role['id'] : '/admin/roles')) ?>" class="glass-card" data-dirty-check>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field">
            <label class="form-label" for="name">Role name <span class="req">*</span></label>
            <input class="form-control" type="text" id="name" name="name" maxlength="80" required value="<?= e((string) $val('name')) ?>" placeholder="e.g. Farm Supervisor">
        </div>
        <div class="field">
            <label class="form-label" for="slug">Slug <span class="req">*</span></label>
            <input class="form-control" type="text" id="slug" name="slug" maxlength="80" required value="<?= e((string) $val('slug')) ?>" placeholder="e.g. farm-supervisor" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" <?= $isAdminSystem ? 'readonly' : '' ?>>
            <p class="form-hint">Lowercase letters, numbers and single hyphens.<?= $isAdminSystem ? ' The Admin slug is fixed.' : '' ?></p>
        </div>
        <div class="field field--full">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="2" maxlength="255" placeholder="What is this role responsible for?"><?= e((string) $val('description')) ?></textarea>
        </div>
    </div>
    <div class="form-actions" style="margin-top:1rem;padding-top:1rem">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save role' : 'Create role & choose permissions' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/roles')) ?>">Cancel</a>
    </div>
</form>
