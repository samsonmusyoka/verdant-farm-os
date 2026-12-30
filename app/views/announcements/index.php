<?php
/**
 * Announcements list with read state and read receipts for publishers.
 * Vars: $announcements, $canCreate, $canPublish, $canDelete.
 */
$priorityClass = static fn(string $p): string => $p === 'urgent' ? 'bad' : ($p === 'important' ? 'warn' : 'neutral');
$audienceLabel = static function (array $a): string {
    $base = match ($a['audience_type'] ?? 'all') {
        'roles' => 'Selected roles',
        'farms' => 'Selected farms',
        'users' => 'Selected people',
        default => 'Everyone',
    };
    return $base;
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Overview · Communications</p>
        <h1>Announcements</h1>
        <p class="subtitle">Farm-wide notices, from routine reminders to urgent alerts. Urgent unread announcements trigger a toast and in-app notification for their audience.</p>
    </div>
    <div class="page-head-actions">
        <?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/announcements/create')) ?>"><?= icon('plus') ?> New announcement</a><?php endif; ?>
    </div>
</div>

<?php if (!$announcements): ?>
    <div class="glass-card">
        <div class="empty-state"><?= icon('megaphone') ?><strong>No announcements yet</strong><p>Important updates, safety notices and schedule changes will appear here. <?= $canCreate ? 'Create the first announcement to reach your team.' : 'You will be notified when something is published for you.' ?></p><?php if ($canCreate): ?><a class="btn btn-gold btn-sm" href="<?= e(url('/announcements/create')) ?>"><?= icon('plus') ?> New announcement</a><?php endif; ?></div>
    </div>
<?php else: ?>
    <div class="stack">
        <?php foreach ($announcements as $ann): ?>
            <?php
            $id = (int) $ann['id'];
            $isUnread = empty($ann['is_read']) && $ann['status'] === 'published';
            $stats = $ann['stats'] ?? null;
            ?>
            <article class="glass-card announcement-item <?= $isUnread ? 'is-unread' : '' ?>" data-announcement-id="<?= $id ?>">
                <div class="announcement-meta">
                    <span class="badge <?= $priorityClass((string) $ann['priority']) ?>"><?= e(ucfirst((string) $ann['priority'])) ?></span>
                    <span class="badge <?= status_class((string) $ann['status']) ?>"><?= e(ucfirst((string) $ann['status'])) ?></span>
                    <?php if ((int) $ann['is_pinned'] === 1): ?><span class="badge warn"><?= icon('pin') ?> Pinned</span><?php endif; ?>
                    <?php if ($isUnread): ?><span class="badge ok">Unread</span><?php endif; ?>
                    <span class="muted small"><?= icon('clock') ?> <?= e(fmt_date($ann['publish_at'] ?? $ann['created_at'], 'M j, Y H:i')) ?></span>
                    <span class="muted small">Audience: <?= e($audienceLabel($ann)) ?></span>
                </div>
                <h2 style="margin:.45rem 0 .35rem;font-size:1.15rem"><a href="<?= e(url('/announcements/' . $id)) ?>"><?= e((string) $ann['title']) ?></a></h2>
                <p class="announcement-body"><?= e(mb_strimwidth(trim(strip_tags((string) $ann['body'])), 0, 260, '…')) ?></p>
                <div class="flex items-center justify-between wrap gap-1" style="margin-top:.8rem">
                    <span class="muted small">By <?= e((string) ($ann['author_name'] ?? 'System')) ?></span>
                    <span class="cell-actions">
                        <?php if ($isUnread): ?>
                            <form method="post" action="<?= e(url('/announcements/' . $id . '/read')) ?>" data-ajax data-ajax-reload>
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit"><?= icon('check') ?> Mark read</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/announcements/' . $id)) ?>"><?= icon('eye') ?> Read</a>
                        <?php if ($canCreate): ?><a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/announcements/' . $id . '/edit')) ?>" title="Edit" aria-label="Edit announcement"><?= icon('edit') ?></a><?php endif; ?>
                        <?php if ($canDelete): ?>
                            <form method="post" action="<?= e(url('/announcements/' . $id . '/delete')) ?>" data-confirm="Delete this announcement and all read receipts?">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-icon btn-sm" type="submit" title="Delete" aria-label="Delete announcement"><?= icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($stats !== null): ?>
                    <div class="divider" style="margin:.7rem 0"></div>
                    <div class="flex items-center gap-1 wrap">
                        <span class="badge neutral"><?= icon('eye') ?> Read by <?= (int) $stats['read'] ?> of <?= (int) $stats['total'] ?></span>
                        <div class="kpi-bar" style="flex:1;min-width:120px;max-width:260px;margin:0"><span style="width:<?= $stats['total'] > 0 ? e(number_format(($stats['read'] / $stats['total']) * 100, 1, '.', '')) : '0' ?>%"></span></div>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
