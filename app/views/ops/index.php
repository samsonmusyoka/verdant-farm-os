<?php
/**
 * Generic Ops list screen (search, sort, pagination, bulk actions, export).
 * Vars: $table, $def, $result, $statusOptions, $canCreate, $canUpdate, $canDelete.
 */
$base = '/admin/ops/' . $table;
$columns = $def['list'] ?? [];
$rows = $result['rows'];
$query = $_GET;
unset($query['page']);
$sortLink = static function (string $col) use ($base, $query, $result): string {
    $q = array_merge($query, ['sort' => $col, 'dir' => ($result['sort'] === $col && $result['dir'] === 'asc') ? 'desc' : 'asc']);
    return url($base) . '?' . http_build_query($q);
};
$icon ??= 'database';
$group ??= $def['group'] ?? 'Data';
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/admin/data')) ?>">Data manager</a><span>/</span>
    <span><?= e($def['label']) ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e($group) ?> · Ops engine</p>
        <h1><?= e($def['label']) ?></h1>
        <p class="subtitle">Browse, search, inline-edit, bulk-update or export <strong><?= e(strtolower((string) $def['label'])) ?></strong>. Every change is validated on the server and written to the audit log.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/data')) ?>"><?= icon('database') ?> All tables</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url($base . '/export') . '?' . http_build_query($_GET)) ?>"><?= icon('download') ?> Export CSV</a>
        <?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url($base . '/create')) ?>"><?= icon('plus') ?> New <?= e(strtolower((string) $def['singular'])) ?></a><?php endif; ?>
    </div>
</div>

<div class="glass-card">
    <div class="table-toolbar">
        <form class="filters" method="get" action="<?= e(url($base)) ?>">
            <input type="hidden" name="sort" value="<?= e($result['sort']) ?>">
            <input type="hidden" name="dir" value="<?= e($result['dir']) ?>">
            <div class="search-box">
                <?= icon('search') ?>
                <input class="form-control" type="search" name="q" value="<?= e($result['search']) ?>" placeholder="Search <?= e(strtolower((string) $def['label'])) ?>…" aria-label="Search">
            </div>
            <select name="per_page" data-auto-submit aria-label="Rows per page" style="width:auto;min-width:110px">
                <?php foreach ([10, 15, 25, 50, 100] as $pp): ?>
                    <option value="<?= $pp ?>"<?= (int) $result['per_page'] === $pp ? ' selected' : '' ?>><?= $pp ?> / page</option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Search</button>
            <?php if ($result['search'] !== '' || !empty($_GET['sort'])): ?><a class="btn btn-ghost btn-sm" href="<?= e(url($base)) ?>"><?= icon('refresh') ?> Reset</a><?php endif; ?>
        </form>
        <span class="badge neutral"><?= fmt_num($result['total']) ?> record(s)</span>
    </div>

    <?php if ($canUpdate || $canDelete): ?>
        <form method="post" action="<?= e(url($base . '/bulk')) ?>" data-bulk-form data-confirm="Apply this bulk action to the selected records?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="" data-bulk-action-input>
            <input type="hidden" name="ids" value="" data-bulk-ids>
            <div class="bulk-bar" data-bulk-bar hidden>
                <strong><span data-bulk-count>0</span> selected</strong>
                <?php if ($statusOptions): ?>
                    <select name="status" aria-label="New status" style="width:auto;min-width:150px;min-height:34px;padding:.3rem .6rem">
                        <?php foreach ($statusOptions as $val => $label): ?><option value="<?= e((string) $val) ?>"><?= e((string) $label) ?></option><?php endforeach; ?>
                    </select>
                    <?php if ($canUpdate): ?><button class="btn btn-ghost btn-sm" type="button" data-bulk-action="status"><?= icon('check') ?> Change status</button><?php endif; ?>
                <?php endif; ?>
                <?php if ($canDelete): ?><button class="btn btn-danger btn-sm" type="button" data-bulk-action="delete"><?= icon('trash') ?> Delete selected</button><?php endif; ?>
            </div>
        </form>
    <?php endif; ?>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <?= icon('database') ?>
            <strong>No <?= e(strtolower((string) $def['label'])) ?> found</strong>
            <p><?= $result['search'] !== '' ? 'Nothing matches “' . e($result['search']) . '”. Try a different search or reset the filters.' : 'There are no records in this table yet.' ?></p>
            <?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url($base . '/create')) ?>"><?= icon('plus') ?> Create the first one</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <?php if ($canUpdate || $canDelete): ?><th class="table-check"><input type="checkbox" data-check-all aria-label="Select all rows"></th><?php endif; ?>
                        <?php foreach ($columns as $col): ?>
                            <?php $meta = $def['fields'][$col] ?? ['label' => pretty_label($col)]; ?>
                            <th>
                                <a href="<?= e($sortLink($col)) ?>"><?= e((string) $meta['label']) ?>
                                    <?php if ($result['sort'] === $col): ?><span aria-hidden="true"><?= $result['dir'] === 'asc' ? '▲' : '▼' ?></span><?php endif; ?>
                                </a>
                            </th>
                        <?php endforeach; ?>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $id = (int) $row['id']; ?>
                        <tr>
                            <?php if ($canUpdate || $canDelete): ?><td><input type="checkbox" data-row-check value="<?= $id ?>" aria-label="Select row <?= $id ?>"></td><?php endif; ?>
                            <?php foreach ($columns as $col): ?>
                                <?php
                                $meta = $def['fields'][$col] ?? ['label' => pretty_label($col)];
                                $type = $meta['type'] ?? 'text';
                                $display = $row['_display'][$col] ?? $row[$col] ?? '';
                                $isStatus = $col === 'status' || ($type === 'checkbox');
                                ?>
                                <td data-label="<?= e((string) $meta['label']) ?>">
                                    <?php if ($isStatus): ?>
                                        <span class="badge <?= $type === 'checkbox' ? ((int) $row[$col] === 1 ? 'ok' : 'neutral') : status_class((string) $row[$col]) ?>"><?= e((string) $display) ?></span>
                                    <?php elseif (in_array($col, ['name', 'title', 'code', 'sku', 'lot_number', 'so_number', 'po_number', 'tag_number'], true)): ?>
                                        <span class="cell-strong"><?= e((string) $display) ?></span>
                                    <?php elseif ($type === 'decimal' && !in_array($col, ['latitude', 'longitude', 'plant_count'], true)): ?>
                                        <span class="mono-cell"><?= e(is_numeric($row[$col]) ? fmt_num((float) $row[$col], 2) : (string) $display) ?></span>
                                    <?php else: ?>
                                        <?= e((string) ($display === '' || $display === null ? '—' : $display)) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="actions">
                                <span class="cell-actions">
                                    <?php if ($canUpdate): ?>
                                        <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url($base . '/' . $id . '/edit')) ?>" title="Edit" aria-label="Edit record <?= $id ?>"><?= icon('edit') ?></a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="post" action="<?= e(url($base . '/' . $id . '/delete')) ?>" data-confirm="Delete this <?= e(strtolower((string) $def['singular'])) ?>? This cannot be undone.">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete" aria-label="Delete record <?= $id ?>"><?= icon('trash') ?></button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'total' => $result['total'], 'baseUrl' => $base, 'query' => array_merge($query, ['sort' => $result['sort'], 'dir' => $result['dir'], 'per_page' => $result['per_page']])]) ?>
    <?php endif; ?>
</div>
