<?php
/**
 * Media library: provenance, slot mapping, replacement upload.
 * Vars: $assets, $mappings, $slots, $resolved, $canManage.
 */
$slotFor = static function (array $asset) use ($slots): string {
    $original = (string) ($asset['original_slot'] ?? '');
    return isset($slots[$original]) ? (string) $slots[$original]['label'] : pretty_label($original !== '' ? $original : 'general');
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration · Media library</p>
        <h1>Media library</h1>
        <p class="subtitle">Every background clip is bundled locally (no hotlinks) with provenance recorded in <code>media_assets</code>. Swap which clip plays in the hero, auth or dashboard slot without touching code.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/settings')) ?>"><?= icon('sliders') ?> Settings</a>
    </div>
</div>

<section aria-labelledby="slots-title" style="margin-bottom:1.4rem">
    <div class="section-title-row">
        <div><h2 id="slots-title">Active background slots</h2><p class="muted small mb-0">Resolved for the current farm. A missing video file degrades to the poster automatically.</p></div>
    </div>
    <div class="media-grid">
        <?php foreach ($slots as $key => $slot): ?>
            <?php $active = $resolved[$key] ?? null; $mappedId = $mappings[$key] ?? null; ?>
            <article class="glass-card slot-card">
                <div class="media-preview">
                    <?php if ($active && !empty($active['poster_url'])): ?>
                        <img src="<?= e((string) $active['poster_url']) ?>" alt="<?= e((string) ($active['title'] ?? $slot['label'])) ?>" loading="lazy">
                        <?php if (!empty($active['available'])): ?>
                            <span class="badge ok" style="position:absolute;top:.6rem;left:.6rem">Video ready</span>
                        <?php else: ?>
                            <span class="badge warn" style="position:absolute;top:.6rem;left:.6rem">Poster fallback</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding:1.5rem"><strong>No asset resolved</strong></div>
                    <?php endif; ?>
                </div>
                <div class="card-pad">
                    <p class="eyebrow" style="margin-bottom:.25rem"><?= e((string) $slot['label']) ?></p>
                    <h3 style="margin:0 0 .3rem;font-size:1rem"><?= e((string) ($active['title'] ?? '—')) ?></h3>
                    <p class="muted small" style="margin:0 0 .6rem"><?= e((string) $slot['description']) ?></p>
                    <div class="media-meta">
                        <span class="badge neutral"><?= icon('film') ?> <?= e((string) ($active['filename'] ?? '—')) ?></span>
                        <span class="badge neutral"><?= e((string) ($active['provider'] ?? 'local')) ?> · <?= e((string) ($active['license'] ?? 'Unknown')) ?></span>
                        <?php if ($mappedId): ?><span class="badge ok">Mapped #<?= (int) $mappedId ?></span><?php else: ?><span class="badge neutral">Default mapping</span><?php endif; ?>
                    </div>
                    <?php if ($canManage): ?>
                        <form method="post" action="<?= e(url('/admin/media/activate')) ?>" class="inline-form" style="margin-top:.7rem" data-confirm="Point the <?= e((string) $slot['label']) ?> slot at the selected asset?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="slot" value="<?= e((string) $key) ?>">
                            <label class="sr-only" for="slot_asset_<?= e((string) $key) ?>">Asset for <?= e((string) $slot['label']) ?></label>
                            <select class="form-control" id="slot_asset_<?= e((string) $key) ?>" name="asset_id" style="flex:1;min-width:160px">
                                <?php foreach ($assets as $asset): ?>
                                    <option value="<?= (int) $asset['id'] ?>"<?= (int) ($active['id'] ?? 0) === (int) $asset['id'] ? ' selected' : '' ?>><?= e((string) $asset['title']) ?><?= (int) $asset['active'] === 1 ? '' : ' (inactive)' ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-gold btn-sm" type="submit"><?= icon('refresh') ?> Swap in</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section aria-labelledby="assets-title">
    <div class="section-title-row">
        <div><h2 id="assets-title">All media assets</h2><p class="muted small mb-0"><?= count($assets) ?> asset(s) with provenance, file sizes and replacement controls.</p></div>
    </div>
    <div class="stack">
        <?php foreach ($assets as $asset): ?>
            <?php $inUse = in_array((int) $asset['id'], array_map('intval', array_filter($mappings)), true); ?>
            <article class="glass-card media-card">
                <div class="media-preview" style="max-width:260px">
                    <?php if (!empty($asset['poster_url'])): ?>
                        <img src="<?= e((string) $asset['poster_url']) ?>" alt="<?= e((string) $asset['title']) ?>" loading="lazy">
                    <?php endif; ?>
                </div>
                <div class="card-pad" style="flex:1;min-width:260px">
                    <div class="flex items-center justify-between wrap gap-1">
                        <h3 style="margin:0;font-size:1.05rem"><?= e((string) $asset['title']) ?></h3>
                        <span class="flex gap-1 wrap">
                            <?php if ($inUse): ?><span class="badge ok">In use</span><?php endif; ?>
                            <span class="badge <?= (int) $asset['active'] === 1 ? 'ok' : 'neutral' ?>"><?= (int) $asset['active'] === 1 ? 'Active' : 'Inactive' ?></span>
                            <span class="badge <?= !empty($asset['available']) ? 'ok' : 'bad' ?>"><?= !empty($asset['available']) ? 'Files present' : 'Video missing — poster fallback' ?></span>
                        </span>
                    </div>
                    <div class="media-meta" style="margin:.55rem 0">
                        <span class="badge neutral"><?= icon('film') ?> <?= e((string) $asset['filename']) ?></span>
                        <?php if (!empty($asset['webm_filename'])): ?><span class="badge neutral">WebM <?= e((string) $asset['webm_filename']) ?></span><?php endif; ?>
                        <?php if (!empty($asset['poster_filename'])): ?><span class="badge neutral">Poster <?= e((string) $asset['poster_filename']) ?></span><?php endif; ?>
                        <span class="badge neutral"><?= (int) $asset['width'] ?>×<?= (int) $asset['height'] ?></span>
                        <?php if ((float) $asset['duration_seconds'] > 0): ?><span class="badge neutral"><?= e(fmt_num((float) $asset['duration_seconds'], 1)) ?>s</span><?php endif; ?>
                        <?php if (!empty($asset['size_bytes'])): ?><span class="badge neutral"><?= e(fmt_bytes((int) $asset['size_bytes'])) ?></span><?php endif; ?>
                        <span class="badge neutral">Slot: <?= e($slotFor($asset)) ?></span>
                    </div>
                    <p class="muted small" style="margin:0 0 .5rem">
                        <strong>Provider:</strong> <?= e((string) $asset['provider']) ?> ·
                        <strong>Creator:</strong> <?= e((string) $asset['creator'] ?: 'Unknown') ?> ·
                        <strong>License:</strong> <?= e((string) $asset['license']) ?>
                        <?php if (!empty($asset['license_url'])): ?> (<a class="link" href="<?= e((string) $asset['license_url']) ?>" target="_blank" rel="noopener noreferrer">license</a>)<?php endif; ?>
                        <?php if (!empty($asset['source_url'])): ?> · <a class="link" href="<?= e((string) $asset['source_url']) ?>" target="_blank" rel="noopener noreferrer">source</a><?php endif; ?>
                        <?php if (!empty($asset['downloaded_at'])): ?> · downloaded <?= e(fmt_date($asset['downloaded_at'], 'M j, Y')) ?><?php endif; ?>
                    </p>
                    <?php if ($canManage): ?>
                        <details class="provenance">
                            <summary><?= icon('edit') ?> Edit provenance</summary>
                            <form method="post" action="<?= e(url('/admin/media/' . (int) $asset['id'] . '/provenance')) ?>" class="mt-2">
                                <?= csrf_field() ?>
                                <div class="form-grid form-grid--3">
                                    <div class="field"><label class="form-label" for="title_<?= (int) $asset['id'] ?>">Title</label><input class="form-control" type="text" id="title_<?= (int) $asset['id'] ?>" name="title" required value="<?= e((string) $asset['title']) ?>"></div>
                                    <div class="field"><label class="form-label" for="provider_<?= (int) $asset['id'] ?>">Provider</label><input class="form-control" type="text" id="provider_<?= (int) $asset['id'] ?>" name="provider" value="<?= e((string) $asset['provider']) ?>"></div>
                                    <div class="field"><label class="form-label" for="creator_<?= (int) $asset['id'] ?>">Creator</label><input class="form-control" type="text" id="creator_<?= (int) $asset['id'] ?>" name="creator" value="<?= e((string) $asset['creator']) ?>"></div>
                                    <div class="field"><label class="form-label" for="license_<?= (int) $asset['id'] ?>">License</label><input class="form-control" type="text" id="license_<?= (int) $asset['id'] ?>" name="license" value="<?= e((string) $asset['license']) ?>"></div>
                                    <div class="field"><label class="form-label" for="source_<?= (int) $asset['id'] ?>">Source URL</label><input class="form-control" type="url" id="source_<?= (int) $asset['id'] ?>" name="source_url" value="<?= e((string) $asset['source_url']) ?>"></div>
                                    <div class="field"><label class="form-label" for="license_url_<?= (int) $asset['id'] ?>">License URL</label><input class="form-control" type="url" id="license_url_<?= (int) $asset['id'] ?>" name="license_url" value="<?= e((string) $asset['license_url']) ?>"></div>
                                    <div class="field"><label class="check-row"><input type="checkbox" name="active" value="1"<?= (int) $asset['active'] === 1 ? ' checked' : '' ?>> Active (available for slots)</label></div>
                                </div>
                                <div class="form-actions" style="margin-top:.6rem"><button class="btn btn-gold btn-sm" type="submit"><?= icon('check') ?> Save provenance</button></div>
                            </form>
                        </details>
                        <details class="provenance">
                            <summary><?= icon('upload') ?> Replace media file</summary>
                            <form method="post" action="<?= e(url('/admin/media/' . (int) $asset['id'] . '/replace')) ?>" enctype="multipart/form-data" class="mt-2">
                                <?= csrf_field() ?>
                                <div class="form-grid">
                                    <div class="field">
                                        <label class="form-label" for="kind_<?= (int) $asset['id'] ?>">What are you replacing?</label>
                                        <select class="form-control" id="kind_<?= (int) $asset['id'] ?>" name="kind">
                                            <option value="video">Video (MP4, H.264, max 10 MB)</option>
                                            <option value="poster">Poster image (JPG/PNG, max 3 MB)</option>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label class="form-label" for="file_<?= (int) $asset['id'] ?>">New file</label>
                                        <input class="form-control" type="file" id="file_<?= (int) $asset['id'] ?>" name="file" accept=".mp4,.webm,.jpg,.jpeg,.png" required>
                                        <p class="form-hint">Allowed: mp4, webm, jpg, png. Files are validated by extension and MIME type.</p>
                                    </div>
                                </div>
                                <div class="form-actions" style="margin-top:.6rem"><button class="btn btn-primary btn-sm" type="submit" data-confirm="Replace this asset's file? The old file is overwritten."><?= icon('upload') ?> Upload replacement</button></div>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
