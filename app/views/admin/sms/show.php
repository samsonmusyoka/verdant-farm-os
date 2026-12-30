<?php
/**
 * SMS campaign detail with per-recipient delivery status.
 * Vars: $campaign, $messages, $audienceLabel.
 */
$statusTone = static fn(string $s): string => match ($s) {
    'sent' => 'ok',
    'partial', 'queued', 'pending' => 'warn',
    'failed' => 'bad',
    default => 'neutral',
};
$segments = max(1, (int) ceil(mb_strlen((string) $campaign['message']) / \App\Services\SmsService::SEGMENT_LENGTH));
?>
<div class="breadcrumbs"><a href="<?= e(url('/admin/sms')) ?>">Bulk SMS</a><span>/</span><span>Campaign #<?= (int) $campaign['id'] ?></span></div>
<div class="page-head">
    <div>
        <p class="eyebrow">SMS campaign · <?= e(strtoupper((string) $campaign['provider'])) ?> driver</p>
        <h1><?= e((string) $campaign['title']) ?></h1>
        <p class="subtitle">
            <span class="badge <?= $statusTone((string) $campaign['status']) ?>"><?= e(pretty_label((string) $campaign['status'])) ?></span>
            <span class="badge neutral"><?= fmt_num((int) $campaign['total_recipients']) ?> recipient(s)</span>
            <span class="badge ok"><?= fmt_num((int) $campaign['sent_count']) ?> sent</span>
            <?php if ((int) $campaign['failed_count'] > 0): ?><span class="badge bad"><?= fmt_num((int) $campaign['failed_count']) ?> failed</span><?php endif; ?>
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/sms')) ?>"><?= icon('back') ?> Back to bulk SMS</a>
    </div>
</div>

<div class="section-grid grid-2-1">
    <section class="glass-card">
        <div class="card-head"><div><h3>Message</h3><p class="sub"><?= fmt_num(mb_strlen((string) $campaign['message'])) ?> characters · <?= $segments ?> SMS segment(s)</p></div></div>
        <div class="sms-message"><?= e((string) $campaign['message']) ?></div>

        <hr class="divider">
        <h3 style="margin:0 0 .6rem">Recipients</h3>
        <?php if (!$messages): ?>
            <p class="muted small">No recipient rows were recorded for this campaign.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Recipient</th><th>Phone</th><th>Status</th><th>Gateway ID / error</th><th>Sent at</th></tr></thead>
                    <tbody>
                        <?php foreach ($messages as $m): ?>
                            <tr>
                                <td><span class="cell-strong"><?= e((string) ($m['recipient_name'] ?? 'Member')) ?></span><?php if (!empty($m['user_id'])): ?><span class="cell-sub">User #<?= (int) $m['user_id'] ?></span><?php endif; ?></td>
                                <td><?= e((string) $m['phone']) ?></td>
                                <td><span class="badge <?= $statusTone((string) $m['status']) ?>"><?= e(pretty_label((string) $m['status'])) ?></span></td>
                                <td>
                                    <?php if (!empty($m['error'])): ?><span class="cell-sub" style="color:#fda4af"><?= e((string) $m['error']) ?></span><?php endif; ?>
                                    <?php if (!empty($m['provider_message_id'])): ?><span class="mono small"><?= e((string) $m['provider_message_id']) ?></span><?php endif; ?>
                                    <?php if (empty($m['error']) && empty($m['provider_message_id'])): ?><span class="muted">—</span><?php endif; ?>
                                </td>
                                <td><?= e(fmt_date($m['sent_at'] ?? null, 'M j, Y H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <aside class="stack">
        <section class="glass-card">
            <div class="card-head"><div><h3>Campaign details</h3><p class="sub">Who, when and how</p></div></div>
            <ul class="fact-list">
                <li><span>Audience</span><strong><?= e($audienceLabel) ?></strong></li>
                <li><span>Driver</span><strong><?= e(strtoupper((string) $campaign['provider'])) ?><?= $campaign['provider'] === 'log' ? ' (outbox)' : '' ?></strong></li>
                <li><span>Sent by</span><strong><?= e((string) ($campaign['created_by_name'] ?? 'System')) ?></strong></li>
                <li><span>Created</span><strong><?= e(fmt_date($campaign['created_at'] ?? null, 'M j, Y H:i')) ?></strong></li>
                <li><span>Processed</span><strong><?= e(fmt_date($campaign['sent_at'] ?? null, 'M j, Y H:i')) ?></strong></li>
                <li><span>Delivered / failed</span><strong><?= fmt_num((int) $campaign['sent_count']) ?> / <?= fmt_num((int) $campaign['failed_count']) ?></strong></li>
                <?php if (!empty($campaign['farm_name'])): ?><li><span>Farm context</span><strong><?= e((string) $campaign['farm_name']) ?></strong></li><?php endif; ?>
            </ul>
            <?php if ($campaign['provider'] === 'log'): ?>
                <div class="alert alert--info" style="margin-top:.8rem">This campaign used the <strong>Log driver</strong>: delivery is simulated and recorded in <code>storage/logs/sms.log</code>. Configure an HTTP gateway on the Bulk SMS page to send real texts.</div>
            <?php endif; ?>
        </section>
    </aside>
</div>
