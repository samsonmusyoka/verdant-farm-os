<?php
/**
 * Append-only audit log viewer.
 * Vars: $logs, $total, $page, $pages, $filters, $actions, $entities.
 */
$query = array_filter($filters, static fn($v) => $v !== '');
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Audit trail</p>
        <h1>Audit log</h1>
        <p class="subtitle">Append-only record of logins, edits, permission changes, exports, backups and impersonation. Database triggers block updates and deletes on this table.</p>
    </div>
    <div class="page-head-actions">
        <span class="badge neutral"><?= icon('history') ?> <?= fmt_num($total) ?> entries</span>
    </div>
</div>

<div class="glass-card">
    <form class="table-toolbar" method="get" action="<?= e(url('/admin/audit')) ?>">
        <div class="filters">
            <div class="search-box"><?= icon('search') ?><input class="form-control" type="search" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="Search entity, action or user…" aria-label="Search audit log"></div>
            <select name="action" data-auto-submit aria-label="Filter by action" style="width:auto">
                <option value="">All actions</option>
                <?php foreach ($actions as $action): ?><option value="<?= e((string) $action) ?>"<?= $filters['action'] === $action ? ' selected' : '' ?>><?= e(pretty_label((string) $action)) ?></option><?php endforeach; ?>
            </select>
            <select name="entity" data-auto-submit aria-label="Filter by entity" style="width:auto">
                <option value="">All entities</option>
                <?php foreach ($entities as $entity): ?><option value="<?= e((string) $entity) ?>"<?= $filters['entity'] === $entity ? ' selected' : '' ?>><?= e(pretty_label((string) $entity)) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Filter</button>
            <?php if ($query): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/audit')) ?>"><?= icon('refresh') ?> Reset</a><?php endif; ?>
        </div>
    </form>

    <?php if (!$logs): ?>
        <div class="empty-state"><?= icon('history') ?><strong>No audit entries match</strong><p>Clear the filters or try a different search term.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $old = $log['old_values'] ? json_decode((string) $log['old_values'], true) : null;
                        $new = $log['new_values'] ? json_decode((string) $log['new_values'], true) : null;
                        $summary = [];
                        if (is_array($new)) {
                            $keys = array_slice(array_keys($new), 0, 5);
                            foreach ($keys as $k) {
                                $v = $new[$k];
                                $summary[] = $k . '=' . (is_scalar($v) ? mb_strimwidth((string) $v, 0, 30, '…') : json_encode($v));
                            }
                        }
                        ?>
                        <tr>
                            <td><span class="cell-strong"><?= e(fmt_date($log['created_at'] ?? null, 'M j, Y')) ?></span><span class="cell-sub"><?= e(fmt_date($log['created_at'] ?? null, 'H:i:s')) ?></span></td>
                            <td><?= e((string) ($log['user_name'] ?? 'System')) ?></td>
                            <td><span class="badge <?= in_array((string) $log['action'], ['delete', 'deny'], true) ? 'bad' : (in_array((string) $log['action'], ['create', 'login'], true) ? 'ok' : 'neutral') ?>"><?= e(pretty_label((string) $log['action'])) ?></span></td>
                            <td><span class="cell-strong"><?= e(pretty_label((string) $log['entity_type'])) ?></span><?php if (!empty($log['entity_id'])): ?><span class="cell-sub">#<?= (int) $log['entity_id'] ?></span><?php endif; ?></td>
                            <td>
                                <?php if ($summary): ?>
                                    <span class="mono small" style="word-break:break-word"><?= e(implode(' · ', $summary)) ?></span>
                                <?php endif; ?>
                                <?php if (is_array($old) || is_array($new)): ?>
                                    <details style="margin-top:.2rem"><summary class="small muted" style="cursor:pointer">View JSON</summary>
                                        <pre class="mono small" style="white-space:pre-wrap;word-break:break-word;margin:.35rem 0 0;max-width:420px"><?= e(json_encode(['old' => $old, 'new' => $new], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '') ?></pre>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td class="mono small"><?= e((string) ($log['ip_address'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'total' => $total, 'baseUrl' => '/admin/audit', 'query' => $query]) ?>
    <?php endif; ?>
</div>
