<?php
/**
 * Friendly error page rendered by ErrorRenderer (standalone, no layout).
 * Vars: $code (int), $title (string), $message (string), $home (url), $login (url).
 */
$appName = (string) config('app.name', 'Verdant Farm OS');
$code = (int) ($code ?? 500);
$title = (string) ($title ?? 'Request failed');
$message = (string) ($message ?? 'The request could not be completed.');
$isAuthed = \App\Core\Auth::check();
?><!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($code . ' · ' . $title) ?> · <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="app-body">
<div class="bg-stage bg-stage--hero" aria-hidden="true">
    <img class="bg-poster" src="<?= e(asset('assets/img/poster-fallback.svg')) ?>" alt="">
    <div class="bg-overlay bg-overlay--hero"></div>
</div>
<main class="error-page" id="main-content">
    <section class="glass-card error-box" aria-labelledby="error-title">
        <span class="brand brand--light" style="margin-bottom:1rem">
            <span class="brand-mark" aria-hidden="true"><?= icon('leaf') ?></span>
            <span class="brand-text"><strong><?= e($appName) ?></strong><small>Error <?= $code ?></small></span>
        </span>
        <p class="error-code"><?= $code ?></p>
        <h1 id="error-title"><?= e($title) ?></h1>
        <p class="lead"><?= e($message) ?></p>
        <div class="error-actions">
            <?php if ($isAuthed): ?>
                <a class="btn btn-gold" href="<?= e($home) ?>"><?= icon('dashboard') ?> Back to dashboard</a>
                <a class="btn btn-ghost-light" href="<?= e(url('/announcements')) ?>"><?= icon('megaphone') ?> Announcements</a>
            <?php else: ?>
                <a class="btn btn-gold" href="<?= e($login) ?>"><?= icon('lock') ?> Sign in</a>
                <a class="btn btn-ghost-light" href="<?= e($home) ?>"><?= icon('home') ?> Home</a>
            <?php endif; ?>
        </div>
        <p class="muted small" style="margin-top:1.2rem">If the problem continues, contact your farm administrator with the reference code <code><?= e((string) $code) ?></code>.</p>
    </section>
</main>
</body>
</html>
