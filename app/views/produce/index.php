<?php
/**
 * Produce tracker — ongoing plantings and harvest readiness.
 * Vars: $items, $counts, $scope, $farmFilter, $farmOptions, $today.
 */
$scopeUrl = static function (string $target) use ($farmFilter): string {
    $q = ['scope' => $target];
    if ($farmFilter > 0) {
        $q['farm_id'] = $farmFilter;
    }
    return url('/produce') . '?' . http_build_query($q);
};
$chips = [
    ['key' => 'ongoing', 'label' => 'Ongoing', 'count' => $counts['ongoing'], 'tone' => 'neutral'],
    ['key' => 'ready', 'label' => 'Ready soon / now', 'count' => $counts['ready_now'] + $counts['ready_soon'], 'tone' => 'ok'],
    ['key' => 'growing', 'label' => 'Still growing', 'count' => max(0, $counts['ongoing'] - $counts['ready_now'] - $counts['ready_soon'] - $counts['late']), 'tone' => 'neutral'],
    ['key' => 'harvested', 'label' => 'Harvested', 'count' => $counts['harvested'], 'tone' => 'ok'],
    ['key' => 'all', 'label' => 'All plantings', 'count' => $counts['all'], 'tone' => 'neutral'],
];
$unit = static fn(array $row): string => (string) (($row['crop_unit'] ?? '') !== '' ? $row['crop_unit'] : 'kg');
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Crops · Produce tracker</p>
        <h1>Produce tracker</h1>
        <p class="subtitle">Follow every ongoing crop from planting to the harvest window. See what is still growing, what is ready soon, what is ready to harvest now and when the next produce will be ready.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/crops/plantings')) ?>"><?= icon('sprout') ?> Plantings</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/crops/harvests')) ?>"><?= icon('basket') ?> Harvests</a>
    </div>
</div>

<div class="glass-card" style="margin-bottom:1rem">
    <div class="flex gap-2 items-center wrap">
        <?php foreach ($chips as $chip): ?>
            <a class="badge <?= e($chip['tone']) ?>" style="text-decoration:none;<?= $scope === $chip['key'] ? 'outline:2px solid rgba(246,198,103,.65);outline-offset:1px;' : '' ?>" href="<?= e($scopeUrl($chip['key'])) ?>"<?= $scope === $chip['key'] ? ' aria-current="true"' : '' ?>><?= e($chip['label']) ?> · <?= fmt_num($chip['count']) ?></a>
        <?php endforeach; ?>
        <?php if ($counts['late'] > 0): ?>
            <span class="badge bad">Window passed · <?= fmt_num($counts['late']) ?></span>
        <?php endif; ?>
        <form method="get" action="<?= e(url('/produce')) ?>" class="inline-form" style="margin-left:auto">
            <input type="hidden" name="scope" value="<?= e($scope) ?>">
            <label class="sr-only" for="produce_farm">Filter by farm</label>
            <select class="form-control" id="produce_farm" name="farm_id" data-auto-submit style="width:auto">
                <option value="0">All my farms</option>
                <?php foreach ($farmOptions as $f): ?><option value="<?= (int) $f['id'] ?>"<?= $farmFilter === (int) $f['id'] ? ' selected' : '' ?>><?= e((string) $f['name']) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <p class="muted small" style="margin:.6rem 0 0">Readiness rule: <strong>Ready now</strong> = harvest window within 3 days, <strong>Ready soon</strong> = within 14 days, <strong>Harvest window passed</strong> = expected date is in the past and the planting is not yet harvested. Progress bars show how much of the growing period has elapsed.</p>
</div>

<?php if (!$items): ?>
    <div class="glass-card">
        <div class="empty-state"><?= icon('sprout') ?><strong>Nothing to show for this view</strong><p><?= $scope === 'ongoing' ? 'There are no ongoing plantings right now. Check “All plantings” or start a new planting from the Plantings page.' : 'Try another filter or switch to “Ongoing”.' ?></p></div>
    </div>
<?php else: ?>
    <div class="glass-card">
        <div class="produce-list">
            <?php foreach ($items as $item): ?>
                <?php
                $daysLeft = $item['days_left'];
                if ($item['status'] === 'harvested') {
                    $timing = 'Harvested ' . fmt_date($item['actual_harvest_date'] ?? null, 'M j, Y');
                } elseif ($daysLeft === null) {
                    $timing = 'No expected harvest date set yet';
                } elseif ($daysLeft < 0) {
                    $timing = 'Expected ' . fmt_date($item['expected_harvest_date'] ?? null, 'M j, Y') . ' · ' . abs($daysLeft) . ' day(s) ago';
                } elseif ($daysLeft === 0) {
                    $timing = 'Expected harvest today (' . fmt_date($item['expected_harvest_date'] ?? null, 'M j, Y') . ')';
                } else {
                    $timing = 'Expected ' . fmt_date($item['expected_harvest_date'] ?? null, 'M j, Y') . ' · ' . $daysLeft . ' day(s) to go';
                }
                $expectedYield = $item['expected_yield_kg'] !== null ? fmt_num((float) $item['expected_yield_kg'], 0) . ' ' . $unit($item) : '—';
                $harvestedKg = (float) ($item['harvested_kg'] ?? 0);
                ?>
                <article class="produce-item">
                    <div class="produce-title">
                        <strong><?= e((string) $item['crop_name']) ?><?= !empty($item['crop_variety']) ? ' · ' . e((string) $item['crop_variety']) : '' ?></strong>
                        <span class="produce-meta"><?= e((string) $item['code']) ?> · <?= e((string) $item['plot_name']) ?> · <?= e((string) $item['farm_name']) ?><?= !empty($item['season_name']) ? ' · ' . e((string) $item['season_name']) : '' ?></span>
                        <span class="produce-meta">Planted <?= e(fmt_date($item['planting_date'] ?? null, 'M j, Y')) ?> · <?= e(fmt_num((float) $item['area_ha'], 2)) ?> ha<?= !empty($item['plant_count']) ? ' · ' . fmt_num((int) $item['plant_count']) . ' plants' : '' ?></span>
                    </div>
                    <div class="produce-timing">
                        <span class="small"><?= e($timing) ?></span>
                        <div class="produce-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $item['progress'] ?>" aria-label="Growing period elapsed"><span style="width:<?= (int) $item['progress'] ?>%"></span></div>
                        <span class="produce-meta"><?= (int) $item['progress'] ?>% of growing period elapsed</span>
                    </div>
                    <div class="produce-side">
                        <span class="badge <?= e($item['tone']) ?>"><?= e($item['readiness_label']) ?><?= in_array($item['readiness'], ['ready_now', 'ready_soon'], true) && $daysLeft !== null && $daysLeft > 0 ? ' · ' . $daysLeft . 'd' : '' ?></span>
                        <span class="small">Expected yield: <strong><?= e($expectedYield) ?></strong></span>
                        <?php if ($harvestedKg > 0): ?>
                            <span class="produce-meta">Harvested so far: <?= fmt_num($harvestedKg, 0) ?> <?= e($unit($item)) ?></span>
                        <?php endif; ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/crops/plantings/' . (int) $item['id'])) ?>">Open planting <?= icon('arrow') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
