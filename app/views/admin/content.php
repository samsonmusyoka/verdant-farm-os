<?php
/**
 * Site content & branding editor.
 * Vars: $site (array<string,string>), $features, $snapshotItems, $logoUrl, $icons, $errors, $canEdit.
 */
$errors = $errors ?? [];
$canEdit = $canEdit ?? true;
$sentinel = "__MISSING__\x01";
$val = static function (string $key) use ($site, $sentinel): string {
    $oldVal = old($key, $sentinel);
    return (string) ($oldVal !== $sentinel ? $oldVal : ($site[$key] ?? ''));
};
$featureRows = $features;
$oldFeatures = old('features', null);
if (is_array($oldFeatures)) {
    $featureRows = [];
    foreach ($oldFeatures as $row) {
        if (is_array($row)) {
            $featureRows[] = ['icon' => (string) ($row['icon'] ?? 'sprout'), 'title' => (string) ($row['title'] ?? ''), 'text' => (string) ($row['text'] ?? '')];
        }
    }
}
$itemRows = $snapshotItems;
$oldItems = old('snapshot_items', null);
if (is_array($oldItems)) {
    $itemRows = array_values(array_map(static fn($v): string => (string) $v, $oldItems));
}
$hasCustomLogo = $logoUrl !== null;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Site content</p>
        <h1>Site content &amp; branding</h1>
        <p class="subtitle">Edit everything visitors see: brand name and logo, landing page headline, calls to action, trust badges, the live snapshot card, feature cards, footer and contact details, and the login screen copy. Changes are stored in the database and go live on the next page load.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> View site</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/settings')) ?>"><?= icon('sliders') ?> Settings</a>
    </div>
</div>

