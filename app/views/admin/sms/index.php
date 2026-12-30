<?php
/**
 * Bulk SMS: compose, preview audiences, campaign history and gateway settings.
 * Vars: $canSend, $campaigns, $stats, $filters, $previewed, $preview, $previewError, $audiences,
 *       $roles, $farms, $members, $config, $gateway.
 */
$audienceValue = '';
if ($filters['audience_type'] === 'role') {
    $audienceValue = (string) $filters['role_id'];
} elseif ($filters['audience_type'] === 'farm') {
    $audienceValue = (string) $filters['farm_id'];
} elseif ($filters['audience_type'] === 'users') {
    $audienceValue = implode(',', $filters['user_ids']);
}
$typeLabels = ['all' => 'All active members', 'role' => 'Members with a role', 'farm' => 'Members with access to a farm', 'users' => 'Selected members'];
$statusTone = static fn(string $s): string => match ($s) {
    'sent' => 'ok',
    'partial', 'queued' => 'warn',
    'failed' => 'bad',
    default => 'neutral',
};
$oldTitle = (string) old('title', '');
$oldMessage = (string) old('message', '');
$canCompose = $canSend && $previewed && $preview !== null && $previewError === '' && (int) $preview['valid'] > 0;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Communication</p>
        <h1>Bulk SMS</h1>
        <p class="subtitle">Send one text message to all members, a role, a farm team or hand-picked people. Each send is saved as a campaign with per-recipient delivery status.</p>
    </div>
    <div class="page-head-actions">
        <span class="badge <?= $config['driver'] === 'log' ? 'warn' : 'ok' ?>"><?= e($gateway) ?></span>
    </div>
</div>

<div class="glass-card" style="margin-bottom:1rem">
    <div class="flex gap-2 items-center wrap">
        <span class="badge neutral">Campaigns · <?= fmt_num($stats['campaigns']) ?></span>
        <span class="badge ok">Sent · <?= fmt_num($stats['sent']) ?></span>
        <span class="badge bad">Failed · <?= fmt_num($stats['failed']) ?></span>
        <span class="badge neutral">Members with phone · <?= fmt_num(count(array_filter($members, static fn($m) => trim((string) ($m['phone'] ?? '')) !== ''))) ?>/<?= fmt_num(count($members)) ?></span>
        <span class="muted small" style="margin-left:auto"><?= $stats['last_sent'] ? 'Last send ' . e(fmt_date($stats['last_sent'], 'M j, Y H:i')) : 'No campaigns sent yet' ?></span>
    </div>
</div>

<?php if ($config['driver'] === 'log'): ?>
    <div class="alert alert--info" style="margin-bottom:1rem">
        <?= icon('send') ?> The SMS gateway is in <strong>Log mode</strong>. Messages are recorded in the campaign history and in <code>storage/logs/sms.log</code> but no real texts are sent. Open “SMS gateway settings” below to connect an HTTP SMS provider.
    </div>
<?php endif; ?>

