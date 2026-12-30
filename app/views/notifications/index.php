<?php
/**
 * Notification centre: all notifications for the signed-in user.
 * Vars: $notifications.
 */
$unread = count(array_filter($notifications, static fn(array $n): bool => (int) $n['is_read'] === 0));
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Overview · Notifications</p>
        <h1>Notifications</h1>
        <p class="subtitle">Assignments, harvest readiness, low stock, overdue tasks, announcements, purchase orders and payment reminders — all in one place.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/settings/notifications')) ?>"><?= icon('sliders') ?> Preferences</a>
        <?php if ($unread > 0): ?>
            <form method="post" action="<?= e(url('/notifications/read-all')) ?>" data-ajax data-ajax-reload>
                <?= csrf_field() ?>
                <button class="btn btn-gold btn-sm" type="submit"><?= icon('check') ?> Mark all read</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="glass-card">
    <div class="table-toolbar">
        <span class="badge <?= $unread > 0 ? 'warn' : 'neutral' ?>"><?= icon('bell') ?> <?= $unread ?> unread of <?= count($notifications) ?></span>
    </div>
    <?php if (!$notifications): ?>
        <div class="empty-state"><?= icon('bell') ?><strong>You're all caught up</strong><p>Notifications appear when tasks are assigned, harvests are ready, stock is low, tasks go overdue, announcements are published or finance events need attention.</p></div>
    <?php else: ?>
        <div class="notif-list" style="max-height:none">
            <?php foreach ($notifications as $n): ?>
                <?php $isUnread = (int) $n['is_read'] === 0; ?>
                <article class="notif-item<?= $isUnread ? ' is-unread' : '' ?>">
                    <span class="notif-dot" aria-hidden="true"></span>
                    <div class="notif-body">
                        <strong><?= e((string) $n['title']) ?></strong>
                        <?php if (!empty($n['body'])): ?><p><?= e((string) $n['body']) ?></p><?php endif; ?>
                        <small>
                            <span class="badge neutral"><?= e(pretty_label((string) $n['type'])) ?></span>
                            <?= e(fmt_date($n['created_at'] ?? null, 'M j, Y H:i')) ?>
                            <?php if (!$isUnread && !empty($n['read_at'])): ?> · read <?= e(fmt_date($n['read_at'], 'M j, H:i')) ?><?php endif; ?>
                        </small>
                    </div>
                    <div class="notif-mark">
                        <?php if (!empty($n['link'])): ?><a class="btn btn-ghost btn-sm" href="<?= e(url((string) $n['link'])) ?>"><?= icon('arrow') ?> Open</a><?php endif; ?>
                        <?php if ($isUnread): ?>
                            <form method="post" action="<?= e(url('/notifications/' . (int) $n['id'] . '/read')) ?>" data-ajax data-ajax-reload>
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-sm" type="submit"><?= icon('check') ?> Mark read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
