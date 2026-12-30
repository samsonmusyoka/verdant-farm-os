<?php
/**
 * Messages inbox: direct and group threads.
 * Vars: $threads.
 */
$typeLabel = static fn(string $t): string => $t === 'group' ? 'Group' : 'Direct';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Overview · Team inbox</p>
        <h1>Messages</h1>
        <p class="subtitle">Direct conversations and role or crew group messages. Replies notify every participant in the thread.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-gold btn-sm" href="<?= e(url('/messages/create')) ?>"><?= icon('plus') ?> New message</a>
    </div>
</div>

<div class="glass-card">
    <?php if (!$threads): ?>
        <div class="empty-state"><?= icon('mail') ?><strong>No conversations yet</strong><p>Start a direct message with a colleague, or send a group message to a role or crew.</p><a class="btn btn-gold btn-sm" href="<?= e(url('/messages/create')) ?>"><?= icon('plus') ?> New message</a></div>
    <?php else: ?>
        <div class="thread-list">
            <?php foreach ($threads as $thread): ?>
                <?php $id = (int) $thread['id']; $unread = (int) ($thread['unread_for_me'] ?? 0); $replies = (int) ($thread['reply_count'] ?? 0); ?>
                <a class="thread-item<?= $unread > 0 ? ' is-unread' : '' ?>" href="<?= e(url('/messages/' . $id)) ?>">
                    <span class="avatar"><?= e(initials((string) $thread['sender_name'])) ?></span>
                    <span class="thread-content">
                        <span class="thread-meta">
                            <strong><?= e((string) ($thread['subject'] ?: 'Direct message')) ?></strong>
                            <span class="badge neutral"><?= e($typeLabel((string) $thread['message_type'])) ?></span>
                            <?php if ($unread > 0): ?><span class="badge ok">New</span><?php endif; ?>
                        </span>
                        <span class="muted small">From <?= e((string) $thread['sender_name']) ?> · <?= e(mb_strimwidth(trim((string) $thread['body']), 0, 110, '…')) ?></span>
                    </span>
                    <span class="thread-side">
                        <span class="muted small"><?= e(fmt_date($thread['updated_at'] ?? $thread['created_at'], 'M j, H:i')) ?></span>
                        <?php if ($replies > 0): ?><span class="badge neutral"><?= $replies ?> repl<?= $replies === 1 ? 'y' : 'ies' ?></span><?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
