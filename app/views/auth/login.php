<?php
$appName = \App\Services\ContentService::siteName();
$loginTitle = \App\Services\ContentService::get('auth_login_title');
$loginLead = \App\Services\ContentService::get('auth_login_lead');
?>
<section class="auth-card" aria-labelledby="login-title">
    <span class="landing-eyebrow"><?= icon('lock') ?> Secure staff access</span>
    <h1 id="login-title"><?= e($loginTitle !== '' ? $loginTitle : 'Welcome back') ?></h1>
    <?php if (trim($loginLead) !== ''): ?><p class="lead"><?= e($loginLead) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><div class="auth-alert" role="alert"><?= icon('alert') ?> <?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/login')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field" style="margin-bottom:.9rem">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email', '')) ?>" autocomplete="username" required autofocus placeholder="you@farm.example">
        </div>
        <div class="field" style="margin-bottom:.9rem">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required placeholder="Enter your password">
        </div>
        <div class="flex items-center justify-between wrap gap-1" style="margin:.3rem 0 1.1rem">
            <label class="check-row"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <a class="link" href="<?= e(url('/forgot-password')) ?>" style="font-size:.82rem">Forgot password?</a>
        </div>
        <button class="btn btn-gold btn-lg" type="submit" style="width:100%">Sign in <?= icon('arrow') ?></button>
    </form>
    <div class="auth-links">
        <span>New to <?= e($appName) ?>? <a class="link" href="<?= e(url('/register')) ?>">Request access</a></span>
        <a class="link" href="<?= e(url('/')) ?>">← Back to home</a>
    </div>
</section>
