<?php
/**
 * Global search across permitted Ops tables and people.
 * Vars: $q, $groups, $people.
 */
$totalHits = 0;
foreach ($groups as $g) {
    $totalHits += (int) $g['total'];
}
$totalHits += count($people);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Search</p>
        <h1>Search results</h1>
        <p class="subtitle"><?= $q === '' ? 'Type a term in the top search bar to search every table you can access.' : 'Results for “' . e($q) . '” across the tables and people you have permission to view.' ?></p>
    </div>
    <div class="page-head-actions">
        <?php if ($q !== ''): ?><span class="badge neutral"><?= icon('search') ?> <?= fmt_num($totalHits) ?> match(es)</span><?php endif; ?>
    </div>
</div>

<?php if ($q === ''): ?>
    <div class="glass-card"><div class="empty-state"><?= icon('search') ?><strong>Start typing to search</strong><p>The global search looks in crops, plots, plantings, harvests, inventory, equipment, tasks, people and more — limited to what your role can view.</p></div></div>
<?php elseif ($totalHits === 0): ?>
    <div class="glass-card"><div class="empty-state"><?= icon('search') ?><strong>No matches for “<?= e($q) ?>”</strong><p>Check the spelling, try a shorter term, or search for a code, tag number, lot number or person's name.</p></div></div>
<?php else: ?>
    <?php if ($people): ?>
        <section class="glass-card" style="margin-bottom:1rem">
            <div class="card-head"><div><h3>People</h3><p class="sub"><?= count($people) ?> user account(s) matched</p></div></div>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($people as $person): ?>
                            <tr>
                                <td><span class="cell-strong"><?= e((string) $person['name']) ?></span></td>
                                <td><?= e((string) $person['email']) ?></td>
                                <td><span class="badge neutral"><?= e((string) $person['role_name']) ?></span></td>
                                <td class="actions">
                                    <?php if (can('users.update')): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users/' . (int) $person['id'] . '/edit')) ?>"><?= icon('edit') ?> Edit</a><?php endif; ?>
                                    <?php if (can('users.assign_permissions')): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users/' . (int) $person['id'] . '/permissions')) ?>"><?= icon('shield') ?> Permissions</a><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php foreach ($groups as $g): ?>
        <?php $primary = $g['table']; ?>
        <section class="glass-card" style="margin-bottom:1rem">
            <div class="card-head">
                <div>
                    <h3><?= icon((string) ($g['icon'] ?? 'database')) ?> <?= e((string) $g['label']) ?> <span class="badge neutral"><?= (int) $g['total'] ?></span></h3>
                    <p class="sub"><?= e((string) $g['group']) ?> module</p>
                </div>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/' . $primary) . '?' . http_build_query(['q' => $q])) ?>"><?= icon('arrow') ?> Open in <?= e((string) $g['label']) ?></a>
            </div>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <?php foreach ((array) $g['columns'] as $col): ?>
                                <?php $meta = $g['def']['fields'][$col] ?? ['label' => pretty_label($col)]; ?>
                                <th><?= e((string) $meta['label']) ?></th>
                            <?php endforeach; ?>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($g['rows'] as $row): ?>
                            <?php $id = (int) $row['id']; ?>
                            <tr>
                                <?php foreach ((array) $g['columns'] as $col): ?>
                                    <?php $meta = $g['def']['fields'][$col] ?? []; $display = $row['_display'][$col] ?? $row[$col] ?? ''; $type = $meta['type'] ?? 'text'; ?>
                                    <td>
                                        <?php if ($col === 'status' || $type === 'checkbox'): ?>
                                            <span class="badge <?= $type === 'checkbox' ? ((int) $row[$col] === 1 ? 'ok' : 'neutral') : status_class((string) $row[$col]) ?>"><?= e((string) $display) ?></span>
                                        <?php else: ?>
                                            <?= e((string) ($display === '' || $display === null ? '—' : $display)) ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="actions">
                                    <span class="cell-actions">
                                        <?php if (can(\App\Services\OpsService::permissionFor($primary, 'update'))): ?>
                                            <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/ops/' . $primary . '/' . $id . '/edit')) ?>" title="Edit" aria-label="Edit record"><?= icon('edit') ?></a>
                                        <?php endif; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
