<?php
/**
 * Data manager hub: all Ops tables the user may view, grouped by module.
 * Vars: $groups (group => [table => def]).
 */
$aliasMap = [];
foreach ((array) require BASE_PATH . '/config/routes.php' as $route) {
    $target = $route['defaults']['table'] ?? null;
    if ($target && ($route['method'] ?? 'GET') === 'GET' && !str_contains((string) $route['path'], '{') && ($route['handler'] ?? '') === 'OpsController@index') {
        $aliasMap[$target] ??= $route['path'];
    }
}
$total = 0;
foreach ($groups as $tables) {
    $total += count($tables);
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Ops engine</p>
        <h1>Data manager</h1>
        <p class="subtitle">Edit every operational table from the frontend. Each table gets search, sort, pagination, inline editing via <code>/api/v1/ops</code>, bulk actions, CSV export and server-side validation — no SQL required.</p>
    </div>
    <div class="page-head-actions">
        <span class="badge neutral"><?= icon('database') ?> <?= $total ?> table(s) available to you</span>
    </div>
</div>

<?php if (!$groups): ?>
    <div class="glass-card"><div class="empty-state"><?= icon('lock') ?><strong>No tables available</strong><p>Your role does not currently grant view access to any Ops-managed tables. Ask an administrator to review your permissions.</p></div></div>
<?php else: ?>
    <?php foreach ($groups as $group => $tables): ?>
        <section style="margin-bottom:1.5rem">
            <div class="section-title-row">
                <div><h2><?= e((string) $group) ?></h2><p class="muted small mb-0"><?= count($tables) ?> table(s)</p></div>
            </div>
            <div class="section-grid grid-3">
                <?php foreach ($tables as $table => $def): ?>
                    <?php
                    $primary = $aliasMap[$table] ?? ('/admin/ops/' . $table);
                    $createPerm = \App\Services\OpsService::permissionFor($table, 'create');
                    ?>
                    <article class="glass-card" style="padding:1rem 1.1rem">
                        <div class="flex items-center justify-between gap-1">
                            <span class="kpi-icon" style="width:36px;height:36px;border-radius:10px"><?= icon((string) ($def['icon'] ?? 'database')) ?></span>
                            <span class="badge neutral"><?= e((string) $def['singular']) ?></span>
                        </div>
                        <h3 style="margin:.65rem 0 .25rem;font-size:1.02rem"><?= e((string) $def['label']) ?></h3>
                        <p class="muted small" style="margin:0 0 .7rem;min-height:2.4em"><?= e((string) ($def['description'] ?? 'Manage ' . strtolower((string) $def['label']) . ' records.')) ?></p>
                        <div class="flex gap-1 wrap">
                            <a class="btn btn-ghost btn-sm" href="<?= e(url($primary)) ?>"><?= icon('eye') ?> Open</a>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/' . $table . '/export')) ?>"><?= icon('download') ?> CSV</a>
                            <?php if (can($createPerm)): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/admin/ops/' . $table . '/create')) ?>"><?= icon('plus') ?> New</a><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
