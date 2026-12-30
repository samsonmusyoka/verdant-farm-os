<?php
$appName = (string) config('app.name', 'Verdant Farm OS');
?>
<section class="auth-card" aria-labelledby="login-title">
    <span class="landing-eyebrow"><?= icon('lock') ?> Secure staff access</span>
    <h1 id="login-title">Welcome back</h1>
    <p class="lead">Sign in to manage crops, livestock, finance and field teams across your farms.</p>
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
    <div class="auth-demo">
        <strong>Demo accounts</strong> — every seeded account uses <code>Admin@123</code>.<br>
        Admin <code>admin@verdant.test</code> · Manager <code>manager@verdant.test</code> · Field Worker <code>worker@verdant.test</code> · Accountant <code>accountant@verdant.test</code>
    </div>
</section>