<?php if (!$canEdit): ?>
    <div class="alert alert--warning" role="status" style="margin-bottom:1rem"><?= icon('lock') ?> You can view this page, but saving requires the <code>settings.update</code> permission (Admin role).</div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert" style="margin-bottom:1rem">
        <strong>Please fix the following:</strong>
        <ul style="margin:.4rem 0 0 1.1rem"><?php foreach ($errors as $msg): ?><li><?= e((string) $msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/content')) ?>" enctype="multipart/form-data" class="stack" data-dirty-check>
    <?= csrf_field() ?>

    <section class="glass-card">
        <div class="card-head"><div><h3>Brand &amp; contact</h3><p class="sub">Shown in page titles, navigation, sidebar and footer</p></div></div>
        <div class="form-grid">
            <div class="field">
                <label class="form-label" for="site_name">Brand name <span class="req">*</span></label>
                <input class="form-control" type="text" id="site_name" name="site_name" maxlength="80" required value="<?= e($val('site_name')) ?>">
            </div>
            <div class="field">
                <label class="form-label" for="site_tagline">Tagline</label>
                <input class="form-control" type="text" id="site_tagline" name="site_tagline" maxlength="160" value="<?= e($val('site_tagline')) ?>">
            </div>
            <div class="field">
                <label class="form-label" for="contact_email">Contact email</label>
                <input class="form-control" type="email" id="contact_email" name="contact_email" maxlength="160" value="<?= e($val('contact_email')) ?>" placeholder="hello@yourfarm.com">
            </div>
            <div class="field">
                <label class="form-label" for="contact_phone">Contact phone</label>
                <input class="form-control" type="text" id="contact_phone" name="contact_phone" maxlength="40" value="<?= e($val('contact_phone')) ?>" placeholder="+254 700 000 000">
            </div>
            <div class="field field--full">
                <label class="form-label" for="contact_address">Address / location</label>
                <input class="form-control" type="text" id="contact_address" name="contact_address" maxlength="160" value="<?= e($val('contact_address')) ?>" placeholder="Farm address or region">
            </div>
            <div class="field field--full">
                <label class="form-label" for="logo">Logo <span class="muted small">(JPG, PNG or WebP · max 3 MB · square works best)</span></label>
                <div class="flex items-center gap-2 wrap">
                    <span class="brand-mark" aria-hidden="true"><?= $hasCustomLogo ? '<img class="brand-logo" src="' . e(url((string) $logoUrl)) . '" alt="">' : icon('leaf') ?></span>
                    <input class="form-control" type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-file-label="#logo-name" style="flex:1;min-width:220px">
                </div>
                <p class="form-hint" id="logo-name">Current: <code><?= e($hasCustomLogo ? (string) $logoUrl : 'default leaf mark') ?></code>. Used on the landing page, login/register screens and the app sidebar.</p>
                <?php if ($hasCustomLogo): ?>
                    <label class="check-row" style="margin-top:.4rem"><input type="checkbox" name="remove_logo" value="1"> Remove the custom logo and use the default leaf mark</label>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Landing page — hero</h3><p class="sub">Headline, paragraph, buttons and trust badges</p></div></div>
        <div class="form-grid">
            <div class="field">
                <label class="form-label" for="landing_eyebrow">Eyebrow text</label>
                <input class="form-control" type="text" id="landing_eyebrow" name="landing_eyebrow" maxlength="80" value="<?= e($val('landing_eyebrow')) ?>">
                <p class="form-hint">Small label above the headline.</p>
            </div>
            <div class="field">
                <label class="form-label" for="landing_cta_primary">Primary button label</label>
                <input class="form-control" type="text" id="landing_cta_primary" name="landing_cta_primary" maxlength="60" value="<?= e($val('landing_cta_primary')) ?>">
                <p class="form-hint">Links to the sign-in page.</p>
            </div>
            <div class="field">
                <label class="form-label" for="landing_cta_secondary">Secondary button label</label>
                <input class="form-control" type="text" id="landing_cta_secondary" name="landing_cta_secondary" maxlength="60" value="<?= e($val('landing_cta_secondary')) ?>">
                <p class="form-hint">Links to the request-access page.</p>
            </div>
            <div class="field">
                <label class="form-label" for="landing_title">Headline (first part) <span class="req">*</span></label>
                <input class="form-control" type="text" id="landing_title" name="landing_title" maxlength="120" required value="<?= e($val('landing_title')) ?>">
            </div>
            <div class="field field--full">
                <label class="form-label" for="landing_title_highlight">Headline (highlighted part)</label>
                <input class="form-control" type="text" id="landing_title_highlight" name="landing_title_highlight" maxlength="120" value="<?= e($val('landing_title_highlight')) ?>">
                <p class="form-hint">Rendered in italics with the gold accent, right after the first part.</p>
            </div>
            <div class="field field--full">
                <label class="form-label" for="landing_lead">Hero paragraph <span class="req">*</span></label>
                <textarea class="form-control" id="landing_lead" name="landing_lead" rows="3" maxlength="400" required><?= e($val('landing_lead')) ?></textarea>
            </div>
            <div class="field field--full">
                <label class="form-label">Trust badges <span class="muted small">(shield, chart and check icons)</span></label>
                <div class="form-grid form-grid--3">
                    <input class="form-control" type="text" name="landing_trust_1" maxlength="90" value="<?= e($val('landing_trust_1')) ?>" aria-label="Trust badge 1" placeholder="Badge 1">
                    <input class="form-control" type="text" name="landing_trust_2" maxlength="90" value="<?= e($val('landing_trust_2')) ?>" aria-label="Trust badge 2" placeholder="Badge 2">
                    <input class="form-control" type="text" name="landing_trust_3" maxlength="90" value="<?= e($val('landing_trust_3')) ?>" aria-label="Trust badge 3" placeholder="Badge 3">
                </div>
            </div>
        </div>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Live snapshot card</h3><p class="sub">The card beside the hero headline — live numbers plus your own bullet list</p></div></div>
        <div class="field">
            <label class="form-label" for="landing_snapshot_title">Card title</label>
            <input class="form-control" type="text" id="landing_snapshot_title" name="landing_snapshot_title" maxlength="80" value="<?= e($val('landing_snapshot_title')) ?>">
        </div>
        <div class="field">
            <label class="form-label">Bullet points <span class="muted small">(up to 8)</span></label>
            <div data-repeater>
                <div data-repeater-items>
                    <?php foreach ($itemRows as $item): ?>
                        <div class="repeater-item" data-repeater-item>
                            <div class="flex gap-1 items-center">
                                <input class="form-control" type="text" name="snapshot_items[]" maxlength="200" value="<?= e((string) $item) ?>" placeholder="Bullet text" aria-label="Snapshot bullet">
                                <button type="button" class="btn btn-ghost btn-icon" data-repeater-remove title="Remove bullet" aria-label="Remove bullet"><?= icon('trash') ?></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template data-repeater-template>
                    <div class="repeater-item" data-repeater-item>
                        <div class="flex gap-1 items-center">
                            <input class="form-control" type="text" name="snapshot_items[]" maxlength="200" value="" placeholder="Bullet text" aria-label="Snapshot bullet">
                            <button type="button" class="btn btn-ghost btn-icon" data-repeater-remove title="Remove bullet" aria-label="Remove bullet"><?= icon('trash') ?></button>
                        </div>
                    </div>
                </template>
                <button type="button" class="btn btn-ghost btn-sm" data-repeater-add><?= icon('plus') ?> Add bullet</button>
            </div>
        </div>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Feature cards</h3><p class="sub">Add, remove, reorder by editing — each card has an icon, title and description</p></div></div>
        <div data-repeater data-repeater-next="<?= count($featureRows) ?>">
            <div data-repeater-items>
                <?php foreach ($featureRows as $i => $feature): ?>
                    <div class="repeater-item" data-repeater-item>
                        <div class="flex gap-1 items-center wrap">
                            <select class="form-control" name="features[<?= (int) $i ?>][icon]" aria-label="Card icon" style="width:auto;min-width:150px">
                                <?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"<?= ($feature['icon'] ?? '') === $ic ? ' selected' : '' ?>><?= e(pretty_label($ic)) ?></option><?php endforeach; ?>
                            </select>
                            <input class="form-control" type="text" name="features[<?= (int) $i ?>][title]" maxlength="80" value="<?= e((string) ($feature['title'] ?? '')) ?>" placeholder="Card title" aria-label="Card title" style="flex:1;min-width:180px">
                            <button type="button" class="btn btn-ghost btn-icon" data-repeater-remove title="Remove card" aria-label="Remove card"><?= icon('trash') ?></button>
                        </div>
                        <input class="form-control" type="text" name="features[<?= (int) $i ?>][text]" maxlength="400" value="<?= e((string) ($feature['text'] ?? '')) ?>" placeholder="Short description" aria-label="Card description" style="margin-top:.5rem">
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-repeater-template>
                <div class="repeater-item" data-repeater-item>
                    <div class="flex gap-1 items-center wrap">
                        <select class="form-control" name="features[__INDEX__][icon]" aria-label="Card icon" style="width:auto;min-width:150px">
                            <?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"><?= e(pretty_label($ic)) ?></option><?php endforeach; ?>
                        </select>
                        <input class="form-control" type="text" name="features[__INDEX__][title]" maxlength="80" value="" placeholder="Card title" aria-label="Card title" style="flex:1;min-width:180px">
                        <button type="button" class="btn btn-ghost btn-icon" data-repeater-remove title="Remove card" aria-label="Remove card"><?= icon('trash') ?></button>
                    </div>
                    <input class="form-control" type="text" name="features[__INDEX__][text]" maxlength="400" value="" placeholder="Short description" aria-label="Card description" style="margin-top:.5rem">
                </div>
            </template>
            <button type="button" class="btn btn-ghost btn-sm" data-repeater-add><?= icon('plus') ?> Add card</button>
        </div>
        <p class="form-hint" style="margin-top:.6rem">Remove every card to hide the feature grid on the landing page.</p>
    </section>

    <section class="glass-card">
        <div class="card-head"><div><h3>Login screen &amp; footers</h3><p class="sub">Copy on the sign-in card, the landing footer, the video credit line and the in-app footer</p></div></div>
        <div class="form-grid">
            <div class="field">
                <label class="form-label" for="auth_login_title">Login heading <span class="req">*</span></label>
                <input class="form-control" type="text" id="auth_login_title" name="auth_login_title" maxlength="80" required value="<?= e($val('auth_login_title')) ?>">
            </div>
            <div class="field field--full">
                <label class="form-label" for="auth_login_lead">Login paragraph</label>
                <textarea class="form-control" id="auth_login_lead" name="auth_login_lead" rows="2" maxlength="300"><?= e($val('auth_login_lead')) ?></textarea>
            </div>
            <div class="field">
                <label class="form-label" for="auth_footer_note">Login / register footer note</label>
                <input class="form-control" type="text" id="auth_footer_note" name="auth_footer_note" maxlength="160" value="<?= e($val('auth_footer_note')) ?>" placeholder="Secure session · CSRF protected · Role-based access.">
                <p class="form-hint">Shown after “© <?= date('Y') ?> brand name.” on the login, register and password-help screens.</p>
            </div>
            <div class="field">
                <label class="form-label" for="app_footer_note">In-app footer note</label>
                <input class="form-control" type="text" id="app_footer_note" name="app_footer_note" maxlength="160" value="<?= e($val('app_footer_note')) ?>" placeholder="PHP <?= e(PHP_VERSION) ?> · MVC · PDO prepared statements">
                <p class="form-hint">Right side of the footer inside the app. Leave blank for the automatic “PHP <?= e(PHP_VERSION) ?> · MVC · PDO prepared statements”.</p>
            </div>
            <div class="field field--full">
                <label class="form-label" for="landing_footer">Landing footer line</label>
                <textarea class="form-control" id="landing_footer" name="landing_footer" rows="2" maxlength="240" placeholder="Leave blank for the automatic copyright line"><?= e($val('landing_footer')) ?></textarea>
                <p class="form-hint">Leave blank to show “© <?= date('Y') ?> brand name. Built with HTML5, CSS3, vanilla JS &amp; PHP …”.</p>
            </div>
            <div class="field field--full">
                <label class="form-label" for="landing_credit">Background-footage credit line</label>
                <input class="form-control" type="text" id="landing_credit" name="landing_credit" maxlength="240" value="<?= e($val('landing_credit')) ?>" placeholder="Leave blank for the automatic credit from the active hero video">
                <p class="form-hint">By default the landing footer reads “Background footage: <em>title</em> by creator · license”, built from the active hero video's provenance in the Media Library. Type your own credit text here to replace it, or tick the box below to hide it.</p>
                <label class="check-row" style="margin-top:.4rem"><input type="checkbox" name="hide_landing_credit" value="1"<?= ($val('hide_landing_credit') === '1') ? ' checked' : '' ?>> Hide the background-footage credit line</label>
            </div>
        </div>
        <div class="form-actions" style="margin-top:1rem;padding-top:1rem">
            <?php if ($canEdit): ?>
                <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save site content</button>
            <?php endif; ?>
            <span class="muted small">Changes are audited and applied immediately. Everything else (farms, plots, crops, inventory, finance, users, roles, media…) is editable from the sidebar modules and <a class="link" href="<?= e(url('/admin/data')) ?>">Data manager</a>.</span>
        </div>
    </section>
</form>
