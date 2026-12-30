<?php
$errors = $errors ?? [];
$value = static function (string $name, mixed $default = '') use ($row): mixed { $o = old($name, '__MISSING__'); return $o !== '__MISSING__' ? $o : ($row[$name] ?? $default); };
$field = static function (string $name) use ($fields): array { return $fields[$name] ?? []; };
?>
<div class="breadcrumbs"><a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span><a href="<?= e(url('/crops/plantings')) ?>">Plantings</a><span>/</span><span>New planting</span></div>
<div class="page-head">
    <div>
        <p class="eyebrow">Crops · Plantings</p>
        <h1>New planting</h1>
        <p class="subtitle">Pick the farm, plot, crop and season. On save, the system generates one scheduled field activity per active protocol step for the chosen crop.</p>
    </div>
    <div class="page-head-actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/crops/plantings')) ?>"><?= icon('back') ?> Back to plantings</a></div>
</div>
<?php if ($errors): ?><div class="alert alert--error" role="alert"><strong>Please correct the highlighted fields.</strong></div><?php endif; ?>
<form method="post" action="<?= e(url('/crops/plantings')) ?>" class="glass-card" data-dirty-check novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="form-section-title">Location &amp; crop</div>
        <?php foreach (['farm_id' => 'Farm', 'plot_id' => 'Plot', 'crop_id' => 'Crop', 'season_id' => 'Season'] as $name => $label): ?>
            <div class="field">
                <label class="form-label" for="<?= e($name) ?>"><?= e($label) ?> <span class="req">*</span></label>
                <select class="form-control<?= isset($errors[$name]) ? ' is-invalid' : '' ?>" id="<?= e($name) ?>" name="<?= e($name) ?>" required>
                    <option value="">— Select <?= e(strtolower($label)) ?> —</option>
                    <?php foreach (($field($name)['options'] ?? []) as $optVal => $optLabel): ?>
                        <option value="<?= (int) $optVal ?>"<?= (string) $value($name) === (string) $optVal ? ' selected' : '' ?>><?= e((string) $optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors[$name])): ?><p class="form-error"><?= e($errors[$name]) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="form-section-title">Planting details</div>
        <div class="field">
            <label class="form-label" for="code">Planting code <span class="req">*</span></label>
            <input class="form-control<?= isset($errors['code']) ? ' is-invalid' : '' ?>" type="text" id="code" name="code" value="<?= e((string) $value('code')) ?>" required maxlength="40">
            <?php if (isset($errors['code'])): ?><p class="form-error"><?= e($errors['code']) ?></p><?php else: ?><p class="form-hint">Unique reference such as P-2026-014.</p><?php endif; ?>
        </div>
        <div class="field">
            <label class="form-label" for="status">Status <span class="req">*</span></label>
            <select class="form-control" id="status" name="status" required>
                <?php foreach (['planned' => 'Planned', 'growing' => 'Growing', 'harvested' => 'Harvested', 'failed' => 'Failed'] as $k => $v): ?><option value="<?= e($k) ?>"<?= (string) $value('status', 'planned') === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="form-label" for="planting_date">Planting date <span class="req">*</span></label>
            <input class="form-control<?= isset($errors['planting_date']) ? ' is-invalid' : '' ?>" type="date" id="planting_date" name="planting_date" value="<?= e((string) $value('planting_date')) ?>" required>
            <?php if (isset($errors['planting_date'])): ?><p class="form-error"><?= e($errors['planting_date']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label class="form-label" for="expected_harvest_date">Expected harvest date</label>
            <input class="form-control" type="date" id="expected_harvest_date" name="expected_harvest_date" value="<?= e((string) $value('expected_harvest_date')) ?>">
            <p class="form-hint">Leave blank to calculate from the crop's duration.</p>
        </div>
        <div class="field">
            <label class="form-label" for="area_ha">Area (ha) <span class="req">*</span></label>
            <input class="form-control<?= isset($errors['area_ha']) ? ' is-invalid' : '' ?>" type="number" step="0.01" min="0.01" id="area_ha" name="area_ha" value="<?= e((string) $value('area_ha')) ?>" required>
            <?php if (isset($errors['area_ha'])): ?><p class="form-error"><?= e($errors['area_ha']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label class="form-label" for="expected_yield_kg">Expected yield (kg)</label>
            <input class="form-control" type="number" step="0.01" min="0" id="expected_yield_kg" name="expected_yield_kg" value="<?= e((string) $value('expected_yield_kg')) ?>">
            <p class="form-hint">Leave blank to estimate from area × crop default yield.</p>
        </div>
        <div class="field">
            <label class="form-label" for="plant_count">Plant count</label>
            <input class="form-control" type="number" step="1" min="0" id="plant_count" name="plant_count" value="<?= e((string) $value('plant_count')) ?>">
        </div>
        <div class="field field--full">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="500"><?= e((string) $value('notes')) ?></textarea>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= icon('sprout') ?> Create planting &amp; generate activities</button>
        <a class="btn btn-ghost" href="<?= e(url('/crops/plantings')) ?>">Cancel</a>
    </div>
</form>
