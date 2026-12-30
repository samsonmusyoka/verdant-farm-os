<?php
use App\Core\Auth;
use App\Services\ContentService;

$appName = ContentService::siteName();
$tagline = ContentService::tagline();
$site = ContentService::all();
$features = ContentService::features();
$snapshotItems = ContentService::snapshotItems();
$user = Auth::check() ? Auth::user() : null;
$footerText = trim((string) $site['landing_footer']);
if ($footerText === '') {
    $footerText = '© ' . date('Y') . ' ' . $appName . '. Built with HTML5, CSS3, vanilla JS & PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.';
}
$contactEmail = trim((string) $site['contact_email']);
$contactPhone = trim((string) $site['contact_phone']);
$contactAddress = trim((string) $site['contact_address']);
$hasContact = $contactEmail !== '' || $contactPhone !== '' || $contactAddress !== '';
$creditOverride = trim((string) $site['landing_credit']);
$hideCredit = (string) ($site['hide_landing_credit'] ?? '0') === '1';
$trust = [['shield', trim((string) $site['landing_trust_1'])], ['chart', trim((string) $site['landing_trust_2'])], ['check', trim((string) $site['landing_trust_3'])]];
?>
<?= render_partial('partials/bg-video', ['media' => $media ?? [], 'variant' => 'hero']) ?>
<div class="landing">
    <nav class="landing-nav" aria-label="Main">
        <a class="brand brand--light" href="<?= e(url('/')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= ContentService::brandMark() ?></span>
            <span class="brand-text"><strong><?= e($appName) ?></strong><small><?= e($tagline) ?></small></span>
        </a>
        <div class="landing-nav-links">
            <a href="#platform">Platform</a>
            <a href="#operations">Operations</a>
            <a href="#contact">Contact</a>
        </div>
        <div class="landing-nav-actions">
            <button type="button" class="icon-btn glass-btn" data-theme-toggle aria-label="Toggle colour theme"><?= icon('sun') ?></button>
            <?php if ($user): ?>
                <a class="btn btn-gold btn-sm" href="<?= e(url('/dashboard')) ?>">Open dashboard <?= icon('arrow') ?></a>
            <?php else: ?>
                <a class="btn btn-ghost-light btn-sm" href="<?= e(url('/login')) ?>">Sign in</a>
                <a class="btn btn-gold btn-sm" href="<?= e(url('/register')) ?>">Request access</a>
            <?php endif; ?>
        </div>
    </nav>

    <section class="landing-hero" id="platform">
        <div class="landing-copy">
            <?php if (trim((string) $site['landing_eyebrow']) !== ''): ?>
                <span class="landing-eyebrow"><?= icon('sprout') ?> <?= e((string) $site['landing_eyebrow']) ?></span>
            <?php endif; ?>
            <h1><?= e((string) $site['landing_title']) ?><?php if (trim((string) $site['landing_title_highlight']) !== ''): ?> <em><?= e((string) $site['landing_title_highlight']) ?></em><?php endif; ?></h1>
            <p class="landing-lead"><?= e((string) $site['landing_lead']) ?></p>
            <div class="landing-cta">
                <?php if ($user): ?>
                    <a class="btn btn-gold btn-lg" href="<?= e(url('/dashboard')) ?>">Go to dashboard <?= icon('arrow') ?></a>
                    <a class="btn btn-ghost-light btn-lg" href="<?= e(url('/announcements')) ?>">Announcements</a>
                <?php else: ?>
                    <a class="btn btn-gold btn-lg" href="<?= e(url('/login')) ?>"><?= e(trim((string) $site['landing_cta_primary']) ?: 'Sign in') ?> <?= icon('arrow') ?></a>
                    <a class="btn btn-ghost-light btn-lg" href="<?= e(url('/register')) ?>"><?= e(trim((string) $site['landing_cta_secondary']) ?: 'Request access') ?></a>
                <?php endif; ?>
            </div>
            <div class="landing-trust">
                <?php foreach ($trust as [$trustIcon, $trustText]): ?>
                    <?php if ($trustText !== ''): ?><span><?= icon($trustIcon) ?> <?= e($trustText) ?></span><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="landing-card" aria-label="Live farm snapshot">
            <h2><?= e((string) $site['landing_snapshot_title']) ?></h2>
            <div class="landing-stats">
                <div class="landing-stat"><strong><?= (int) ($stats['farms'] ?? 0) ?></strong><span>Connected farms</span></div>
                <div class="landing-stat"><strong><?= fmt_num((float) ($stats['hectares'] ?? 0), 1) ?> ha</strong><span>Under management</span></div>
                <div class="landing-stat"><strong><?= fmt_num((float) ($stats['harvest_kg'] ?? 0) / 1000, 1) ?> t</strong><span>Harvested this year</span></div>
                <div class="landing-stat"><strong><?= (int) ($stats['active_plantings'] ?? 0) ?></strong><span>Active plantings</span></div>
            </div>
            <?php if ($snapshotItems): ?>
                <ul class="landing-card-list">
                    <?php foreach ($snapshotItems as $item): ?><li><?= icon('check') ?><span><?= e($item) ?></span></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </aside>
    </section>

    <?php if ($features): ?>
        <section class="landing-features" id="operations" aria-label="Platform capabilities">
            <?php foreach ($features as $feature): ?>
                <article class="landing-feature">
                    <?= icon($feature['icon']) ?>
                    <strong><?= e($feature['title']) ?></strong>
                    <?php if ($feature['text'] !== ''): ?><p><?= e($feature['text']) ?></p><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <footer class="landing-foot" id="contact">
        <div class="landing-foot-text">
            <span><?= e($footerText) ?></span>
            <?php if ($hasContact): ?>
                <span class="landing-contact">
                    <?php if ($contactEmail !== ''): ?><?= icon('mail') ?> <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a><?php endif; ?>
                    <?php if ($contactPhone !== ''): ?><span><?= $contactEmail !== '' ? '· ' : '' ?><?= e($contactPhone) ?></span><?php endif; ?>
                    <?php if ($contactAddress !== ''): ?><span>· <?= e($contactAddress) ?></span><?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
        <?php if (!$hideCredit): ?>
            <span class="credit"><?php if ($creditOverride !== ''): ?><?= e($creditOverride) ?><?php else: ?>Background footage: <a href="<?= e((string) ($media['source_url'] ?? '#')) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) ($media['title'] ?? 'Farm video')) ?></a> by <?= e((string) ($media['creator'] ?? 'contributor')) ?> · <?= e((string) ($media['license'] ?? 'Free license')) ?><?php endif; ?></span>
        <?php endif; ?>
        <a class="btn btn-ghost-light btn-sm" href="<?= e(url('/login')) ?>">Staff sign in</a>
    </footer>
</div>
