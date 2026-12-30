<?php
use App\Core\Auth;
$appName = (string) config('app.name', 'Verdant Farm OS');
$tagline = (string) config('app.tagline', '');
$user = Auth::check() ? Auth::user() : null;
?>
<?= render_partial('partials/bg-video', ['media' => $media ?? [], 'variant' => 'hero']) ?>
<div class="landing">
    <nav class="landing-nav" aria-label="Main">
        <a class="brand brand--light" href="<?= e(url('/')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= icon('leaf') ?></span>
            <span class="brand-text"><strong><?= e($appName) ?></strong><small><?= e($tagline) ?></small></span>
        </a>
        <div class="landing-nav-links">
            <a href="#platform">Platform</a>
            <a href="#operations">Operations</a>
            <a href="#security">Security</a>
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
            <span class="landing-eyebrow"><?= icon('sprout') ?> Agri-tech operations platform</span>
            <h1>Run the whole farm from <em>one living dashboard.</em></h1>
            <p class="landing-lead"><?= e($appName) ?> connects crops, livestock, inventories, equipment, finance, people and field tasks — so every acre, every animal and every dollar is visible in real time.</p>
            <div class="landing-cta">
                <?php if ($user): ?>
                    <a class="btn btn-gold btn-lg" href="<?= e(url('/dashboard')) ?>">Go to dashboard <?= icon('arrow') ?></a>
                    <a class="btn btn-ghost-light btn-lg" href="<?= e(url('/announcements')) ?>">Announcements</a>
                <?php else: ?>
                    <a class="btn btn-gold btn-lg" href="<?= e(url('/login')) ?>">Sign in to your farm <?= icon('arrow') ?></a>
                    <a class="btn btn-ghost-light btn-lg" href="<?= e(url('/register')) ?>">Request access</a>
                <?php endif; ?>
            </div>
            <div class="landing-trust">
                <span><?= icon('shield') ?> Role-based access · <?= (int) ($stats['permissions'] ?? 0) ?> permissions</span>
                <span><?= icon('chart') ?> 10 live KPIs · 7 real-time charts</span>
                <span><?= icon('check') ?> Protocol-driven field activities</span>
            </div>
        </div>

        <aside class="landing-card" aria-label="Live farm snapshot">
            <h2>Live farm snapshot</h2>
            <div class="landing-stats">
                <div class="landing-stat"><strong><?= (int) ($stats['farms'] ?? 0) ?></strong><span>Connected farms</span></div>
                <div class="landing-stat"><strong><?= fmt_num((float) ($stats['hectares'] ?? 0), 1) ?> ha</strong><span>Under management</span></div>
                <div class="landing-stat"><strong><?= fmt_num((float) ($stats['harvest_kg'] ?? 0) / 1000, 1) ?> t</strong><span>Harvested this year</span></div>
                <div class="landing-stat"><strong><?= (int) ($stats['active_plantings'] ?? 0) ?></strong><span>Active plantings</span></div>
            </div>
            <ul class="landing-card-list">
                <li><?= icon('check') ?><span><strong><?= (int) ($stats['crops'] ?? 0) ?> crops</strong> with protocol templates that auto-schedule field work.</span></li>
                <li><?= icon('check') ?><span><strong>Stock ledger</strong> — every movement in, out or adjustment is recorded and traceable.</span></li>
                <li><?= icon('check') ?><span><strong>Harvest to lot</strong> — closing a planting creates a stock lot automatically.</span></li>
                <li><?= icon('check') ?><span><strong>PDF &amp; CSV reports</strong> for harvest, P&amp;L, cost per crop, inventory, tasks and livestock.</span></li>
            </ul>
        </aside>
    </section>

    <section class="landing-features" id="operations" aria-label="Platform capabilities">
        <article class="landing-feature">
            <?= icon('sprout') ?>
            <strong>Crops &amp; plantings</strong>
            <p>Plot registry, season planning, lifecycle stages, protocol activities, input applications and harvest lots.</p>
        </article>
        <article class="landing-feature">
            <?= icon('cow') ?>
            <strong>Livestock</strong>
            <p>Animal registry with auto tags, health, breeding, production and feed allocations that deduct stock.</p>
        </article>
        <article class="landing-feature">
            <?= icon('wallet') ?>
            <strong>Finance</strong>
            <p>Accounts, transactions, budgets, purchase orders and multi-line sales orders linked to harvest lots.</p>
        </article>
        <article class="landing-feature" id="security">
            <?= icon('shield') ?>
            <strong>Secure by design</strong>
            <p>Prepared statements, CSRF tokens, login throttling, audit trail, role matrix and per-user overrides.</p>
        </article>
    </section>

    <footer class="landing-foot">
        <span>© <?= date('Y') ?> <?= e($appName) ?>. Built with HTML5, CSS3, vanilla JS &amp; PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?>.</span>
        <span class="credit">Background footage: <a href="<?= e((string) ($media['source_url'] ?? '#')) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) ($media['title'] ?? 'Farm video')) ?></a> by <?= e((string) ($media['creator'] ?? 'contributor')) ?> · <?= e((string) ($media['license'] ?? 'Free license')) ?></span>
        <a class="btn btn-ghost-light btn-sm" href="<?= e(url('/login')) ?>">Staff sign in</a>
    </footer>
</div>
