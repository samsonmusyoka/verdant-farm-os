<?php
$base = '/crops/plantings';
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
$upcoming = $upcoming ?? [];
$counts = $counts ?? [];
$canCreate = $canCreate ?? false;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Crops · Plantings</p>
        <h1>Plantings</h1>
        <p class="subtitle">Plan and track every planting from land preparation to harvest. Creating a planting automatically generates its protocol field activities.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/plantings/export') . '?' . http_build_query($_GET)) ?>"><?= icon('download') ?> Export CSV</a>
        <?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url($base . '/create')) ?>"><?= icon('plus') ?> New planting</a><?php endif; ?>
    </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <?php foreach (['growing' => ['Growing', 'sprout', 'emerald'], 'planned' => ['Planned', 'calendar', 'gold'], 'harvested' => ['Harvested', 'basket', 'teal'], 'failed' => ['Failed', 'alert', 'bad']] as $key => [$label, $ic, $tone]): ?>
        <article class="kpi-card" data-tone="<?= e($tone) ?>">
            <div class="kpi-top"><span class="kpi-icon"><?= icon($ic) ?></span></div>
            <p class="kpi-label"><?= e($label) ?> plantings</p>
            <p class="kpi-value"><?= (int) ($counts[$key] ?? 0) ?></p>
            <p class="kpi-sub">Across your accessible farms</p>
        </article>
    <?php endforeach; ?>
</div>

<div class="section-grid grid-2-1">
    <div class="glass-card">
        <div class="table-toolbar">
            <form class="filters" method="get" action="<?= e(url($base)) ?>">
                <div class="search-box"><?= icon('search') ?><input class="form-control" type="search" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Search code or notes…" aria-label="Search plantings"></div>
                <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Search</button>
                <?php if (!empty($_GET['q'])): ?><a class="btn btn-ghost btn-sm" href="<?= e(url($base)) ?>">Reset</a><?php endif; ?>
            </form>
            <span class="badge neutral"><?= fmt_num((int) $result['total']) ?> total</span>
        </div>
        <?php if (!$result['rows']): ?>
            <div class="empty-state"><?= icon('sprout') ?><strong>No plantings found</strong><p>Create a planting to generate its protocol activities and start tracking yield.</p><?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url($base . '/create')) ?>"><?= icon('plus') ?> New planting</a><?php endif; ?></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Code</th><th>Crop / Plot</th><th>Planted</th><th class="num">Area (ha)</th><th class="num">Expected (kg)</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($result['rows'] as $row): ?>
                            <?php $id = (int) $row['id']; ?>
                            <tr>
                                <td><a class="cell-strong" href="<?= e(url($base . '/' . $id)) ?>"><?= e((string) $row['code']) ?></a></td>
                                <td><?= e((string) ($row['_display']['crop_id'] ?? '—')) ?><span class="cell-sub"><?= e((string) ($row['_display']['plot_id'] ?? '—')) ?> · <?= e((string) ($row['_display']['farm_id'] ?? '')) ?></span></td>
                                <td><?= e(fmt_date($row['planting_date'] ?? null)) ?><span class="cell-sub">Expected <?= e(fmt_date($row['expected_harvest_date'] ?? null)) ?></span></td>
                                <td class="num"><?= e(fmt_num((float) $row['area_ha'], 2)) ?></td>
                                <td class="num"><?= e(fmt_num((float) ($row['expected_yield_kg'] ?? 0))) ?></td>
                                <td><span class="badge <?= status_class((string) $row['status']) ?>"><?= e(pretty_label((string) $row['status'])) ?></span></td>
                                <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(url($base . '/' . $id)) ?>"><?= icon('eye') ?> Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= render_partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'total' => $result['total'], 'baseUrl' => $base, 'query' => ['q' => (string) ($_GET['q'] ?? '')]]) ?>
        <?php endif; ?>
    </div>
    <aside class="glass-card">
        <div class="card-head"><div><h3>Upcoming field activities</h3><p class="sub">Next scheduled protocol steps</p></div></div>
        <?php if (!$upcoming): ?>
            <p class="muted small">No scheduled field activities right now.</p>
        <?php else: ?>
            <ul class="timeline">
                <?php foreach ($upcoming as $act): ?>
                    <li class="timeline-item">
                        <span class="timeline-dot"></span>
                        <div class="timeline-content">
                            <strong><?= e((string) $act['title']) ?></strong>
                            <small><?= e((string) $act['type_name']) ?> · <?= e((string) $act['planting_code']) ?></small>
                        </div>
                        <div class="timeline-side"><span class="badge <?= ($act['scheduled_date'] ?? '') < date('Y-m-d') ? 'bad' : 'warn' ?>"><?= e(fmt_date($act['scheduled_date'] ?? null, 'M j')) ?></span></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>
