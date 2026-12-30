<?php
/**
 * Planting detail: lifecycle, protocol activities, inputs, harvests.
 * Vars: $planting, $activities, $harvests, $inputs, $grades, $harvested, $inputCost, $canUpdate, $canHarvest.
 */
$completed = count(array_filter($activities, static fn(array $a): bool => $a['status'] === 'completed'));
$totalActivities = count($activities);
$progress = $totalActivities > 0 ? ($completed / $totalActivities) * 100 : 0;
$costPerKg = $harvested > 0 ? $inputCost / $harvested : null;
$yieldPerHa = (float) $planting['area_ha'] > 0 ? $harvested / (float) $planting['area_ha'] : 0;
?>
<div class="breadcrumbs"><a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span><a href="<?= e(url('/crops/plantings')) ?>">Plantings</a><span>/</span><span><?= e((string) $planting['code']) ?></span></div>
<div class="page-head">
    <div>
        <p class="eyebrow">Planting · <?= e((string) $planting['farm_name']) ?></p>
        <h1><?= e((string) $planting['code']) ?> <span class="badge <?= status_class((string) $planting['status']) ?>" style="vertical-align:middle;font-size:.72rem"><?= e(pretty_label((string) $planting['status'])) ?></span></h1>
        <p class="subtitle"><?= e((string) $planting['crop_name']) ?><?= $planting['variety'] ? ' · ' . e((string) $planting['variety']) : '' ?> on <?= e((string) $planting['plot_name']) ?> · <?= e((string) $planting['season_name']) ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/crops/plantings')) ?>"><?= icon('back') ?> All plantings</a>
        <?php if (can('plantings.update')): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/plantings/' . (int) $planting['id'] . '/edit')) ?>"><?= icon('edit') ?> Edit details</a><?php endif; ?>
    </div>
</div>

