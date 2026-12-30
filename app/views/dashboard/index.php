<?php
use App\Core\Auth;
$user = auth_user();
$firstName = explode(' ', trim((string) ($user['name'] ?? 'there')))[0];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$toneLabels = ['emerald' => 'Emerald', 'gold' => 'Gold', 'teal' => 'Teal', 'bad' => 'Alert'];
?>
<div class="welcome-banner">
    <div>
        <h1><?= e($greeting) ?>, <?= e($firstName) ?>.</h1>
        <p>Here is how <?= e($farmName ?: 'your farms') ?> is performing today — <?= e(date('l, F j, Y')) ?>. Every number below is calculated live from your farm records.</p>
    </div>
    <div class="welcome-meta">
        <span class="chip"><?= icon('home') ?> <?= e($farmName ?: 'All farms') ?></span>
        <span class="chip"><?= icon('shield') ?> <?= e($user['role_name'] ?? '') ?></span>
        <?php if (can('plantings.create')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/crops/plantings/create')) ?>"><?= icon('plus') ?> New planting</a><?php endif; ?>
    </div>
</div>

<div class="page-head" style="margin-bottom:.8rem">
    <div>
        <p class="eyebrow">Command centre</p>
        <h1>Farm performance</h1>
        <p class="subtitle">Ten live KPIs across production, finance, livestock, inventory and field work. Chart data is refreshed from <code>/api/v1/dashboard/charts</code>.</p>
    </div>
    <div class="page-head-actions">
        <?php if (can('reports.view')): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/reports')) ?>"><?= icon('chart') ?> Reports</a><?php endif; ?>
        <?php if (can('tasks.view')): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>"><?= icon('check') ?> My tasks</a><?php endif; ?>
    </div>
</div>

<section class="kpi-grid" aria-label="Key performance indicators">
    <?php foreach ($kpis as $kpi): ?>
        <article class="kpi-card" data-tone="<?= e((string) ($kpi['tone'] ?? 'emerald')) ?>" data-kpi="<?= e((string) $kpi['key']) ?>">
            <div class="kpi-top">
                <span class="kpi-icon"><?= icon((string) ($kpi['icon'] ?? 'chart')) ?></span>
                <span class="badge <?= ($kpi['tone'] ?? '') === 'bad' ? 'bad' : (($kpi['tone'] ?? '') === 'gold' ? 'warn' : 'ok') ?>"><?= e($toneLabels[$kpi['tone'] ?? 'emerald'] ?? 'Live') ?></span>
            </div>
            <p class="kpi-label"><?= e((string) $kpi['label']) ?></p>
            <p class="kpi-value"><?= e((string) $kpi['value']) ?></p>
            <p class="kpi-sub"><?= e((string) $kpi['sub']) ?></p>
            <div class="kpi-bar" aria-hidden="true"><span style="width:<?= e(number_format((float) ($kpi['progress'] ?? 0), 1, '.', '')) ?>%"></span></div>
        </article>
    <?php endforeach; ?>
</section>

<section aria-labelledby="charts-title">
    <div class="section-title-row">
        <div>
            <h2 id="charts-title">Performance charts</h2>
            <p class="muted small mb-0">Yield, plantings, revenue vs expense, cost structure, livestock production, budget vs actual and inventory levels.</p>
        </div>
        <span class="badge neutral"><?= icon('chart') ?> 7 charts · live SQL</span>
    </div>
    <div class="chart-grid">
        <article class="glass-card chart-card">
            <div class="card-head"><div><h3>Yield trend</h3><p class="sub">Harvested kg per month, trailing 12 months</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-yield" height="270" aria-label="Yield trend chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card">
            <div class="card-head"><div><h3>Plantings by status</h3><p class="sub">Current lifecycle mix across accessible farms</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-plantings" height="270" aria-label="Plantings by status chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card chart-card--wide">
            <div class="card-head"><div><h3>Revenue vs expense</h3><p class="sub">Monthly income and operating expenses, trailing 12 months</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-revenue" height="300" aria-label="Revenue versus expense chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card">
            <div class="card-head"><div><h3>Cost breakdown per crop</h3><p class="sub">Seed · fertilizer · chemical · labour · other</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-costs" height="270" aria-label="Cost breakdown per crop chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card">
            <div class="card-head"><div><h3>Livestock production trend</h3><p class="sub">Milk, eggs and weight records by month</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-livestock" height="270" aria-label="Livestock production trend chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card chart-card--wide">
            <div class="card-head"><div><h3>Budget vs actual</h3><p class="sub">Crops and livestock enterprise spend against monthly budget</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-budget" height="300" aria-label="Budget versus actual chart" role="img"></canvas>
        </article>
        <article class="glass-card chart-card chart-card--wide">
            <div class="card-head"><div><h3>Inventory levels</h3><p class="sub">On-hand quantities (red = at or below reorder threshold) with reorder-level overlay</p></div></div>
            <div class="chart-loading"><span class="spinner"></span> Loading chart…</div>
            <canvas id="chart-inventory" height="300" aria-label="Inventory levels chart" role="img"></canvas>
        </article>
    </div>
</section>

<section class="mt-3" aria-labelledby="calcs-title">
    <div class="section-title-row">
        <div>
            <h2 id="calcs-title">Agri-financial calculations</h2>
            <p class="muted small mb-0">Transparent formulas computed from the same live data — also available from the reports page.</p>
        </div>
    </div>
    <div class="calc-grid">
        <?php foreach ($calculations as $key => $calc): ?>
            <article class="calc-card" data-calc="<?= e((string) $key) ?>">
                <p class="calc-label"><?= e((string) $calc['label']) ?></p>
                <p class="calc-value"><?= e((string) $calc['value']) ?></p>
                <p class="calc-formula"><?= e((string) $calc['formula']) ?></p>
                <p class="calc-note"><?= e((string) $calc['note']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
