<?php
/**
 * Reports: pick a report type, filter, view, export CSV/PDF.
 * Vars: $types, $type, $filters, $report, $farms, $plots, $crops, $canExport.
 */
$query = ['type' => $type, 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']];
foreach (['farm_id', 'plot_id', 'crop_id'] as $key) {
    if (!empty($filters[$key])) {
        $query[$key] = (int) $filters[$key];
    }
}
$exportQuery = http_build_query($query);
$chart = $report['chart'] ?? null;
$columns = $report['columns'] ?? [];
$rows = $report['rows'] ?? [];
$cards = $report['cards'] ?? [];
$totals = $report['totals'] ?? [];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Insights · Reports</p>
        <h1>Reports</h1>
        <p class="subtitle">Six operational and financial reports built from live records. Filter by farm, plot, crop and date range, then export to CSV or a branded PDF.</p>
    </div>
    <div class="page-head-actions">
        <?php if ($canExport): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/reports/export/csv') . '?' . $exportQuery) ?>"><?= icon('download') ?> Export CSV</a>
            <a class="btn btn-gold btn-sm" href="<?= e(url('/reports/export/pdf') . '?' . $exportQuery) ?>"><?= icon('download') ?> Export PDF</a>
        <?php else: ?>
            <span class="badge neutral"><?= icon('lock') ?> Export requires reports.export</span>
        <?php endif; ?>
    </div>
</div>

<div class="glass-card" style="margin-bottom:1rem">
    <div class="table-toolbar" style="padding-bottom:.8rem">
        <div class="filters" role="tablist" aria-label="Report types">
            <?php foreach ($types as $key => $label): ?>
                <a class="btn btn-sm <?= $key === $type ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(url('/reports') . '?' . http_build_query(array_merge($query, ['type' => $key]))) ?>" role="tab" aria-selected="<?= $key === $type ? 'true' : 'false' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <form method="get" action="<?= e(url('/reports')) ?>" class="filters" style="padding:0 1rem 1rem">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="field" style="margin:0"><label class="form-label" for="date_from">From</label><input class="form-control" type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>"></div>
        <div class="field" style="margin:0"><label class="form-label" for="date_to">To</label><input class="form-control" type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>"></div>
        <div class="field" style="margin:0"><label class="form-label" for="farm_id">Farm</label>
            <select class="form-control" id="farm_id" name="farm_id"><option value="">All accessible farms</option>
                <?php foreach ($farms as $farm): ?><option value="<?= (int) $farm['id'] ?>"<?= (int) $filters['farm_id'] === (int) $farm['id'] ? ' selected' : '' ?>><?= e((string) $farm['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin:0"><label class="form-label" for="plot_id">Plot</label>
            <select class="form-control" id="plot_id" name="plot_id"><option value="">All plots</option>
                <?php foreach ($plots as $plot): ?><option value="<?= (int) $plot['id'] ?>"<?= (int) $filters['plot_id'] === (int) $plot['id'] ? ' selected' : '' ?>><?= e((string) $plot['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin:0"><label class="form-label" for="crop_id">Crop</label>
            <select class="form-control" id="crop_id" name="crop_id"><option value="">All crops</option>
                <?php foreach ($crops as $crop): ?><option value="<?= (int) $crop['id'] ?>"<?= (int) $filters['crop_id'] === (int) $crop['id'] ? ' selected' : '' ?>><?= e((string) $crop['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary btn-sm" type="submit" style="align-self:flex-end"><?= icon('search') ?> Run report</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/reports') . '?type=' . rawurlencode($type)) ?>" style="align-self:flex-end"><?= icon('refresh') ?> Reset</a>
    </form>
</div>

<div class="section-title-row">
    <div>
        <h2><?= e((string) $report['title']) ?></h2>
        <p class="muted small mb-0"><?= e((string) $report['subtitle']) ?></p>
    </div>
    <span class="badge neutral"><?= icon('history') ?> Generated <?= e(date('M j, Y H:i')) ?></span>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(<?= max(1, min(4, count($cards))) ?>,minmax(0,1fr));margin-bottom:1rem">
    <?php foreach ($cards as $i => $card): ?>
        <article class="kpi-card" data-tone="<?= ['emerald', 'gold', 'teal', 'emerald'][$i % 4] ?>">
            <p class="kpi-label"><?= e((string) $card['label']) ?></p>
            <p class="kpi-value" style="font-size:1.45rem"><?= e((string) $card['value']) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($chart && !empty($chart['labels'])): ?>
    <div class="glass-card chart-card" style="margin-bottom:1rem">
        <div class="card-head"><div><h3><?= e((string) ($chart['label'] ?? 'Chart')) ?></h3><p class="sub">Visual summary of this report</p></div></div>
        <canvas id="report-chart" height="260" role="img" aria-label="<?= e((string) ($chart['label'] ?? 'Report chart')) ?>"></canvas>
    </div>
<?php endif; ?>

<div class="glass-card">
    <?php if (!$rows): ?>
        <div class="empty-state"><?= icon('chart') ?><strong>No records match these filters</strong><p>Try widening the date range, clearing the farm/plot/crop filters, or recording the underlying data first.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <?php foreach ($columns as $label): ?><th><?= e((string) $label) ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach (array_keys($columns) as $key): ?>
                                <?php
                                $value = $row[$key] ?? null;
                                $isNumeric = is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
                                ?>
                                <td<?= $isNumeric ? ' class="num"' : '' ?>><?= $value === null || $value === '' ? '—' : e(is_float($value) ? fmt_num($value, 2) : (string) $value) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($totals): ?>
                    <tfoot>
                        <tr>
                            <td colspan="<?= count($columns) ?>">
                                <span class="muted small">Totals / summary:</span>
                                <?php foreach ($totals as $key => $value): ?>
                                    <span class="badge neutral" style="margin-left:.35rem"><?= e(pretty_label((string) $key)) ?>: <strong><?= e(is_float($value) ? fmt_num($value, 2) : (string) $value) ?></strong></span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($chart && !empty($chart['labels'])): ?>
<script>
window.addEventListener('load', function () {
    if (!window.Chart) return;
    var canvas = document.getElementById('report-chart');
    if (!canvas) return;
    var root = document.documentElement;
    var light = root.dataset.theme === 'light';
    Chart.defaults.color = light ? '#476057' : '#b9cec5';
    Chart.defaults.borderColor = light ? 'rgba(6,60,46,.08)' : 'rgba(255,255,255,.07)';
    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_values($chart['labels']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: <?= json_encode((string) ($chart['label'] ?? 'Value'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                data: <?= json_encode(array_map(static fn($v): float => (float) $v, array_values($chart['values']))) ?>,
                backgroundColor: 'rgba(52,211,153,.65)',
                borderColor: '#34d399',
                borderWidth: 1,
                borderRadius: 6,
                maxBarThickness: 44
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>
<?php endif; ?>
