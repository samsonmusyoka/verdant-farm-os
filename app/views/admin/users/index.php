<?php
/**
 * Users list with filters, role badges and admin actions.
 * Vars: $users, $roles, $filters, $total, $page, $pages, $canCreate, $canUpdate, $canDelete, $canOverrides, $canImpersonate.
 */
$query = array_filter($filters, static fn($v) => $v !== '' && $v !== 0);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Users</p>
        <h1>Users</h1>
        <p class="subtitle">Create accounts, assign roles and farms, fine-tune per-user permission overrides and — when needed — impersonate a user to see exactly what they see.</p>
    </div>
    <div class="page-head-actions">
        <?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/admin/users/create')) ?>"><?= icon('plus') ?> New user</a><?php endif; ?>
    </div>
</div>

<div class="glass-card">
    <form class="table-toolbar" method="get" action="<?= e(url('/admin/users')) ?>">
        <div class="filters">
            <div class="search-box"><?= icon('search') ?><input class="form-control" type="search" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="Search name, email or job title…" aria-label="Search users"></div>
            <select name="role_id" data-auto-submit aria-label="Filter by role" style="width:auto">
                <option value="0">All roles</option>
                <?php foreach ($roles as $role): ?><option value="<?= (int) $role['id'] ?>"<?= (int) $filters['role_id'] === (int) $role['id'] ? ' selected' : '' ?>><?= e((string) $role['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="status" data-auto-submit aria-label="Filter by status" style="width:auto">
                <option value="">All statuses</option>
                <option value="active"<?= $filters['status'] === 'active' ? ' selected' : '' ?>>Active</option>
                <option value="inactive"<?= $filters['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
            </select>
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Filter</button>
            <?php if ($query): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users')) ?>"><?= icon('refresh') ?> Reset</a><?php endif; ?>
        </div>
        <span class="badge neutral"><?= fmt_num($total) ?> user(s)</span>
    </form>

    <?php if (!$users): ?>
        <div class="empty-state"><?= icon('users') ?><strong>No users match these filters</strong><p>Try a different search, role or status filter.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>User</th><th>Role</th><th>Farms</th><th>Status</th><th>Last login</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $id = (int) $u['id']; $isSelf = $id === (int) (\App\Core\Auth::id() ?? 0); ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-1">
                                    <span class="avatar avatar--sm"><?= e(initials((string) $u['name'])) ?></span>
                                    <span><span class="cell-strong"><?= e((string) $u['name']) ?><?= $isSelf ? ' <span class="badge ok">You</span>' : '' ?></span><span class="cell-sub"><?= e((string) $u['email']) ?><?= !empty($u['job_title']) ? ' · ' . e((string) $u['job_title']) : '' ?></span></span>
                                </div>
                            </td>
                            <td><span class="badge neutral"><?= e((string) $u['role_name']) ?></span><?php if ((int) $u['is_super_admin'] === 1): ?><span class="badge warn">Super Admin</span><?php endif; ?></td>
                            <td><?= e((string) ($u['farm_name'] ?? '—')) ?><?php if (!empty($u['extra_farms'])): ?><span class="cell-sub">+ <?= e((string) $u['extra_farms']) ?></span><?php endif; ?></td>
                            <td><span class="badge <?= (int) $u['is_active'] === 1 ? 'ok' : 'bad' ?>"><?= (int) $u['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                            <td><?= e(fmt_date($u['last_login_at'] ?? null, 'M j, Y H:i')) ?></td>
                            <td class="actions">
                                <span class="cell-actions">
                                    <?php if ($canUpdate): ?><a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/users/' . $id . '/edit')) ?>" title="Edit user" aria-label="Edit <?= e((string) $u['name']) ?>"><?= icon('edit') ?></a><?php endif; ?>
                                    <?php if ($canOverrides): ?><a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/users/' . $id . '/permissions')) ?>" title="Permission overrides" aria-label="Permission overrides for <?= e((string) $u['name']) ?>"><?= icon('shield') ?></a><?php endif; ?>
                                    <?php if ($canImpersonate && !$isSelf && (int) $u['is_active'] === 1): ?>
                                        <form method="post" action="<?= e(url('/admin/users/' . $id . '/impersonate')) ?>" data-confirm="Impersonate <?= e((string) $u['name']) ?>? You will see the app with their permissions until you stop impersonating.">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-ghost btn-icon btn-sm" type="submit" title="Impersonate" aria-label="Impersonate <?= e((string) $u['name']) ?>"><?= icon('eye') ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canDelete && !$isSelf): ?>
                                        <form method="post" action="<?= e(url('/admin/users/' . $id . '/delete')) ?>" data-confirm="Delete <?= e((string) $u['name']) ?>? Accounts linked to historical records should be deactivated instead.">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete user" aria-label="Delete <?= e((string) $u['name']) ?>"><?= icon('trash') ?></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'total' => $total, 'baseUrl' => '/admin/users', 'query' => $query]) ?>
    <?php endif; ?>
</div>