<div class="section-grid grid-2-1">
    <div class="stack">
        <?php if ($canSend): ?>
            <section class="glass-card">
                <div class="card-head"><div><h3>1 · Choose who receives the SMS</h3><p class="sub">Pick an audience and preview the recipients before writing the message</p></div></div>
                <form method="get" action="<?= e(url('/admin/sms')) ?>">
                    <input type="hidden" name="preview" value="1">
                    <div class="form-grid form-grid--3">
                        <div class="field">
                            <label class="form-label" for="sms_audience_type">Audience</label>
                            <select class="form-control" id="sms_audience_type" name="audience_type" data-audience-select>
                                <?php foreach ($audiences as $key => $label): ?><option value="<?= e($key) ?>"<?= $filters['audience_type'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field" data-audience-group="role" hidden>
                            <label class="form-label" for="sms_role">Role</label>
                            <select class="form-control" id="sms_role" name="role_id">
                                <option value="0">— Choose a role —</option>
                                <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= $filters['role_id'] === (int) $r['id'] ? ' selected' : '' ?>><?= e((string) $r['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field" data-audience-group="farm" hidden>
                            <label class="form-label" for="sms_farm">Farm</label>
                            <select class="form-control" id="sms_farm" name="farm_id">
                                <option value="0">— Choose a farm —</option>
                                <?php foreach ($farms as $f): ?><option value="<?= (int) $f['id'] ?>"<?= $filters['farm_id'] === (int) $f['id'] ? ' selected' : '' ?>><?= e((string) $f['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field field--full" data-audience-group="users" hidden>
                            <label class="form-label" for="sms_users">Members <span class="muted small">(pick one or more)</span></label>
                            <select class="form-control" id="sms_users" name="user_ids[]" multiple size="6">
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= (int) $m['id'] ?>"<?= in_array((int) $m['id'], $filters['user_ids'], true) ? ' selected' : '' ?>>
                                        <?= e((string) $m['name']) ?> · <?= e((string) $m['role_name']) ?> · <?= e(trim((string) ($m['phone'] ?? '')) !== '' ? (string) $m['phone'] : 'no phone') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="form-hint">Hold Ctrl / Cmd to select several members.</span>
                        </div>
                    </div>
                    <div class="form-actions" style="margin-top:.8rem;padding-top:.8rem">
                        <button class="btn btn-primary btn-sm" type="submit"><?= icon('users') ?> Preview recipients</button>
                        <?php if ($previewed): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/sms')) ?>">Clear</a><?php endif; ?>
                    </div>
                </form>
            </section>

            <?php if ($previewed): ?>
                <section class="glass-card">
                    <div class="card-head">
                        <div><h3>2 · Preview &amp; message</h3><p class="sub"><?= e($typeLabels[$filters['audience_type']] ?? '') ?><?= $audienceValue !== '' && $filters['audience_type'] !== 'users' ? '' : '' ?></p></div>
                        <?php if ($preview !== null && $previewError === ''): ?>
                            <span class="flex gap-2 items-center wrap">
                                <span class="badge neutral"><?= fmt_num($preview['total']) ?> recipient(s)</span>
                                <span class="badge ok"><?= fmt_num($preview['valid']) ?> valid phone(s)</span>
                                <?php if ($preview['invalid'] > 0): ?><span class="badge bad"><?= fmt_num($preview['invalid']) ?> invalid/missing</span><?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($previewError !== ''): ?>
                        <div class="alert alert--warning"><?= e($previewError) ?></div>
                    <?php elseif ($preview === null || $preview['total'] === 0): ?>
                        <div class="alert alert--warning">No active members match this audience. Try another role, farm or selection.</div>
                    <?php else: ?>
                        <div class="sms-preview" style="margin-bottom:.9rem">
                            <table class="data" style="min-width:0">
                                <thead><tr><th>Member</th><th>Role</th><th>Phone</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($preview['recipients'] as $rcp): ?>
                                        <tr>
                                            <td><?= e((string) $rcp['name']) ?></td>
                                            <td><?= e((string) $rcp['role_name']) ?></td>
                                            <td><?= e(($rcp['phone'] ?? $rcp['phone_raw']) !== '' ? (string) ($rcp['phone'] ?? $rcp['phone_raw']) : '—') ?><?php if (!empty($rcp['phone']) && $rcp['phone_raw'] !== $rcp['phone']): ?><span class="cell-sub">from <?= e((string) $rcp['phone_raw']) ?></span><?php endif; ?></td>
                                            <td><?= !empty($rcp['valid']) ? '<span class="badge ok">Will receive</span>' : '<span class="badge bad">Invalid phone</span>' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (!$canSend): ?>
                            <p class="muted small">You can preview audiences but your role cannot send SMS.</p>
                        <?php elseif ($canCompose): ?>
                            <form method="post" action="<?= e(url('/admin/sms/send')) ?>" data-confirm="Send this SMS to <?= (int) $preview['total'] ?> member(s)?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="audience_type" value="<?= e($filters['audience_type']) ?>">
                                <input type="hidden" name="audience_value" value="<?= e($audienceValue) ?>">
                                <div class="form-grid form-grid--3">
                                    <div class="field">
                                        <label class="form-label" for="sms_title">Campaign title <span class="req">*</span></label>
                                        <input class="form-control" id="sms_title" type="text" name="title" maxlength="160" required value="<?= e($oldTitle) ?>" placeholder="e.g. Harvest team briefing">
                                    </div>
                                    <div class="field field--full">
                                        <label class="form-label" for="sms_message">Message <span class="req">*</span></label>
                                        <textarea class="form-control" id="sms_message" name="message" rows="4" maxlength="<?= \App\Services\SmsService::MAX_MESSAGE ?>" required data-sms-input placeholder="Write the SMS text…"><?= e($oldMessage) ?></textarea>
                                        <span class="form-hint"><span data-sms-count>0</span>/<?= \App\Services\SmsService::MAX_MESSAGE ?> characters · <span data-sms-segments>1</span> SMS segment(s) of 160 characters</span>
                                    </div>
                                </div>
                                <div class="form-actions" style="margin-top:.8rem;padding-top:.8rem">
                                    <button class="btn btn-gold" type="submit"><?= icon('send') ?> Send SMS to <?= fmt_num($preview['total']) ?> member(s)</button>
                                    <span class="muted small">Sending via <?= e($gateway) ?>. Recipients without a valid phone number are recorded as failed.</span>
                                </div>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>

        <section class="glass-card">
            <div class="card-head"><div><h3>Campaign history</h3><p class="sub">Latest 25 SMS campaigns</p></div></div>
            <?php if (!$campaigns): ?>
                <div class="empty-state"><?= icon('send') ?><strong>No SMS campaigns yet</strong><p><?= $canSend ? 'Choose an audience above, preview recipients and send your first message.' : 'Campaigns sent by administrators and managers will appear here.' ?></p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Campaign</th><th>Audience</th><th class="num">Recipients</th><th class="num">Sent</th><th class="num">Failed</th><th>Status</th><th>Sent at</th><th style="text-align:right">Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($campaigns as $c): ?>
                                <tr>
                                    <td><a class="cell-strong" href="<?= e(url('/admin/sms/' . (int) $c['id'])) ?>"><?= e((string) $c['title']) ?></a><span class="cell-sub"><?= e((string) ($c['created_by_name'] ?? 'System')) ?> · <?= e(strtoupper((string) $c['provider'])) ?></span></td>
                                    <td><?= e(\App\Services\SmsService::describeAudience((string) $c['audience_type'], $c['audience_value'] ?? '')) ?></td>
                                    <td class="num"><?= fmt_num((int) $c['total_recipients']) ?></td>
                                    <td class="num"><?= fmt_num((int) $c['sent_count']) ?></td>
                                    <td class="num"><?= fmt_num((int) $c['failed_count']) ?></td>
                                    <td><span class="badge <?= $statusTone((string) $c['status']) ?>"><?= e(pretty_label((string) $c['status'])) ?></span></td>
                                    <td><?= e(fmt_date($c['sent_at'] ?? $c['created_at'] ?? null, 'M j, Y H:i')) ?></td>
                                    <td class="actions"><span class="cell-actions"><a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/sms/' . (int) $c['id'])) ?>" title="Open campaign" aria-label="Open campaign"><?= icon('eye') ?></a></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="stack">
        <section class="glass-card">
            <div class="card-head"><div><h3>How bulk SMS works</h3><p class="sub">Safe by design</p></div></div>
            <ul class="chat-rules">
                <li>Audiences are recalculated on the server when you press send — inactive accounts are always skipped.</li>
                <li>Phone numbers are normalised to international format using the default country code (currently <?= e($config['country_code']) ?>).</li>
                <li>Every recipient gets an individual delivery row with status, gateway message id or the error returned.</li>
                <li>All sends are written to the audit log with the audience and totals (not the message body).</li>
                <li>Manage phone numbers from <a href="<?= e(url('/admin/users')) ?>">Users</a>.</li>
            </ul>
        </section>

        <?php if ($canSend): ?>
            <section class="glass-card">
                <details<?= ($previewError !== '' || $config['driver'] === 'http' && $config['api_url'] === '') ? ' open' : '' ?>>
                    <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;gap:.45rem"><?= icon('sliders') ?> SMS gateway settings</summary>
                    <form method="post" action="<?= e(url('/admin/sms/settings')) ?>" class="mt-2">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label class="form-label" for="sms_driver">Driver</label>
                            <select class="form-control" id="sms_driver" name="sms_driver">
                                <option value="log"<?= $config['driver'] === 'log' ? ' selected' : '' ?>>Log — record only (no real SMS)</option>
                                <option value="http"<?= $config['driver'] === 'http' ? ' selected' : '' ?>>HTTP gateway — send via API</option>
                            </select>
                            <span class="form-hint">HTTP mode POSTs JSON <code>{"to":"+254…","message":"…","sender_id":"…"}</code> with an <code>Authorization: Bearer</code> header to the URL below.</span>
                        </div>
                        <div class="field" style="margin-top:.5rem">
                            <label class="form-label" for="sms_api_url">Gateway URL</label>
                            <input class="form-control" id="sms_api_url" type="url" name="sms_api_url" maxlength="255" value="<?= e($config['api_url']) ?>" placeholder="https://sms.example.com/api/send">
                        </div>
                        <div class="field" style="margin-top:.5rem">
                            <label class="form-label" for="sms_api_key">API key</label>
                            <input class="form-control" id="sms_api_key" type="password" name="sms_api_key" autocomplete="new-password" maxlength="255" placeholder="<?= $config['api_key'] !== '' ? '•••••••• saved — leave blank to keep' : 'Paste your provider API key' ?>">
                            <?php if ($config['api_key'] !== ''): ?>
                                <label class="check-row small" style="margin-top:.35rem"><input type="checkbox" name="sms_clear_key" value="1"> Remove the saved API key</label>
                            <?php endif; ?>
                        </div>
                        <div class="form-grid" style="margin-top:.5rem">
                            <div class="field">
                                <label class="form-label" for="sms_sender_id">Sender ID</label>
                                <input class="form-control" id="sms_sender_id" type="text" name="sms_sender_id" maxlength="40" value="<?= e($config['sender_id']) ?>" placeholder="e.g. VERDANT">
                            </div>
                            <div class="field">
                                <label class="form-label" for="sms_country_code">Default country code</label>
                                <input class="form-control" id="sms_country_code" type="text" name="sms_country_code" maxlength="5" value="<?= e($config['country_code']) ?>" placeholder="+254">
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm" type="submit" style="margin-top:.6rem">Save gateway settings</button>
                    </form>
                </details>
            </section>
        <?php endif; ?>
    </aside>
</div>
