<?php
use App\Core\Auth;
use App\Core\DB;
use App\Services\MediaService;
use App\Services\NotificationService;

$appName = \App\Services\ContentService::siteName();
$pageTitle = isset($title) && $title !== '' ? $title . ' · ' . $appName : $appName;
$user = auth_user();
$counts = NotificationService::unreadCounts();
$media = $media ?? MediaService::forSlot('dashboard');
$currentPath = request()->path();
$base = rtrim(url(''), '/');
$farms = DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . implode(',', array_fill(0, max(1, count(Auth::farmIds())), '?')) . ') ORDER BY name', Auth::farmIds() ?: [0]);
$theme = $user['theme'] ?? 'dark';
$prefRows = [];
try {
    foreach (DB::fetchAll("SELECT setting_key, setting_value FROM settings WHERE farm_id = ? AND setting_key IN ('animated_background_default', 'low_data_mode_default')", [Auth::currentFarmId() ?? 1]) as $row) {
        $prefRows[$row['setting_key']] = (string) $row['setting_value'];
    }
} catch (\Throwable $e) {
    $prefRows = [];
}
$prefDefaults = [
    'animated' => ($prefRows['animated_background_default'] ?? '1') !== '0',
    'lowData' => ($prefRows['low_data_mode_default'] ?? '0') === '1',
];
$footerNote = trim((string) \App\Services\ContentService::get('app_footer_note'));
if ($footerNote === '') {
    $footerNote = 'PHP ' . PHP_VERSION . ' · MVC · PDO prepared statements';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#052e22">
    <title><?= e($pageTitle) ?></title>
    <script>try { var t = localStorage.getItem('verdant:theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <script src="<?= e(asset('assets/js/vendor/chart.umd.min.js')) ?>" defer></script>
</head>
<body class="app-body">
<?= render_partial('partials/bg-video', ['media' => $media, 'variant' => 'dashboard']) ?>
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="app-frame">
    <?= render_partial('partials/sidebar', ['currentPath' => $currentPath, 'counts' => $counts]) ?>
    <div class="sidebar-scrim" data-sidebar-close></div>
    <div class="app-main">
        <?= render_partial('partials/topbar', ['currentPath' => $currentPath, 'counts' => $counts, 'farms' => $farms]) ?>
        <?php if (Auth::isImpersonating()): ?>
            <div class="impersonation-bar" role="status">
                <span><?= icon('eye') ?> You are viewing <?= e($appName) ?> as <strong><?= e($user['name'] ?? '') ?></strong> (<?= e($user['role_name'] ?? '') ?>). Actions are logged under your admin account.</span>
                <form method="post" action="<?= e(url('/impersonate/stop')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-gold" type="submit">Stop impersonating</button></form>
            </div>
        <?php endif; ?>
        <main class="app-content" id="main-content" tabindex="-1">
            <?= $content ?>
        </main>
        <footer class="app-footer">
            <span>© <?= date('Y') ?> <?= e($appName) ?> · <?= e(\App\Services\ContentService::tagline()) ?></span>
            <span class="muted"><?= e($footerNote) ?></span>
        </footer>
    </div>
</div>

<div class="modal-backdrop" id="confirm-modal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
        <div class="modal-icon"><?= icon('alert') ?></div>
        <h2 id="confirm-modal-title">Please confirm</h2>
        <p id="confirm-modal-text">Are you sure you want to continue?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" data-confirm-ok>Confirm</button>
        </div>
    </div>
</div>
<div id="toast-stack" class="toast-stack" aria-live="polite" aria-atomic="true"></div>
<?= render_partial('partials/flash') ?>
<script>
window.APP = {
    base: <?= json_encode($base) ?>,
    csrf: <?= json_encode(csrf_token()) ?>,
    chartsUrl: <?= json_encode(url('/api/v1/dashboard/charts')) ?>,
    notificationsUrl: <?= json_encode(url('/notifications/feed')) ?>,
    userId: <?= (int) (Auth::id() ?? 0) ?>,
    unread: <?= json_encode($counts) ?>,
    theme: <?= json_encode($theme) ?>,
    defaults: <?= json_encode($prefDefaults) ?>
};
</script>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
