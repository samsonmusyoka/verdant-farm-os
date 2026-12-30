<?php
/**
 * Create / edit announcement form.
 * Vars: $announcement (null for create), $roles, $farms, $users, $errors.
 */
$isEdit = $announcement !== null;
$errors = $errors ?? [];
$val = static function (string $key, mixed $default = '') use ($announcement): mixed {
    if ($announcement !== null) {
        return $announcement[$key] ?? $default;
    }
    return old($key, $default);
};
$decodeIds = static function (mixed $raw): array {
    $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
    return is_array($decoded) ? array_map('intval', $decoded) : [];
};
$audience = (string) $val('audience_type', 'all');
if (!in_array($audience, ['all', 'roles', 'farms', 'users'], true)) {
    $audience = 'all';
}
$targetRoles = $decodeIds($announcement['target_roles'] ?? old('target_roles', []));
$targetFarms = $decodeIds($announcement['target_farms'] ?? old('target_farms', []));
$targetUsers = $decodeIds($announcement['target_users'] ?? old('target_users', []));
$publishAt = $val('publish_at', '');
$publishAtLocal = $publishAt ? date('Y-m-d\TH:i', strtotime((string) $publishAt)) : '';
$expiresAt = $val('expires_at', '');
$expiresAtLocal = $expiresAt ? date('Y-m-d\TH:i', strtotime((string) $expiresAt)) : '';
$priority = (string) $val('priority', 'normal');
$isPinned = (int) $val('is_pinned', 0) === 1;
$action = $isEdit ? '/announcements/' . (int) $announcement['id'] : '/announcements';
$status = (string) ($announcement['status'] ?? 'draft');
$isLive = $isEdit && in_array($status, ['published', 'archived'], true);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/announcements')) ?>">Announcements</a><span>/</span>
    <span><?= $isEdit ? 'Edit' : 'New' ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Communications · Announcement</p>
        <h1><?= $isEdit ? 'Edit announcement' : 'New announcement' ?></h1>
        <p class="subtitle">Draft it, publish immediately, or schedule it for later. Publishing notifies everyone in the selected audience and updates their unread badge.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/announcements')) ?>"><?= icon('back') ?> All announcements</a>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert" style="margin-bottom:1rem">
        <strong>Please fix the following:</strong>
        <ul style="margin:.4rem 0 0 1.1rem"><?php foreach ($errors as $msg): ?><li><?= e((string) $msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" data-announcement-form data-dirty-check>
    <?= csrf_field() ?>
    <input type="hidden" name="submit_action" value="<?= $isLive ? 'save' : 'draft' ?>" data-submit-action>

    <div class="section-grid grid-2-1">
        <section class="glass-card">
            <div class="card-head"><div><h3>Content</h3><p class="sub">Keep the title short and put the actionable detail first.</p></div></div>
            <div class="field">
                <label class="form-label" for="title">Title <span class="req">*</span></label>
                <input class="form-control" type="text" id="title" name="title" maxlength="200" required value="<?= e((string) $val('title')) ?>" placeholder="e.g. Irrigation maintenance on Plot B2 this Thursday">
                <?php if (isset($errors['title'])): ?><p class="form-error"><?= e((string) $errors['title']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label class="form-label" for="body">Message <span class="req">*</span></label>
                <textarea class="form-control" id="body" name="body" rows="8" required maxlength="20000" placeholder="Write the announcement. Line breaks are preserved and basic HTML tags are stripped on display."><?= e((string) $val('body')) ?></textarea>
                <p class="form-hint">Line breaks are preserved. Keep links descriptive and avoid pasting sensitive data.</p>
                <?php if (isset($errors['body'])): ?><p class="form-error"><?= e((string) $errors['body']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label class="form-label" for="attachment">Attachment <span class="muted small">(optional · PDF, JPG or PNG · max 10 MB)</span></label>
                <input class="form-control" type="file" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-file-label="#attachment-name">
                <p class="form-hint" id="attachment-name"><?= !empty($announcement['attachment_path']) ? 'Current: ' . e(basename((string) $announcement['attachment_path'])) : 'No file chosen.' ?></p>
            </div>
        </section>

        <aside class="stack">
            <section class="glass-card">
                <div class="card-head"><div><h3>Delivery</h3><p class="sub">Priority, audience and scheduling.</p></div></div>
                <div class="field">
                    <label class="form-label" for="priority">Priority</label>
                    <select class="form-control" id="priority" name="priority">
                        <?php foreach (['normal' => 'Normal', 'important' => 'Important', 'urgent' => 'Urgent — toast + notification'] as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $priority === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="form-label" for="audience_type">Audience</label>
                    <select class="form-control" id="audience_type" name="audience_type" data-audience-select>
                        <?php foreach (['all' => 'Everyone', 'roles' => 'Specific roles', 'farms' => 'Specific farms', 'users' => 'Specific people'] as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $audience === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" data-audience-group="roles"<?= $audience === 'roles' ? '' : ' hidden' ?>>
                    <label class="form-label">Roles <span class="req">*</span></label>
                    <div class="check-grid">
                        <?php foreach ($roles as $role): ?>
                            <label class="check-row"><input type="checkbox" name="target_roles[]" value="<?= (int) $role['id'] ?>"<?= in_array((int) $role['id'], $targetRoles, true) ? ' checked' : '' ?>> <?= e((string) $role['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['target_roles'])): ?><p class="form-error"><?= e((string) $errors['target_roles']) ?></p><?php endif; ?>
                </div>
                <div class="field" data-audience-group="farms"<?= $audience === 'farms' ? '' : ' hidden' ?>>
                    <label class="form-label">Farms <span class="req">*</span></label>
                    <div class="check-grid">
                        <?php foreach ($farms as $farm): ?>
                            <label class="check-row"><input type="checkbox" name="target_farms[]" value="<?= (int) $farm['id'] ?>"<?= in_array((int) $farm['id'], $targetFarms, true) ? ' checked' : '' ?>> <?= e((string) $farm['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['target_farms'])): ?><p class="form-error"><?= e((string) $errors['target_farms']) ?></p><?php endif; ?>
                </div>
                <div class="field" data-audience-group="users"<?= $audience === 'users' ? '' : ' hidden' ?>>
                    <label class="form-label">People <span class="req">*</span></label>
                    <div class="check-grid" style="max-height:190px;overflow:auto">
                        <?php foreach ($users as $u): ?>
                            <label class="check-row"><input type="checkbox" name="target_users[]" value="<?= (int) $u['id'] ?>"<?= in_array((int) $u['id'], $targetUsers, true) ? ' checked' : '' ?>> <?= e((string) $u['name']) ?> <span class="muted small"><?= e((string) $u['email']) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['target_users'])): ?><p class="form-error"><?= e((string) $errors['target_users']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label class="form-label" for="publish_at">Publish at <span class="muted small">(required to schedule)</span></label>
                    <input class="form-control" type="datetime-local" id="publish_at" name="publish_at" value="<?= e($publishAtLocal) ?>">
                    <?php if (isset($errors['publish_at'])): ?><p class="form-error"><?= e((string) $errors['publish_at']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label class="form-label" for="expires_at">Expires at <span class="muted small">(optional)</span></label>
                    <input class="form-control" type="datetime-local" id="expires_at" name="expires_at" value="<?= e($expiresAtLocal) ?>">
                    <?php if (isset($errors['expires_at'])): ?><p class="form-error"><?= e((string) $errors['expires_at']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label class="form-label" for="farm_id">Owning farm <span class="muted small">(optional)</span></label>
                    <select class="form-control" id="farm_id" name="farm_id">
                        <option value="">— None —</option>
                        <?php foreach ($farms as $farm): ?>
                            <option value="<?= (int) $farm['id'] ?>"<?= (int) $val('farm_id', 0) === (int) $farm['id'] ? ' selected' : '' ?>><?= e((string) $farm['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="check-row"><input type="checkbox" name="is_pinned" value="1"<?= $isPinned ? ' checked' : '' ?>> Pin to the top of the announcements list</label>
            </section>
        </aside>
    </div>

    <div class="form-actions glass-card" style="margin-top:1rem">
        <?php if ($isLive): ?>
            <button class="btn btn-gold" type="submit"><?= icon('check') ?> Save changes</button>
            <span class="muted small">Already <?= e($status) ?> — edits go live immediately.</span>
        <?php else: ?>
            <button class="btn btn-ghost" type="button" data-announcement-action="draft"><?= icon('edit') ?> Save draft</button>
            <button class="btn btn-gold" type="button" data-announcement-action="publish"><?= icon('send') ?> Publish now</button>
            <button class="btn btn-primary" type="button" data-announcement-action="schedule"><?= icon('clock') ?> Schedule</button>
            <span class="muted small">Publishing notifies the audience immediately.</span>
        <?php endif; ?>
    </div>
</form>
