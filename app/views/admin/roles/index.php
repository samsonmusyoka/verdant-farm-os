<?php
/**
 * Roles list.
 * Vars: $roles, $canManage.
 */
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Access control</p>
        <h1>Roles &amp; permissions</h1>
        <p class="subtitle">Roles bundle permissions. Edit a role's matrix and every signed-in user with that role gets the change on their next request — no logout required.</p>
    </div>
    <div class="page-head-actions">
        <?php if ($canManage): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/admin/roles/create')) ?>"><?= icon('plus') ?> New role</a><?php endif; ?>
    </div>
</div>

<div class="glass-card">
    <?php if (!$roles): ?>
        <div class="empty-state"><?= icon('shield') ?><strong>No roles found</strong><p>Create a role to start assigning permissions.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Role</th><th>Slug</th><th>Users</th><th>Permissions</th><th>Type</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($roles as $role): ?>
                        <?php
                        $id = (int) $role['id'];
                        $permCount = (int) $role['permission_count'];
                        $totalPerms = max(1, (int) $role['total_permissions']);
                        $pct = (int) round(($permCount / $totalPerms) * 100);
                        $isSystem = (int) $role['is_system'] === 1 || $role['slug'] === 'admin';
                        ?>
                        <tr>
                            <td><span class="cell-strong"><?= e((string) $role['name']) ?></span><?php if (!empty($role['description'])): ?><span class="cell-sub"><?= e((string) $role['description']) ?></span><?php endif; ?></td>
                            <td><span class="mono small"><?= e((string) $role['slug']) ?></span></td>
                            <td><?= (int) $role['user_count'] ?></td>
                            <td>
                                <div class="flex items-center gap-1">
                                    <span class="badge neutral"><?= $permCount ?> / <?= (int) $role['total_permissions'] ?></span>
                                    <div class="kpi-bar" style="width:90px;margin:0"><span style="width:<?= $pct ?>%"></span></div>
                                </div>
                            </td>
                            <td><?php if ($isSystem): ?><span class="badge warn">System</span><?php else: ?><span class="badge neutral">Custom</span><?php endif; ?></td>
                            <td class="actions">
                                <span class="cell-actions">
                                    <a class="btn btn-gold btn-sm" href="<?= e(url('/admin/roles/' . $id . '/permissions')) ?>"><?= icon('shield') ?> Permissions</a>
                                    <?php if ($canManage): ?>
                                        <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/roles/' . $id . '/edit')) ?>" title="Edit role" aria-label="Edit <?= e((string) $role['name']) ?>"><?= icon('edit') ?></a>
                                        <?php if (!$isSystem && (int) $role['user_count'] === 0): ?>
                                            <form method="post" action="<?= e(url('/admin/roles/' . $id . '/delete')) ?>" data-confirm="Delete the role “<?= e((string) $role['name']) ?>”? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete role" aria-label="Delete <?= e((string) $role['name']) ?>"><?= icon('trash') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
