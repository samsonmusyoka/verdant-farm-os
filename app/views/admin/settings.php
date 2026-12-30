<?php
/**
 * Farm settings — editable from the frontend.
 * Vars: $farm, $farmId, $settings, $assets, $slots, $timezones, $currencies.
 */
$dateFormats = ['M j, Y' => date('M j, Y'), 'd M Y' => date('d M Y'), 'Y-m-d' => date('Y-m-d'), 'd/m/Y' => date('d/m/Y'), 'm/d/Y' => date('m/d/Y')];
$notifDefaults = array_filter(explode(',', (string) ($settings['notification_defaults'] ?? 'in_app')));
$selectedSlot = static function (string $slot) use ($settings): int {
    return (int) ($settings['media_slot_' . $slot] ?? 0);
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Settings</p>
        <h1>Farm settings</h1>
        <p class="subtitle">Everything here is saved to the database and applied immediately across the app for <strong><?= e((string) ($farm['name'] ?? 'this farm')) ?></strong> — branding, currency, units, dates, background video slots and display defaults.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/content')) ?>"><?= icon('edit') ?> Site content &amp; branding</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/media')) ?>"><?= icon('film') ?> Media library</a>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/settings')) ?>" enctype="multipart/form-data" class="stack" data-dirty-check>
    <?= csrf_field() ?>

    <section class="glass-card">
        <div class="card-head"><div><h3>Farm identity</h3><p class="sub">Name, branding and locale</p></div></div>
        <div class="form-grid form-grid--3">
            <div class="field">
                <label class="form-label" for="farm_name">Farm name <span class="req">*</span></label>
                <input class="form-control" type="text" id="farm_name" name="farm_name" maxlength="160" required value="<?= e((string) ($farm['name'] ?? '')) ?>">
                <p class="form-hint">Shown in the sidebar, dashboard and reports.</p>
            </div>
            <div class="field">
                <label class="form-label" for="currency">Currency</label>
                <select class="form-control" id="currency" name="currency">
                    <?php foreach ($currencies as $code => $label): ?><option value="<?= e((string) $code) ?>"<?= ($farm['currency'] ?? 'USD') === $code ? ' selected' : '' ?>><?= e((string) $label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label class="form-label" for="timezone">Timezone</label>
                <select class="form-control" id="timezone" name="timezone">
                    <?php foreach ($timezones as $tz): ?><option value="<?= e($tz) ?>"<?= ($settings['timezone'] ?? ($farm['timezone'] ?? '')) === $tz ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label class="form-label" for="date_format">Date format</label>
                <select class="form-control" id="date_format" name="date_format">
                    <?php foreach ($dateFormats as $fmt => $example): ?><option value="<?= e($fmt) ?>"<?= ($settings['date_format'] ?? 'M j, Y') === $fmt ? ' selected' : '' ?>><?= e($example) ?> (<?= e($fmt) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label class="form-label" for="area_unit">Area unit</label>
                <select class="form-control" id="area_unit" name="area_unit">
                    <option value="ha"<?= ($settings['area_unit'] ?? 'ha') === 'ha' ? ' selected' : '' ?>>Hectares (ha)</option>
                    <option value="acres"<?= ($settings['area_unit'] ?? '') === 'acres' ? ' selected' : '' ?>>Acres</option>
                </select>
            </div>
            <div class="field">
                <label class="form-label" for="weight_unit">Weight unit</label>
                <select class="form-control" id="weight_unit" name="weight_unit">
                    <?php foreach (['kg' => 'Kilograms (kg)', 'lb' => 'Pounds (lb)', 'tonnes' => 'Tonnes'] as $unit => $label): ?><option value="<?= e($unit) ?>"<?= ($settings['weight_unit'] ?? 'kg') === $unit ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field field--full">
                <label class="form-label" for="logo">Farm logo <span class="muted small">(JPG, PNG or WebP · max 3 MB)</span></label>
                <div class="flex items-center gap-2 wrap">
                    <img src="<?= e(url((string) ($settings['logo_path'] ?? '/assets/img/logo-mark.svg'))) ?>" alt="Current logo" style="width:52px;height:52px;border-radius:12px;object-fit:cover;background:rgba(255,255,255,.08);border:1px solid var(--border)">
                    <input class="form-control" type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-file-label="#logo-name" style="flex:1;min-width:220px">
                </div>
                <p class="form-hint" id="logo-name">Current: <code><?= e((string) ($settings['logo_path'] ?? '/assets/img/logo-mark.svg')) ?></code> — brand name, tagline, landing copy and logo are edited together under <a class="link" href="<?= e(url('/admin/content')) ?>">Site content</a>.</p>
            </div>
        </div>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Background video slots</h3><p class="sub">Choose which media asset plays in each template slot. Upload and manage assets in the media library.</p></div></div>
        <div class="settings-grid">
            <?php foreach ($slots as $key => $slot): ?>
                <div class="field">
                    <label class="form-label" for="media_slot_<?= e((string) $key) ?>"><?= e((string) $slot['label']) ?></label>
                    <select class="form-control" id="media_slot_<?= e((string) $key) ?>" name="media_slot_<?= e((string) $key) ?>">
                        <option value="">Use default mapping</option>
                        <?php foreach ($assets as $asset): ?>
                            <option value="<?= (int) $asset['id'] ?>"<?= $selectedSlot((string) $key) === (int) $asset['id'] ? ' selected' : '' ?>><?= e((string) $asset['title']) ?> · <?= e((string) $asset['provider']) ?><?= (int) $asset['active'] === 1 ? '' : ' (inactive)' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint"><?= e((string) $slot['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="form-hint" style="margin-top:.6rem">Video files live in <code>public/assets/video/</code> (MP4 H.264 + WebM VP9) with posters in <code>public/assets/posters/</code>. Missing files fall back to the poster automatically (see <code>config/media.php</code>).</p>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Defaults &amp; notifications</h3><p class="sub">Applied to new visitors and as notification channel defaults</p></div></div>
        <div class="form-grid">
            <div class="field">
                <label class="check-row"><input type="checkbox" name="animated_background_default" value="1"<?= ($settings['animated_background_default'] ?? '1') === '1' ? ' checked' : '' ?>> Animated background default</label>
                <p class="form-hint">When off, visitors start with poster-only backgrounds until they enable animation.</p>
            </div>
            <div class="field">
                <label class="check-row"><input type="checkbox" name="low_data_mode_default" value="1"<?= ($settings['low_data_mode_default'] ?? '0') === '1' ? ' checked' : '' ?>> Low data mode default</label>
                <p class="form-hint">Poster-only backgrounds and no particle canvas for data-sensitive connections.</p>
            </div>
            <div class="field field--full">
                <label class="form-label">Default notification channels</label>
                <div class="flex gap-2 wrap">
                    <label class="check-row"><input type="checkbox" name="notification_defaults[]" value="in_app"<?= in_array('in_app', $notifDefaults, true) ? ' checked' : '' ?>> In-app notifications</label>
                    <label class="check-row"><input type="checkbox" name="notification_defaults[]" value="email"<?= in_array('email', $notifDefaults, true) ? ' checked' : '' ?>> Email digest (queued)</label>
                </div>
            </div>
        </div>
        <div class="form-actions" style="margin-top:1rem;padding-top:1rem">
            <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save settings</button>
            <span class="muted small">Changes are audited and applied immediately.</span>
        </div>
    </section>
</form>
