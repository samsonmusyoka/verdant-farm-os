<?php
$errors = $errors ?? [];
$old = static fn(string $key, string $default = ''): mixed => old($key, $default);
?>
<section class="auth-card auth-card--wide" aria-labelledby="register-title">
    <span class="landing-eyebrow"><?= icon('user') ?> Access request</span>
    <h1 id="register-title">Request farm access</h1>
    <p class="lead">Tell us who you are and which farm you work with. An administrator will approve your account and assign your role.</p>
    <?php if ($errors): ?><div class="auth-alert" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
    <form method="post" action="<?= e(url('/register')) ?>" novalidate>
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="form-grid">
            <div class="field">
                <label class="form-label" for="name">Full name <span class="req">*</span></label>
                <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" type="text" id="name" name="name" value="<?= e($old('name')) ?>" required maxlength="120" autocomplete="name" placeholder="e.g. Jane Wanjiru">
                <?php if (isset($errors['name'])): ?><p class="form-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label class="form-label" for="email">Work email <span class="req">*</span></label>
                <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($old('email')) ?>" required maxlength="160" autocomplete="email" placeholder="you@farm.example">
                <?php if (isset($errors['email'])): ?><p class="form-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field field--full">
                <label class="form-label" for="farm_id">Farm you work with <span class="req">*</span></label>
                <select class="form-control<?= isset($errors['farm_id']) ? ' is-invalid' : '' ?>" id="farm_id" name="farm_id" required>
                    <option value="">Choose a farm…</option>
                    <?php foreach (($farms ?? []) as $farm): ?>
                        <option value="<?= (int) $farm['id'] ?>"<?= (string) $old('farm_id') === (string) $farm['id'] ? ' selected' : '' ?>><?= e($farm['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['farm_id'])): ?><p class="form-error"><?= e($errors['farm_id']) ?></p><?php endif; ?>
            </div>
            <div class="field field--full">
                <label class="form-label" for="reason">Why do you need access? <span class="req">*</span></label>
                <textarea class="form-control<?= isset($errors['reason']) ? ' is-invalid' : '' ?>" id="reason" name="reason" required minlength="10" maxlength="600" placeholder="Your role, team and what you need to manage in the system."><?= e($old('reason')) ?></textarea>
                <p class="form-hint">At least 10 characters. The farm administrator receives your request as a notification.</p>
                <?php if (isset($errors['reason'])): ?><p class="form-error"><?= e($errors['reason']) ?></p><?php endif; ?>
            </div>
        </div>
        <button class="btn btn-gold btn-lg" type="submit" style="width:100%;margin-top:1.1rem">Send access request <?= icon('send') ?></button>
    </form>
    <div class="auth-links">
        <span>Already have an account? <a class="link" href="<?= e(url('/login')) ?>">Sign in</a></span>
        <a class="link" href="<?= e(url('/')) ?>">← Back to home</a>
    </div>
</section>
