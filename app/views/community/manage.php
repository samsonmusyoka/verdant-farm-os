<?php
/**
 * Community moderation dashboard (community.manage): messages, channels, member mutes.
 * Vars: $channels, $messages, $members, $stats, $filters.
 */
$filters = $filters ?? ['channel' => 0, 'view' => 'all'];
$channelId = (int) $filters['channel'];
$view = (string) $filters['view'];
$now = date('Y-m-d H:i:s');
$tabUrl = static function (string $tabView, int $ch = 0) use ($channelId): string {
    $q = ['view' => $tabView];
    if ($ch > 0) {
        $q['channel'] = $ch;
    } elseif ($channelId > 0) {
        $q['channel'] = $channelId;
    }
    return url('/community/manage') . '?' . http_build_query($q);
};
$tabs = ['all' => 'All messages', 'visible' => 'Visible', 'hidden' => 'Hidden'];
$banOptions = [0 => 'Until unmuted', 1 => '1 day', 7 => '7 days', 30 => '30 days'];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Community · Moderation</p>
        <h1>Community moderation</h1>
        <p class="subtitle">Moderator tools for the farm group chat: hide or restore messages, delete posts permanently, manage channels and mute members.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/community')) ?>"><?= icon('users') ?> Open chat</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/dashboard')) ?>"><?= icon('back') ?> Dashboard</a>
    </div>
</div>

<div class="glass-card" style="margin-bottom:1rem">
    <div class="flex gap-2 items-center wrap">
        <span class="badge neutral">Messages · <?= fmt_num($stats['messages']) ?></span>
        <span class="badge ok">Visible · <?= fmt_num($stats['messages'] - $stats['hidden']) ?></span>
        <span class="badge bad">Hidden · <?= fmt_num($stats['hidden']) ?></span>
        <span class="badge neutral">Channels · <?= fmt_num($stats['channels']) ?></span>
        <span class="badge warn">Muted members · <?= fmt_num($stats['muted']) ?></span>
        <span class="muted small" style="margin-left:auto">Moderators can hide messages (restorable) or delete them permanently. Every action is written to the audit log.</span>
    </div>
</div>

