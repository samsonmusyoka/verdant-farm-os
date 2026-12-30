<?php $errors = $errors ?? []; ?>
<section class="auth-card" aria-labelledby="forgot-title">
    <span class="landing-eyebrow"><?= icon('lock') ?> Account recovery</span>
    <h1 id="forgot-title">Reset your password</h1>
    <p class="lead">Enter the email address linked to your farm account. For security we never reveal whether an address exists.</p>
    <form method="post" action="<?= e(url('/forgot-password')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field" style="margin-bottom:1rem">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e(old('email', '')) ?>" autocomplete="email" required autofocus placeholder="you@farm.example">
            <?php if (isset($errors['email'])): ?><p class="form-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-gold btn-lg" type="submit" style="width:100%">Send reset instructions <?= icon('arrow') ?></button>
    </form>
    <p class="form-hint" style="margin-top:.9rem">Self-service reset emails are disabled in this deployment. Your farm administrator can reset your password from Users → Edit user.</p>
    <div class="auth-links">
        <a class="link" href="<?= e(url('/login')) ?>">← Back to sign in</a>
        <a class="link" href="<?= e(url('/')) ?>">Home</a>
    </div>
</section>
