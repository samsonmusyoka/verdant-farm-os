<?php
$appName = \App\Services\ContentService::siteName();
$pageTitle = isset($title) && $title !== '' ? $title . ' · ' . $appName : $appName;
$base = rtrim(url(''), '/');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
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
</head>
<body class="auth-body">
<?= render_partial('partials/bg-video', ['media' => $media ?? [], 'variant' => 'auth']) ?>
<div class="auth-shell">
    <header class="auth-top">
        <a class="brand brand--light" href="<?= e(url('/')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= \App\Services\ContentService::brandMark() ?></span>
            <span class="brand-text"><strong><?= e($appName) ?></strong><small><?= e(\App\Services\ContentService::tagline()) ?></small></span>
        </a>
        <div class="auth-top-actions">
            <button type="button" class="icon-btn glass-btn" data-theme-toggle aria-label="Toggle colour theme" title="Toggle colour theme"><?= icon('sun') ?></button>
            <a class="btn btn-ghost-light btn-sm" href="<?= e(url('/')) ?>"><?= icon('back') ?> Home</a>
        </div>
    </header>
    <main class="auth-main">
        <?= $content ?>
    </main>
    <footer class="auth-foot">
        <?= render_partial('partials/display-prefs') ?>
        <p>© <?= date('Y') ?> <?= e($appName) ?><?php $authFooterNote = trim(\App\Services\ContentService::get('auth_footer_note')); if ($authFooterNote !== ''): ?>. <?= e($authFooterNote) ?><?php endif; ?></p>
    </footer>
</div>
<div id="toast-stack" class="toast-stack" aria-live="polite" aria-atomic="true"></div>
<?= render_partial('partials/flash') ?>
<?php
$prefDefaults = ['animated' => true, 'lowData' => false];
try {
    foreach (\App\Core\DB::fetchAll("SELECT setting_key, setting_value FROM settings WHERE farm_id = 1 AND setting_key IN ('animated_background_default', 'low_data_mode_default')") as $row) {
        if ($row['setting_key'] === 'animated_background_default') {
            $prefDefaults['animated'] = $row['setting_value'] !== '0';
        } elseif ($row['setting_key'] === 'low_data_mode_default') {
            $prefDefaults['lowData'] = $row['setting_value'] === '1';
        }
    }
} catch (\Throwable $e) {
}
?>
<script>window.APP = { base: <?= json_encode($base) ?>, csrf: <?= json_encode(csrf_token()) ?>, defaults: <?= json_encode($prefDefaults) ?> };</script>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