<div class="section-grid grid-2-1">
    <section class="glass-card">
        <div class="card-head">
            <div><h3>Messages</h3><p class="sub">Latest 100 messages across channels</p></div>
            <form method="get" action="<?= e(url('/community/manage')) ?>" class="inline-form">
                <input type="hidden" name="view" value="<?= e($view) ?>">
                <label class="sr-only" for="mod_channel">Filter by channel</label>
                <select class="form-control" id="mod_channel" name="channel" data-auto-submit style="width:auto">
                    <option value="0">All channels</option>
                    <?php foreach ($channels as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $channelId === (int) $c['id'] ? ' selected' : '' ?>><?= e((string) $c['name']) ?></option><?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="flex gap-2 items-center wrap" style="margin-bottom:.8rem">
            <?php foreach ($tabs as $tabKey => $tabLabel): ?>
                <a class="badge <?= $view === $tabKey ? 'ok' : 'neutral' ?>" style="text-decoration:none" href="<?= e($tabUrl($tabKey)) ?>"><?= e($tabLabel) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if (!$messages): ?>
            <div class="empty-state"><?= icon('users') ?><strong>No messages to moderate</strong><p>Try another channel or filter. New community posts will show up here.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Message</th><th>Channel</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($messages as $m): ?>
                            <?php $hidden = (int) $m['is_hidden'] === 1; ?>
                            <tr>
                                <td style="max-width:340px">
                                    <span class="cell-strong"><?= e((string) $m['author_name']) ?><?= !empty($m['author_role']) ? ' · ' . e((string) $m['author_role']) : '' ?></span>
                                    <span class="cell-sub"><?= e(fmt_date((string) $m['created_at'], 'M j, Y H:i')) ?> · #<?= (int) $m['id'] ?></span>
                                    <p style="margin:.35rem 0 0;white-space:pre-wrap;<?= $hidden ? 'opacity:.6' : '' ?>"><?= e((string) $m['body']) ?></p>
                                </td>
                                <td><?= e((string) $m['channel_name']) ?></td>
                                <td>
                                    <?php if ($hidden): ?>
                                        <span class="badge bad">Hidden</span>
                                        <span class="cell-sub"><?= e((string) ($m['hidden_reason'] ?: 'No reason recorded')) ?></span>
                                        <span class="cell-sub"><?= !empty($m['hidden_by_name']) ? 'By ' . e((string) $m['hidden_by_name']) . ' · ' : '' ?><?= e(fmt_date($m['hidden_at'] ?? null, 'M j, H:i')) ?></span>
                                    <?php else: ?>
                                        <span class="badge ok">Visible</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <span class="cell-actions">
                                        <?php if ($hidden): ?>
                                            <form method="post" action="<?= e(url('/community/messages/' . (int) $m['id'] . '/moderate')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="restore">
                                                <button class="btn btn-ghost btn-sm" type="submit">Restore</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" action="<?= e(url('/community/messages/' . (int) $m['id'] . '/moderate')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="hide">
                                                <input class="form-control" type="text" name="reason" maxlength="255" placeholder="Reason (optional)" aria-label="Reason for hiding message <?= (int) $m['id'] ?>" style="width:130px;min-height:32px;padding:.3rem .5rem;font-size:.78rem">
                                                <button class="btn btn-ghost btn-sm" type="submit">Hide</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="<?= e(url('/community/messages/' . (int) $m['id'] . '/moderate')) ?>" data-confirm="Delete this message permanently? This cannot be undone.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?></button>
                                        </form>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <aside class="stack">
        <section class="glass-card">
            <div class="card-head"><div><h3>Channels</h3><p class="sub">Rename, reorder or remove channels</p></div></div>
            <div class="stack" style="gap:.75rem">
                <?php foreach ($channels as $c): ?>
                    <details class="repeater-item">
                        <summary style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:.5rem">
                            <strong># <?= e((string) $c['name']) ?></strong>
                            <span class="badge neutral"><?= fmt_num((int) $c['message_count']) ?> msg</span>
                        </summary>
                        <form method="post" action="<?= e(url('/community/channels/' . (int) $c['id'])) ?>" class="mt-2">
                            <?= csrf_field() ?>
                            <div class="field"><label class="form-label" for="ch_name_<?= (int) $c['id'] ?>">Name</label><input class="form-control" id="ch_name_<?= (int) $c['id'] ?>" type="text" name="name" maxlength="80" required value="<?= e((string) $c['name']) ?>"></div>
                            <div class="field" style="margin-top:.5rem"><label class="form-label" for="ch_desc_<?= (int) $c['id'] ?>">Description</label><input class="form-control" id="ch_desc_<?= (int) $c['id'] ?>" type="text" name="description" maxlength="255" value="<?= e((string) ($c['description'] ?? '')) ?>"></div>
                            <div class="field" style="margin-top:.5rem"><label class="form-label" for="ch_sort_<?= (int) $c['id'] ?>">Sort order</label><input class="form-control" id="ch_sort_<?= (int) $c['id'] ?>" type="number" name="sort_order" value="<?= (int) $c['sort_order'] ?>" min="0" max="999"></div>
                            <div class="flex gap-2 items-center wrap" style="margin-top:.6rem">
                                <button class="btn btn-primary btn-sm" type="submit">Save channel</button>
                            </div>
                        </form>
                        <?php if (count($channels) > 1): ?>
                            <form method="post" action="<?= e(url('/community/channels/' . (int) $c['id'] . '/delete')) ?>" style="margin-top:.5rem" data-confirm="Delete channel “<?= e((string) $c['name']) ?>” and ALL of its messages? This cannot be undone.">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> Delete channel &amp; messages</button>
                            </form>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
            <hr class="divider">
            <form method="post" action="<?= e(url('/community/channels')) ?>">
                <?= csrf_field() ?>
                <h4 style="margin:0 0 .5rem">Create a channel</h4>
                <div class="field"><label class="form-label" for="new_ch_name">Name <span class="req">*</span></label><input class="form-control" id="new_ch_name" type="text" name="name" maxlength="80" required placeholder="e.g. Livestock team"></div>
                <div class="field" style="margin-top:.5rem"><label class="form-label" for="new_ch_desc">Description</label><input class="form-control" id="new_ch_desc" type="text" name="description" maxlength="255" placeholder="What is this channel for?"></div>
                <div class="field" style="margin-top:.5rem"><label class="form-label" for="new_ch_sort">Sort order</label><input class="form-control" id="new_ch_sort" type="number" name="sort_order" value="<?= count($channels) + 1 ?>" min="0" max="999"></div>
                <button class="btn btn-gold btn-sm" type="submit" style="margin-top:.6rem"><?= icon('plus') ?> Add channel</button>
            </form>
        </section>
    </aside>
</div>

<section class="glass-card" style="margin-top:1rem">
    <div class="card-head"><div><h3>Members &amp; mutes</h3><p class="sub">Muted members can read the chat but cannot post until unmuted or expiry</p></div></div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Member</th><th>Role</th><th>Chat access</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($members as $mem): ?>
                    <?php
                    $banId = (int) ($mem['ban_id'] ?? 0);
                    $banActive = $banId > 0 && (empty($mem['expires_at']) || (string) $mem['expires_at'] > $now);
                    $isSelf = (int) $mem['id'] === (int) \App\Core\Auth::id();
                    $isProtected = (int) $mem['is_super_admin'] === 1;
                    ?>
                    <tr>
                        <td><span class="cell-strong"><?= e((string) $mem['name']) ?></span><span class="cell-sub"><?= e((string) $mem['email']) ?><?= !empty($mem['phone']) ? ' · ' . e((string) $mem['phone']) : '' ?></span></td>
                        <td><?= e((string) $mem['role_name']) ?><?= $isProtected ? ' <span class="badge ok">Super admin</span>' : '' ?></td>
                        <td>
                            <?php if (!$mem['is_active']): ?>
                                <span class="badge neutral">Inactive account</span>
                            <?php elseif ($banActive): ?>
                                <span class="badge bad">Muted</span>
                                <span class="cell-sub"><?= e((string) ($mem['ban_reason'] ?: 'No reason recorded')) ?></span>
                                <span class="cell-sub"><?= !empty($mem['expires_at']) ? 'Until ' . e(fmt_date((string) $mem['expires_at'], 'M j, Y H:i')) : 'Until unmuted' ?><?= !empty($mem['banned_by_name']) ? ' · by ' . e((string) $mem['banned_by_name']) : '' ?></span>
                            <?php elseif ($banId > 0): ?>
                                <span class="badge ok">Can chat</span>
                                <span class="cell-sub">Previous mute expired <?= e(fmt_date($mem['expires_at'] ?? null, 'M j, Y H:i')) ?></span>
                            <?php else: ?>
                                <span class="badge ok">Can chat</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <span class="cell-actions">
                                <?php if ($banId > 0): ?>
                                    <form method="post" action="<?= e(url('/community/bans/' . $banId . '/remove')) ?>" data-confirm="Unmute <?= e((string) $mem['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-ghost btn-sm" type="submit">Unmute</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$isSelf && !$isProtected): ?>
                                    <details>
                                        <summary class="btn btn-ghost btn-sm" style="list-style:none"><?= $banActive ? 'Change mute' : 'Mute' ?></summary>
                                        <form method="post" action="<?= e(url('/community/bans')) ?>" class="mt-2" style="min-width:220px">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $mem['id'] ?>">
                                            <div class="field"><label class="form-label" for="ban_reason_<?= (int) $mem['id'] ?>">Reason</label><input class="form-control" id="ban_reason_<?= (int) $mem['id'] ?>" type="text" name="reason" maxlength="255" placeholder="Why is this member being muted?"></div>
                                            <div class="field" style="margin-top:.4rem"><label class="form-label" for="ban_days_<?= (int) $mem['id'] ?>">Duration</label><select class="form-control" id="ban_days_<?= (int) $mem['id'] ?>" name="days"><?php foreach ($banOptions as $dv => $dl): ?><option value="<?= (int) $dv ?>"><?= e($dl) ?></option><?php endforeach; ?></select></div>
                                            <button class="btn btn-danger btn-sm" type="submit" style="margin-top:.5rem">Mute member</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
