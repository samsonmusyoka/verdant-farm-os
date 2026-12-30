<?php
$appName = (string) config('app.name', 'Verdant Farm OS');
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
    <meta name="description" content="<?= e((string) config('app.tagline', '')) ?>">
    <script>try { var t = localStorage.getItem('verdant:theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="page-public">
<?= $content ?>
<div id="toast-stack" class="toast-stack" aria-live="polite" aria-atomic="true"></div>
<?= render_partial('partials/flash') ?>
<script>
window.APP = {
    base: <?= json_encode($base) ?>,
    csrf: <?= json_encode(csrf_token()) ?>,
    chartsUrl: <?= json_encode(url('/api/v1/dashboard/charts')) ?>,
    notificationsUrl: <?= json_encode(url('/notifications/feed')) ?>,
    defaults: <?= json_encode(['animated' => true, 'lowData' => false]) ?>
};
</script>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
