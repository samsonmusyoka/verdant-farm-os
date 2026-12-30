<?php
/**
 * Per-user permission overrides (allow / deny layered over the role).
 * Vars: $user (with role_name), $grouped (module => permissions), $rolePermIds (map), $overrides (permId => 'allow'|'deny').
 */
$moduleLabel = static fn(string $m): string => pretty_label($m);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/users')) ?>">Users</a><span>/</span>
    <a href="<?= e(url('/admin/users/' . (int) $user['id'] . '/edit')) ?>"><?= e((string) $user['name']) ?></a><span>/</span>
    <span>Permissions</span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · User permissions</p>
        <h1>Permission overrides · <?= e((string) $user['name']) ?></h1>
        <p class="subtitle">Role <strong><?= e((string) $user['role_name']) ?></strong> grants the base permissions. Overrides below either add an <em>allow</em> the role lacks or force a <em>deny</em> even when the role grants it. Deny always wins.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users/' . (int) $user['id'] . '/edit')) ?>"><?= icon('back') ?> Back to user</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/roles/' . (int) $user['role_id'] . '/permissions')) ?>"><?= icon('shield') ?> Edit role permissions</a>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/users/' . (int) $user['id'] . '/permissions')) ?>" data-overrides-form>
    <?= csrf_field() ?>
    <div class="glass-card" style="margin-bottom:1rem">
        <div class="flex items-center justify-between wrap gap-1">
            <p class="muted small" style="margin:0">Changes take effect on this user's very next request. Overrides are audited.</p>
            <span class="badge neutral"><?= icon('shield') ?> Role: <?= e((string) $user['role_name']) ?></span>
        </div>
    </div>

    <div class="stack">
        <?php foreach ($grouped as $module => $perms): ?>
            <section class="glass-card">
                <div class="card-head"><div><h3><?= e($moduleLabel((string) $module)) ?></h3><p class="sub"><?= count($perms) ?> permission(s)</p></div></div>
                <div class="table-wrap">
                    <table class="data perm-table">
                        <thead><tr><th>Permission</th><th>Key</th><th style="width:170px">Role grants</th><th style="width:190px">Override</th></tr></thead>
                        <tbody>
                            <?php foreach ($perms as $perm): ?>
                                <?php
                                $pid = (int) $perm['id'];
                                $roleHas = isset($rolePermIds[$pid]);
                                $effect = (string) ($overrides[$pid] ?? '');
                                ?>
                                <tr>
                                    <td><span class="cell-strong"><?= e((string) $perm['label']) ?></span><?php if (!empty($perm['description'])): ?><span class="cell-sub"><?= e((string) $perm['description']) ?></span><?php endif; ?></td>
                                    <td><span class="perm-key mono small"><?= e((string) $perm['permission_key']) ?></span></td>
                                    <td><?php if ($roleHas): ?><span class="badge ok">Granted</span><?php else: ?><span class="badge neutral">Not granted</span><?php endif; ?></td>
                                    <td>
                                        <label class="sr-only" for="ov_<?= $pid ?>">Override for <?= e((string) $perm['label']) ?></label>
                                        <select class="form-control" id="ov_<?= $pid ?>" data-override-perm="<?= $pid ?>" style="min-height:34px;padding:.3rem .6rem">
                                            <option value="">Use role default</option>
                                            <option value="allow"<?= $effect === 'allow' ? ' selected' : '' ?>>Force allow</option>
                                            <option value="deny"<?= $effect === 'deny' ? ' selected' : '' ?>>Force deny</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="form-actions glass-card" style="margin-top:1rem;position:sticky;bottom:.6rem;z-index:5">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save overrides</button>
        <span class="muted small">Only rows with an explicit override are stored.</span>
    </div>
</form>
