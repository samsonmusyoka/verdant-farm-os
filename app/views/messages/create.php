<?php
/**
 * Compose a new message (direct or group).
 * Vars: $users, $roles, $crews, $replyTo.
 */
$type = old('message_type', 'direct');
if (!in_array($type, ['direct', 'group'], true)) {
    $type = 'direct';
}
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/messages')) ?>">Messages</a><span>/</span>
    <span>New message</span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Team inbox · Compose</p>
        <h1>New message</h1>
        <p class="subtitle">Send a direct message to one person, or a group message to everyone in a role or crew.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/messages')) ?>"><?= icon('back') ?> Inbox</a>
    </div>
</div>

<form method="post" action="<?= e(url('/messages')) ?>" class="glass-card" data-dirty-check>
    <?= csrf_field() ?>
    <?php if ($errors): ?>
        <div class="alert alert--error" role="alert" style="margin-bottom:1rem"><ul style="margin:0 0 0 1.1rem"><?php foreach ($errors as $msg): ?><li><?= e((string) $msg) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <div class="form-grid">
        <div class="field field--full">
            <label class="form-label">Message type</label>
            <div class="flex gap-2 wrap">
                <label class="check-row"><input type="radio" name="message_type" value="direct"<?= $type === 'direct' ? ' checked' : '' ?> data-message-type> Direct to one person</label>
                <label class="check-row"><input type="radio" name="message_type" value="group"<?= $type === 'group' ? ' checked' : '' ?> data-message-type> Group (role or crew)</label>
            </div>
        </div>

        <div class="field" data-message-group="direct"<?= $type === 'direct' ? '' : ' hidden' ?>>
            <label class="form-label" for="recipient_user_id">Recipient</label>
            <select class="form-control" id="recipient_user_id" name="recipient_user_id">
                <option value="">— Choose a person —</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id'] ?>"<?= (int) old('recipient_user_id', 0) === (int) $u['id'] ? ' selected' : '' ?>><?= e((string) $u['name']) ?> · <?= e((string) $u['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field" data-message-group="group"<?= $type === 'group' ? '' : ' hidden' ?>>
            <label class="form-label" for="recipient_role_id">Role group</label>
            <select class="form-control" id="recipient_role_id" name="recipient_role_id">
                <option value="">— None —</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>"<?= (int) old('recipient_role_id', 0) === (int) $role['id'] ? ' selected' : '' ?>><?= e((string) $role['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field" data-message-group="group"<?= $type === 'group' ? '' : ' hidden' ?>>
            <label class="form-label" for="crew_id">Crew group</label>
            <select class="form-control" id="crew_id" name="crew_id">
                <option value="">— None —</option>
                <?php foreach ($crews as $crew): ?>
                    <option value="<?= (int) $crew['id'] ?>"<?= (int) old('crew_id', 0) === (int) $crew['id'] ? ' selected' : '' ?>><?= e((string) $crew['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="form-hint">Choose a role, a crew, or both for a group message.</p>
        </div>

        <div class="field field--full">
            <label class="form-label" for="subject">Subject <span class="muted small">(optional)</span></label>
            <input class="form-control" type="text" id="subject" name="subject" maxlength="180" value="<?= e((string) old('subject')) ?>" placeholder="e.g. Spray schedule change for Thursday">
        </div>
        <div class="field field--full">
            <label class="form-label" for="body">Message <span class="req">*</span></label>
            <textarea class="form-control" id="body" name="body" rows="7" required maxlength="5000" placeholder="Write your message…"><?= e((string) old('body')) ?></textarea>
        </div>
    </div>
    <div class="form-actions" style="margin-top:1rem;padding-top:1rem">
        <button class="btn btn-gold" type="submit"><?= icon('send') ?> Send message</button>
        <a class="btn btn-ghost" href="<?= e(url('/messages')) ?>">Cancel</a>
    </div>
</form>
