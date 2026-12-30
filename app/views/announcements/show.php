<?php
/**
 * Announcement detail with read receipts.
 * Vars: $announcement, $stats, $canPublish, $canCreate, $canDelete.
 */
$id = (int) $announcement['id'];
$priorityClass = static fn(string $p): string => $p === 'urgent' ? 'bad' : ($p === 'important' ? 'warn' : 'neutral');
$audience = match ($announcement['audience_type'] ?? 'all') {
    'roles' => 'Selected roles',
    'farms' => 'Selected farms',
    'users' => 'Selected people',
    default => 'Everyone',
};
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/announcements')) ?>">Announcements</a><span>/</span>
    <span>#<?= $id ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow">Announcement · <?= e($audience) ?></p>
        <h1><?= e((string) $announcement['title']) ?></h1>
        <p class="subtitle">
            <span class="badge <?= $priorityClass((string) $announcement['priority']) ?>"><?= e(ucfirst((string) $announcement['priority'])) ?></span>
            <span class="badge <?= status_class((string) $announcement['status']) ?>"><?= e(ucfirst((string) $announcement['status'])) ?></span>
            <?php if ((int) $announcement['is_pinned'] === 1): ?><span class="badge warn"><?= icon('pin') ?> Pinned</span><?php endif; ?>
            <span class="muted small">By <?= e((string) ($announcement['author_name'] ?? 'System')) ?> · <?= e(fmt_date($announcement['created_at'] ?? null, 'M j, Y H:i')) ?></span>
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/announcements')) ?>"><?= icon('back') ?> All announcements</a>
        <?php if ($canCreate): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/announcements/' . $id . '/edit')) ?>"><?= icon('edit') ?> Edit</a><?php endif; ?>
        <?php if ($canPublish && in_array($announcement['status'], ['draft', 'scheduled'], true)): ?>
            <form method="post" action="<?= e(url('/announcements/' . $id . '/publish')) ?>" data-confirm="Publish this announcement now and notify its audience?">
                <?= csrf_field() ?>
                <button class="btn btn-gold btn-sm" type="submit"><?= icon('send') ?> Publish now</button>
            </form>
        <?php endif; ?>
        <?php if ($canDelete): ?>
            <form method="post" action="<?= e(url('/announcements/' . $id . '/delete')) ?>" data-confirm="Delete this announcement and all read receipts?">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="section-grid grid-2-1">
    <article class="glass-card">
        <div class="card-head">
            <div><h3>Message</h3><p class="sub">
                <?php if (!empty($announcement['publish_at'])): ?>Publish at <?= e(fmt_date($announcement['publish_at'], 'M j, Y H:i')) ?><?php endif; ?>
                <?php if (!empty($announcement['expires_at'])): ?> · Expires <?= e(fmt_date($announcement['expires_at'], 'M j, Y H:i')) ?><?php endif; ?>
            </p></div>
        </div>
        <div class="announcement-body" style="white-space:pre-wrap"><?= nl2br(e(strip_tags((string) $announcement['body']))) ?></div>
        <?php if (!empty($announcement['attachment_path'])): ?>
            <hr class="divider">
            <a class="btn btn-ghost btn-sm" href="<?= e(url((string) $announcement['attachment_path'])) ?>" target="_blank" rel="noopener"><?= icon('download') ?> <?= e(basename((string) $announcement['attachment_path'])) ?></a>
        <?php endif; ?>
        <hr class="divider">
        <ul class="fact-list">
            <li><span>Audience</span><strong><?= e($audience) ?></strong></li>
            <li><span>Status</span><strong><?= e(ucfirst((string) $announcement['status'])) ?></strong></li>
            <li><span>Last updated</span><strong><?= e(fmt_date($announcement['updated_at'] ?? null, 'M j, Y H:i')) ?></strong></li>
        </ul>
    </article>

    <aside class="stack">
        <?php if ($stats !== null): ?>
            <section class="glass-card">
                <div class="card-head">
                    <div><h3>Read receipts</h3><p class="sub"><?= (int) $stats['read'] ?> of <?= (int) $stats['total'] ?> recipients have opened this</p></div>
                    <span class="badge <?= $stats['total'] > 0 && $stats['read'] >= $stats['total'] ? 'ok' : 'warn' ?>"><?= $stats['total'] > 0 ? e(number_format(($stats['read'] / $stats['total']) * 100, 0)) : '0' ?>%</span>
                </div>
                <div class="kpi-bar" style="height:7px;margin-bottom:.9rem"><span style="width:<?= $stats['total'] > 0 ? e(number_format(($stats['read'] / $stats['total']) * 100, 1, '.', '')) : '0' ?>%"></span></div>
                <?php if (!$stats['readers']): ?>
                    <p class="muted small">No recipients matched this audience yet.</p>
                <?php else: ?>
                    <div class="table-wrap" style="max-height:360px;overflow:auto">
                        <table class="data">
                            <thead><tr><th>Recipient</th><th>Read at</th></tr></thead>
                            <tbody>
                                <?php foreach ($stats['readers'] as $reader): ?>
                                    <tr>
                                        <td><span class="cell-strong"><?= e((string) $reader['name']) ?></span><span class="cell-sub"><?= e((string) $reader['role_name']) ?></span></td>
                                        <td><?php if (!empty($reader['read_at'])): ?><span class="badge ok"><?= e(fmt_date($reader['read_at'], 'M j, H:i')) ?></span><?php else: ?><span class="badge neutral">Unread</span><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="glass-card">
                <div class="card-head"><div><h3>Receipt</h3></div></div>
                <p class="muted small" style="margin:0">You opened this announcement on <?= e(fmt_date($announcement['updated_at'] ?? date('Y-m-d H:i:s'), 'M j, Y H:i')) ?>. Your read receipt has been recorded.</p>
            </section>
        <?php endif; ?>
    </aside>
</div>
