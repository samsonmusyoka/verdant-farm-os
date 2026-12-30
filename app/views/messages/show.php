<?php
/**
 * Message thread: root message + replies + reply form.
 * Vars: $root, $replies, $participants.
 */
$rootId = (int) $root['id'];
$audience = $root['message_type'] === 'group'
    ? 'Group' . (!empty($root['role_name']) ? ' · ' . $root['role_name'] : '') . (!empty($root['crew_name']) ? (!empty($root['role_name']) ? ' / ' : ' · ') . $root['crew_name'] : '')
    : 'Direct';
$myId = (int) (\App\Core\Auth::id() ?? 0);
?>
<div class="breadcrumbs">
    <a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span>
    <a href="<?= e(url('/messages')) ?>">Messages</a><span>/</span>
    <span>#<?= $rootId ?></span>
</div>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e($audience) ?> message</p>
        <h1><?= e((string) ($root['subject'] ?: 'Conversation')) ?></h1>
        <p class="subtitle">Started by <?= e((string) $root['sender_name']) ?> · <?= e(fmt_date($root['created_at'] ?? null, 'M j, Y H:i')) ?> · <?= count($participants) ?> participant(s)</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/messages')) ?>"><?= icon('back') ?> Inbox</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/messages/create')) ?>"><?= icon('plus') ?> New message</a>
    </div>
</div>

<div class="section-grid grid-2-1">
    <section class="glass-card">
        <div class="stack">
            <?php foreach (array_merge([$root], $replies) as $i => $msg): ?>
                <?php $mine = (int) $msg['sender_id'] === $myId; ?>
                <article class="message-bubble<?= $mine ? ' is-mine' : '' ?>">
                    <div class="message-meta">
                        <span class="avatar avatar--sm"><?= e(initials((string) $msg['sender_name'])) ?></span>
                        <strong><?= e((string) $msg['sender_name']) ?></strong>
                        <?php if ($i === 0): ?><span class="badge neutral">Original</span><?php endif; ?>
                        <span class="muted small"><?= e(fmt_date($msg['created_at'] ?? null, 'M j, Y H:i')) ?></span>
                    </div>
                    <div class="announcement-body" style="white-space:pre-wrap"><?= nl2br(e((string) $msg['body'])) ?></div>
                </article>
            <?php endforeach; ?>
        </div>

        <hr class="divider">

        <form method="post" action="<?= e(url('/messages/' . $rootId . '/reply')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label class="form-label" for="reply-body">Reply to this thread</label>
                <textarea class="form-control" id="reply-body" name="body" rows="4" maxlength="5000" required placeholder="Write a reply… Everyone in this thread will be notified."></textarea>
            </div>
            <div class="form-actions" style="margin-top:.7rem">
                <button class="btn btn-gold" type="submit"><?= icon('send') ?> Send reply</button>
            </div>
        </form>
    </section>

    <aside class="stack">
        <section class="glass-card">
            <div class="card-head"><div><h3>Participants</h3><p class="sub">People in this conversation</p></div></div>
            <ul class="fact-list">
                <?php foreach ($participants as $p): ?>
                    <li><span><span class="avatar avatar--sm" style="display:inline-flex;vertical-align:middle;margin-right:.4rem"><?= e(initials((string) $p['name'])) ?></span><?= e((string) $p['name']) ?></span><?php if ((int) $p['id'] === $rootId * 0 + $myId): ?><strong class="badge ok">You</strong><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section class="glass-card">
            <div class="card-head"><div><h3>Thread details</h3></div></div>
            <ul class="fact-list">
                <li><span>Type</span><strong><?= e($root['message_type'] === 'group' ? 'Group message' : 'Direct message') ?></strong></li>
                <?php if (!empty($root['role_name'])): ?><li><span>Role</span><strong><?= e((string) $root['role_name']) ?></strong></li><?php endif; ?>
                <?php if (!empty($root['crew_name'])): ?><li><span>Crew</span><strong><?= e((string) $root['crew_name']) ?></strong></li><?php endif; ?>
                <li><span>Started</span><strong><?= e(fmt_date($root['created_at'] ?? null, 'M j, Y H:i')) ?></strong></li>
                <li><span>Replies</span><strong><?= count($replies) ?></strong></li>
            </ul>
        </section>
    </aside>
</div>
