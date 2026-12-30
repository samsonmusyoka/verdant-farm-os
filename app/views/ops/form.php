<?php
/**
 * Generic Ops create/edit form generated from config/ops.php metadata.
 * Vars: $table, $def, $fields, $row, $mode ('create'|'edit'), $errors.
 */
$base = '/admin/ops/' . $table;
$action = $mode === 'create' ? url($base) : url($base . '/' . (int) $row['id']);
$value = static function (string $name, mixed $default = '') use ($row): mixed {
    $old = old($name, '__MISSING__');
    if ($old !== '__MISSING__') {
        return $old;
    }
    return $row[$name] ?? $default;
};
$errors = $errors ?? [];
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/data')) ?>">Data manager</a><span>/</span>
    <a href="<?= e(url($base)) ?>"><?= e($def['label']) ?></a><span>/</span>
    <span><?= e($mode === 'create' ? 'New' : 'Edit') ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e($def['group'] ?? 'Data') ?> · <?= e($def['label']) ?></p>
        <h1><?= $mode === 'create' ? 'New ' . e(strtolower((string) $def['singular'])) : 'Edit ' . e(strtolower((string) $def['singular'])) ?></h1>
        <p class="subtitle">Fields are generated from the table metadata in <code>config/ops.php</code>. Required fields are marked with <span class="req">*</span>.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url($base)) ?>"><?= icon('back') ?> Back to <?= e(strtolower((string) $def['label'])) ?></a>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert--error" role="alert"><strong>Please correct the highlighted fields.</strong></div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="glass-card" data-dirty-check novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <?php foreach ($fields as $name => $meta): ?>
            <?php
            $type = $meta['type'] ?? 'text';
            $rules = (string) ($meta['rules'] ?? '');
            $required = str_contains($rules, 'required');
            $id = 'field-' . $name;
            $current = $value((string) $name);
            $error = $errors[$name] ?? '';
            $full = in_array($type, ['textarea'], true) || in_array($name, ['notes', 'description', 'instructions'], true);
            ?>
            <div class="field<?= $full ? ' field--full' : '' ?>">
                <label class="form-label" for="<?= e($id) ?>"><?= e((string) ($meta['label'] ?? pretty_label((string) $name))) ?><?php if ($required): ?> <span class="req" aria-label="required">*</span><?php endif; ?></label>
                <?php if ($type === 'textarea'): ?>
                    <textarea class="form-control<?= $error ? ' is-invalid' : '' ?>" id="<?= e($id) ?>" name="<?= e((string) $name) ?>" rows="4"<?= $required ? ' required' : '' ?>><?= e((string) $current) ?></textarea>
                <?php elseif ($type === 'select'): ?>
                    <select class="form-control<?= $error ? ' is-invalid' : '' ?>" id="<?= e($id) ?>" name="<?= e((string) $name) ?>"<?= $required ? ' required' : '' ?>>
                        <?php if (!$required): ?><option value="">— None —</option><?php endif; ?>
                        <?php foreach (($meta['options'] ?? []) as $optVal => $optLabel): ?>
                            <option value="<?= e((string) $optVal) ?>"<?= (string) $current === (string) $optVal ? ' selected' : '' ?>><?= e((string) $optLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($type === 'fk'): ?>
                    <select class="form-control<?= $error ? ' is-invalid' : '' ?>" id="<?= e($id) ?>" name="<?= e((string) $name) ?>"<?= $required ? ' required' : '' ?>>
                        <option value="">— Select <?= e(strtolower((string) ($meta['label'] ?? $name))) ?> —</option>
                        <?php foreach (($meta['options'] ?? []) as $optVal => $optLabel): ?>
                            <option value="<?= e((string) $optVal) ?>"<?= (string) $current === (string) $optVal ? ' selected' : '' ?>><?= e((string) $optLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($meta['options'])): ?><p class="form-hint">No selectable options are available in your farms. Create the related record first.</p><?php endif; ?>
                <?php elseif ($type === 'checkbox'): ?>
                    <label class="check-row" for="<?= e($id) ?>">
                        <input type="checkbox" id="<?= e($id) ?>" name="<?= e((string) $name) ?>" value="1"<?= ((int) $current === 1) ? ' checked' : '' ?>>
                        <span><?= e((string) ($meta['label'] ?? pretty_label((string) $name))) ?> enabled</span>
                    </label>
                <?php else: ?>
                    <?php
                    $inputType = match ($type) { 'date' => 'date', 'number' => 'number', 'decimal' => 'number', default => 'text' };
                    $step = $type === 'decimal' ? ' step="0.01"' : ($type === 'number' ? ' step="1"' : '');
                    ?>
                    <input class="form-control<?= $error ? ' is-invalid' : '' ?>" type="<?= e($inputType) ?>" id="<?= e($id) ?>" name="<?= e((string) $name) ?>" value="<?= e((string) $current) ?>"<?= $step ?><?= $required ? ' required' : '' ?>>
                <?php endif; ?>
                <p class="form-error" data-error-for="<?= e((string) $name) ?>"><?= e((string) $error) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= icon('check') ?> <?= $mode === 'create' ? 'Create' : 'Save changes' ?></button>
        <a class="btn btn-ghost" href="<?= e(url($base)) ?>">Cancel</a>
        <?php if ($mode === 'edit'): ?>
            <span class="muted small" style="margin-left:auto">ID #<?= (int) $row['id'] ?> · created <?= e(fmt_date($row['created_at'] ?? null, 'M j, Y H:i')) ?></span>
        <?php endif; ?>
    </div>
</form>
