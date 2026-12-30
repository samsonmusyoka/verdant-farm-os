<?php
/**
 * Role permission matrix.
 * Vars: $role, $grouped (module => permissions), $granted (permId => true), $totalPermissions.
 */
$moduleLabel = static fn(string $m): string => pretty_label($m);
$grantedCount = count($granted);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/roles')) ?>">Roles &amp; permissions</a><span>/</span>
    <a href="<?= e(url('/admin/roles/' . (int) $role['id'] . '/edit')) ?>"><?= e((string) $role['name']) ?></a><span>/</span>
    <span>Permissions</span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Permission matrix</p>
        <h1><?= e((string) $role['name']) ?> permissions</h1>
        <p class="subtitle">Tick the permissions this role grants. Saving is immediate: users with this role see the new access on their very next request. <span class="badge neutral"><span data-perm-count><?= $grantedCount ?></span> / <?= (int) $totalPermissions ?> granted</span></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/roles')) ?>"><?= icon('back') ?> All roles</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/roles/' . (int) $role['id'] . '/edit')) ?>"><?= icon('edit') ?> Role details</a>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/roles/' . (int) $role['id'] . '/permissions')) ?>" data-permission-form>
    <?= csrf_field() ?>
    <div class="glass-card" style="margin-bottom:1rem">
        <div class="flex items-center justify-between wrap gap-1">
            <p class="muted small" style="margin:0">Use the module toggles to grant or clear an entire module at once.</p>
            <span class="flex gap-1 wrap">
                <button type="button" class="btn btn-ghost btn-sm" data-select-all-perms="1"><?= icon('check') ?> Select all</button>
                <button type="button" class="btn btn-ghost btn-sm" data-select-all-perms="0"><?= icon('refresh') ?> Clear all</button>
            </span>
        </div>
    </div>

    <div class="stack">
        <?php foreach ($grouped as $module => $perms): ?>
            <?php $allOn = true; foreach ($perms as $p) { if (!isset($granted[(int) $p['id']])) { $allOn = false; break; } } ?>
            <section class="glass-card">
                <div class="card-head">
                    <div><h3><?= e($moduleLabel((string) $module)) ?> <span class="badge neutral"><?= count($perms) ?></span></h3></div>
                    <label class="check-row"><input type="checkbox" data-module-toggle data-module="<?= e((string) $module) ?>"<?= $allOn ? ' checked' : '' ?>> Grant all in module</label>
                </div>
                <div class="table-wrap">
                    <table class="data perm-table">
                        <thead><tr><th style="width:52px">Grant</th><th>Permission</th><th>Key</th></tr></thead>
                        <tbody>
                            <?php foreach ($perms as $perm): ?>
                                <?php $pid = (int) $perm['id']; ?>
                                <tr>
                                    <td><input type="checkbox" name="permission_ids[]" value="<?= $pid ?>" data-module="<?= e((string) $module) ?>" aria-label="Grant <?= e((string) $perm['label']) ?>"<?= isset($granted[$pid]) ? ' checked' : '' ?>></td>
                                    <td><span class="cell-strong"><?= e((string) $perm['label']) ?></span><?php if (!empty($perm['description'])): ?><span class="cell-sub"><?= e((string) $perm['description']) ?></span><?php endif; ?></td>
                                    <td><span class="perm-key mono small"><?= e((string) $perm['permission_key']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="form-actions glass-card" style="margin-top:1rem;position:sticky;bottom:.6rem;z-index:5">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save permissions</button>
        <span class="muted small">Changes apply immediately to every user with this role.</span>
    </div>
</form>
