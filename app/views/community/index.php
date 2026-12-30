<?php
/**
 * Community group chat.
 * Vars: $channels, $channel, $messages, $memberCount, $isModerator, $ban, $canPost.
 */
$activeId = $channel ? (int) $channel['id'] : 0;
$latestId = 0;
foreach ($messages as $m) {
    $latestId = max($latestId, (int) $m['id']);
}
$renderMessage = static function (array $m): string {
    $mine = !empty($m['mine']);
    return '<div class="chat-msg' . ($mine ? ' is-mine' : '') . '" data-msg-id="' . (int) $m['id'] . '">'
        . '<span class="avatar chat-avatar" aria-hidden="true">' . e((string) $m['initials']) . '</span>'
        . '<div class="chat-bubble">'
        . '<div class="chat-meta"><strong>' . e((string) $m['author']) . '</strong>'
        . (!empty($m['author_role']) ? '<span class="chat-role">' . e((string) $m['author_role']) . '</span>' : '')
        . '<time datetime="' . e((string) $m['created_at']) . '">' . e((string) $m['time_label']) . '</time></div>'
        . '<p class="chat-body">' . nl2br(e((string) $m['body'])) . '</p>'
        . '</div></div>';
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Community · Group chat</p>
        <h1>Farm community</h1>
        <p class="subtitle">Chat with everyone on the farm in real time. <?= fmt_num($memberCount) ?> active member(s). Messages refresh automatically every few seconds.</p>
    </div>
    <div class="page-head-actions">
        <?php if ($isModerator): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/community/manage')) ?>"><?= icon('shield') ?> Moderation</a><?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/dashboard')) ?>"><?= icon('back') ?> Dashboard</a>
    </div>
</div>

<?php if ($ban !== null): ?>
    <div class="alert alert--warning" style="margin-bottom:1rem">
        <?= icon('alert') ?> You are muted in the community chat<?= !empty($ban['expires_at']) ? ' until ' . e(fmt_date((string) $ban['expires_at'], 'M j, Y H:i')) : '' ?>.
        <?php if (!empty($ban['reason'])): ?> Reason: <?= e((string) $ban['reason']) ?>.<?php endif; ?>
        You can still read messages. Contact an administrator if you think this is a mistake.
    </div>
<?php endif; ?>

<?php if (!$channel): ?>
    <div class="glass-card">
        <div class="empty-state"><?= icon('users') ?><strong>No chat channels yet</strong><p>A community moderator needs to create the first channel from <a href="<?= e(url('/community/manage')) ?>">Community moderation</a>.</p></div>
    </div>
<?php else: ?>
    <div class="section-grid grid-2-1">
        <section class="glass-card chat-panel"
                 data-chat
                 data-channel-id="<?= $activeId ?>"
                 data-feed-url="/api/v1/community/messages"
                 data-post-url="/community/messages"
                 data-poll-ms="5000"
                 data-latest-id="<?= $latestId ?>"
                 data-can-post="<?= $canPost ? '1' : '0' ?>">
            <div class="chat-head">
                <div>
                    <h2 style="margin:0"># <?= e((string) $channel['name']) ?></h2>
                    <p class="muted small" style="margin:.15rem 0 0"><?= $channel['description'] ? e((string) $channel['description']) : 'Farm-wide group chat' ?></p>
                </div>
                <span class="badge neutral" data-chat-status>Live</span>
            </div>

            <div class="chat-feed" data-chat-feed aria-live="polite" aria-label="Chat messages">
                <?php if (!$messages): ?>
                    <div class="chat-empty" data-chat-empty><?= icon('users') ?><strong>No messages yet</strong><p>Be the first to say hello in #<?= e((string) $channel['name']) ?>.</p></div>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?><?= $renderMessage($m) ?><?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($canPost): ?>
                <form class="chat-composer" method="post" action="<?= e(url('/community/messages')) ?>" data-chat-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="channel_id" value="<?= $activeId ?>">
                    <label class="sr-only" for="chat_body">Write a message</label>
                    <textarea class="form-control" id="chat_body" name="body" rows="2" maxlength="<?= \App\Services\CommunityService::MAX_BODY ?>" placeholder="Write a message to #<?= e((string) $channel['name']) ?>…" required data-chat-input></textarea>
                    <div class="chat-composer-foot">
                        <span class="muted small"><span data-chat-count>0</span>/<?= \App\Services\CommunityService::MAX_BODY ?> · Enter to send, Shift+Enter for a new line</span>
                        <button class="btn btn-primary btn-sm" type="submit" data-chat-send data-no-loading><?= icon('send') ?> Send</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert--warning" style="margin-top:.8rem">Posting is disabled while you are muted. You can still follow the conversation.</div>
            <?php endif; ?>
        </section>

        <aside class="stack">
            <section class="glass-card">
                <div class="card-head"><div><h3>Channels</h3><p class="sub">Choose a conversation</p></div></div>
                <div class="chat-channels">
                    <?php foreach ($channels as $c): ?>
                        <a class="chat-channel<?= (int) $c['id'] === $activeId ? ' is-active' : '' ?>" href="<?= e(url('/community?channel=' . (int) $c['id'])) ?>">
                            <span>
                                <strong># <?= e((string) $c['name']) ?></strong>
                                <?php if (!empty($c['description'])): ?><small><?= e((string) $c['description']) ?></small><?php endif; ?>
                            </span>
                            <span class="badge neutral"><?= fmt_num((int) $c['message_count']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="glass-card">
                <div class="card-head"><div><h3>Community guidelines</h3><p class="sub">Keep the chat useful for everyone</p></div></div>
                <ul class="chat-rules">
                    <li>Be respectful and keep messages related to farm work.</li>
                    <li>Do not share passwords, bank details or personal data.</li>
                    <li>Use <a href="<?= e(url('/messages')) ?>">Messages</a> for private conversations.</li>
                    <li>Moderators can hide or delete messages and mute members who break the rules.</li>
                </ul>
            </section>
        </aside>
    </div>
<?php endif; ?>
