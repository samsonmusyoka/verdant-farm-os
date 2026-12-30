<?php
/**
 * Database backups stored under /storage/backups/.
 * Vars: $backups (list of ['filename','size_bytes','created_at','path']).
 */
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Backups</p>
        <h1>Database backups</h1>
        <p class="subtitle">Create on-demand SQL dumps of the full database and download them. Backups are written to <code>storage/backups/</code> and every backup action is recorded in the audit log.</p>
    </div>
    <div class="page-head-actions">
        <form method="post" action="<?= e(url('/admin/backup/create')) ?>" data-confirm="Create a new full database backup now?">
            <?= csrf_field() ?>
            <button class="btn btn-gold btn-sm" type="submit"><?= icon('database') ?> Create backup</button>
        </form>
    </div>
</div>

<div class="glass-card">
    <div class="table-toolbar">
        <span class="badge neutral"><?= icon('database') ?> <?= count($backups) ?> backup file(s)</span>
        <span class="muted small">Restore by importing a dump with <code>mysql farm_system &lt; backup.sql</code>.</span>
    </div>
    <?php if (!$backups): ?>
        <div class="empty-state"><?= icon('database') ?><strong>No backups yet</strong><p>Create your first backup to capture the schema and data — useful before upgrades, migrations or bulk edits.</p><form method="post" action="<?= e(url('/admin/backup/create')) ?>"><?= csrf_field() ?><button class="btn btn-gold btn-sm" type="submit"><?= icon('database') ?> Create backup</button></form></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>File</th><th>Created</th><th class="num">Size</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><span class="cell-strong mono"><?= e((string) $backup['filename']) ?></span></td>
                            <td><?= e(date('M j, Y H:i', (int) $backup['created_at'])) ?></td>
                            <td class="num"><?= e(fmt_bytes((int) $backup['size_bytes'])) ?></td>
                            <td class="actions">
                                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/backup/download') . '?' . http_build_query(['file' => (string) $backup['filename']])) ?>"><?= icon('download') ?> Download</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