<div class="planting-hero" style="margin-bottom:1rem">
    <section class="glass-card">
        <div class="card-head">
            <div><h3>Lifecycle progress</h3><p class="sub"><?= $completed ?> of <?= $totalActivities ?> protocol activities complete</p></div>
            <span class="badge <?= $progress >= 100 ? 'ok' : 'warn' ?>"><?= e(number_format($progress, 0)) ?>%</span>
        </div>
        <div class="kpi-bar" style="height:7px;margin-bottom:1rem"><span style="width:<?= e(number_format($progress, 1, '.', '')) ?>%"></span></div>
        <ul class="fact-list">
            <li><span>Farm / Plot</span><strong><?= e((string) $planting['farm_name']) ?> · <?= e((string) $planting['plot_name']) ?></strong></li>
            <li><span>Crop</span><strong><?= e((string) $planting['crop_name']) ?></strong></li>
            <li><span>Season</span><strong><?= e((string) $planting['season_name']) ?></strong></li>
            <li><span>Planted</span><strong><?= e(fmt_date($planting['planting_date'] ?? null)) ?></strong></li>
            <li><span>Expected harvest</span><strong><?= e(fmt_date($planting['expected_harvest_date'] ?? null)) ?></strong></li>
            <li><span>Actual harvest</span><strong><?= e(fmt_date($planting['actual_harvest_date'] ?? null)) ?></strong></li>
            <li><span>Area</span><strong><?= e(fmt_num((float) $planting['area_ha'], 2)) ?> ha</strong></li>
            <li><span>Expected yield</span><strong><?= e(fmt_num((float) ($planting['expected_yield_kg'] ?? 0))) ?> kg</strong></li>
        </ul>
    </section>
    <section class="glass-card">
        <div class="card-head"><div><h3>Yield &amp; economics</h3><p class="sub">Calculated from recorded harvests and inputs</p></div></div>
        <div class="calc-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
            <div class="calc-card"><p class="calc-label">Harvested</p><p class="calc-value"><?= e(fmt_num($harvested)) ?> kg</p><p class="calc-note">Yield/ha <?= e(fmt_num($yieldPerHa, 1)) ?> kg</p></div>
            <div class="calc-card"><p class="calc-label">Input cost</p><p class="calc-value"><?= e(fmt_money($inputCost)) ?></p><p class="calc-note"><?= count($inputs) ?> application(s)</p></div>
            <div class="calc-card"><p class="calc-label">Cost per kg</p><p class="calc-value"><?= $costPerKg !== null ? e(fmt_money($costPerKg)) : '—' ?></p><p class="calc-note">Input cost ÷ harvested kg</p></div>
            <div class="calc-card"><p class="calc-label">Harvest lots</p><p class="calc-value"><?= count($harvests) ?></p><p class="calc-note">Stock lot auto-created per harvest</p></div>
        </div>
        <?php if ($canHarvest && $planting['status'] !== 'harvested' && $planting['status'] !== 'failed'): ?>
            <hr class="divider">
            <details class="provenance" open>
                <summary><?= icon('basket') ?> Record harvest &amp; close planting</summary>
                <form method="post" action="<?= e(url('/crops/plantings/' . (int) $planting['id'] . '/harvest')) ?>" class="mt-2" data-confirm="Record this harvest? The planting will be marked harvested and a stock lot created automatically.">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="field"><label class="form-label" for="harvest_date">Harvest date <span class="req">*</span></label><input class="form-control" type="date" id="harvest_date" name="harvest_date" value="<?= e(old('harvest_date', date('Y-m-d'))) ?>" required></div>
                        <div class="field"><label class="form-label" for="quantity_kg">Quantity (kg) <span class="req">*</span></label><input class="form-control" type="number" step="0.01" min="0.01" id="quantity_kg" name="quantity_kg" value="<?= e(old('quantity_kg')) ?>" required></div>
                        <div class="field"><label class="form-label" for="price_per_kg">Price per kg <span class="req">*</span></label><input class="form-control" type="number" step="0.01" min="0" id="price_per_kg" name="price_per_kg" value="<?= e(old('price_per_kg', '0.50')) ?>" required></div>
                        <div class="field"><label class="form-label" for="quality_grade_id">Quality grade</label><select class="form-control" id="quality_grade_id" name="quality_grade_id"><option value="">— Ungraded —</option><?php foreach ($grades as $g): ?><option value="<?= (int) $g['id'] ?>"><?= e((string) $g['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="field"><label class="form-label" for="moisture_pct">Moisture (%)</label><input class="form-control" type="number" step="0.1" min="0" max="100" id="moisture_pct" name="moisture_pct" value="<?= e(old('moisture_pct')) ?>"></div>
                        <div class="field"><label class="form-label" for="lot_number">Lot number</label><input class="form-control" type="text" id="lot_number" name="lot_number" value="<?= e(old('lot_number')) ?>" placeholder="Auto-generated if blank"></div>
                        <div class="field field--full"><label class="form-label" for="harvest_notes">Notes</label><textarea class="form-control" id="harvest_notes" name="notes" rows="2" maxlength="500"></textarea></div>
                    </div>
                    <div class="form-actions" style="margin-top:.8rem;padding-top:.8rem"><button class="btn btn-gold" type="submit"><?= icon('basket') ?> Record harvest &amp; create stock lot</button></div>
                </form>
            </details>
        <?php endif; ?>
    </section>
</div>

<section class="glass-card" style="margin-bottom:1rem">
    <div class="card-head">
        <div><h3>Protocol activities</h3><p class="sub">Auto-generated from activity protocols when the planting is created</p></div>
        <span class="badge neutral"><strong><?= $completed ?></strong> / <?= $totalActivities ?> complete</span>
    </div>
    <?php if (!$activities): ?>
        <div class="empty-state"><?= icon('calendar') ?><strong>No activities generated</strong><p>This crop has no active protocol steps, or the planting was created before protocols were configured.</p><?php if ($canUpdate): ?><form method="post" action="<?= e(url('/admin/ops/field_activities')) ?>"><?= csrf_field() ?><input type="hidden" name="farm_id" value="<?= (int) $planting['farm_id'] ?>"><input type="hidden" name="planting_id" value="<?= (int) $planting['id'] ?>"><input type="hidden" name="activity_type_id" value="1"><input type="hidden" name="title" value="Manual field activity"><input type="hidden" name="scheduled_date" value="<?= e(date('Y-m-d')) ?>"><input type="hidden" name="status" value="scheduled"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('plus') ?> Add a manual activity instead</button></form><?php endif; ?></div>
    <?php else: ?>
        <ul class="timeline">
            <?php foreach ($activities as $a): ?>
                <?php $done = $a['status'] === 'completed'; $overdue = !$done && $a['status'] !== 'skipped' && ($a['scheduled_date'] ?? '') < date('Y-m-d'); ?>
                <li class="timeline-item<?= $done ? ' is-done' : '' ?>">
                    <span class="timeline-dot"></span>
                    <div class="timeline-content">
                        <strong><?= e((string) $a['title']) ?></strong>
                        <small><?= e((string) $a['type_name']) ?> · Scheduled <?= e(fmt_date($a['scheduled_date'] ?? null, 'M j, Y')) ?><?= $done ? ' · Completed ' . e(fmt_date($a['completed_date'] ?? null, 'M j, Y')) : '' ?><?= $a['assignee_name'] ? ' · ' . e((string) $a['assignee_name']) : '' ?></small>
                        <?php if (!empty($a['notes'])): ?><p class="muted small" style="margin:.3rem 0 0"><?= nl2br(e((string) $a['notes'])) ?></p><?php endif; ?>
                    </div>
                    <div class="timeline-side">
                        <span class="badge <?= $done ? 'ok' : ($overdue ? 'bad' : 'warn') ?>"><?= $done ? 'Completed' : ($overdue ? 'Overdue' : pretty_label((string) $a['status'])) ?></span>
                        <?php if (!$done && $canUpdate): ?>
                            <form method="post" action="<?= e(url('/crops/plantings/' . (int) $planting['id'] . '/activities/' . (int) $a['id'] . '/complete')) ?>" data-confirm="Mark “<?= e((string) $a['title']) ?>” as completed today?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="completed_date" value="<?= e(date('Y-m-d')) ?>">
                                <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Complete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<div class="section-grid grid-2">
    <section class="glass-card">
        <div class="card-head"><div><h3>Input applications</h3><p class="sub">Seed, fertilizer, chemicals and labour allocated to this planting</p></div><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/input_applications/create')) ?>"><?= icon('plus') ?> Add input</a></div>
        <?php if (!$inputs): ?><p class="muted small">No inputs recorded yet.</p><?php else: ?>
            <div class="table-wrap"><table class="data" style="min-width:480px"><thead><tr><th>Date</th><th>Product</th><th>Type</th><th class="num">Qty</th><th class="num">Cost</th></tr></thead><tbody>
                <?php foreach ($inputs as $in): ?><tr><td><?= e(fmt_date($in['application_date'] ?? null)) ?></td><td><span class="cell-strong"><?= e((string) $in['product_name']) ?></span></td><td><?= e(pretty_label((string) $in['input_type'])) ?></td><td class="num"><?= e(fmt_num((float) $in['quantity'], 1)) ?> <?= e((string) $in['unit']) ?></td><td class="num"><?= e(fmt_money((float) $in['cost'])) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
    <section class="glass-card">
        <div class="card-head"><div><h3>Harvest history</h3><p class="sub">Each harvest closes the planting and creates a stock lot</p></div></div>
        <?php if (!$harvests): ?><p class="muted small">No harvests recorded for this planting yet.</p><?php else: ?>
            <ul class="timeline">
                <?php foreach ($harvests as $h): ?>
                    <li class="timeline-item" id="harvest-<?= (int) $h['id'] ?>">
                        <span class="timeline-dot" style="background:var(--emerald-400)"></span>
                        <div class="timeline-content"><strong><?= e((string) $h['lot_number']) ?></strong><small><?= e(fmt_date($h['harvest_date'] ?? null)) ?> · <?= e(fmt_num((float) $h['quantity_kg'])) ?> kg · <?= e((string) ($h['grade_name'] ?? 'Ungraded')) ?> · <?= e(fmt_money((float) $h['price_per_kg'])) ?>/kg</small></div>
                        <div class="timeline-side"><span class="badge ok">Lot created</span></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
