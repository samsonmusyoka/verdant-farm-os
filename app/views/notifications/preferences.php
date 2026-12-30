<?php
/**
 * Per-category notification preferences.
 * Vars: $categories (key => label), $prefs (key => row with in_app, email).
 */
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/notifications')) ?>">Notifications</a><span>/</span>
    <span>Preferences</span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Account · Notification preferences</p>
        <h1>Notification preferences</h1>
        <p class="subtitle">Choose which categories reach you in-app and which are also queued for email. Urgent announcements always surface in-app.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/notifications')) ?>"><?= icon('back') ?> Notification centre</a>
    </div>
</div>

<form method="post" action="<?= e(url('/settings/notifications')) ?>" class="glass-card" data-dirty-check>
    <?= csrf_field() ?>
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr><th>Category</th><th style="text-align:center">In-app</th><th style="text-align:center">Email</th></tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $key => $label): ?>
                    <?php $row = $prefs[$key] ?? ['in_app' => 1, 'email' => 0]; ?>
                    <tr>
                        <td><span class="cell-strong"><?= e((string) $label) ?></span><span class="cell-sub"><?= e($key) ?></span></td>
                        <td style="text-align:center"><input type="checkbox" name="in_app[<?= e((string) $key) ?>]" value="1" aria-label="<?= e((string) $label) ?> in-app"<?= (int) $row['in_app'] === 1 ? ' checked' : '' ?>></td>
                        <td style="text-align:center"><input type="checkbox" name="email[<?= e((string) $key) ?>]" value="1" aria-label="<?= e((string) $label) ?> email"<?= (int) $row['email'] === 1 ? ' checked' : '' ?>></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="form-actions" style="margin-top:1rem">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save preferences</button>
    </div>
</form>
