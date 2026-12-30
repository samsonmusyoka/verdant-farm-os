<?php
/**
 * Background video + poster + overlay + particle canvas.
 * $media comes from MediaService::forSlot(); templates never hard-code video URLs.
 * If no video file is available the stage degrades to a poster with Ken Burns
 * motion (and optional golden-dust canvas), never a broken player.
 */
$media = $media ?? [];
$variant = $variant ?? 'hero';
$available = !empty($media['available']);
$mp4 = $media['mp4_url'] ?? null;
$webm = $media['webm_url'] ?? null;
$poster = $media['poster_url'] ?? url('/assets/img/poster-fallback.svg');
?>
<div class="bg-stage bg-stage--<?= e($variant) ?>" data-bg-video data-variant="<?= e($variant) ?>">
    <img class="bg-poster" src="<?= e($poster) ?>" alt="" aria-hidden="true" decoding="async" <?= $variant === 'hero' ? 'fetchpriority="high"' : '' ?>>
    <?php if ($available && ($mp4 || $webm)): ?>
        <video class="bg-video" autoplay muted loop playsinline preload="metadata" poster="<?= e($poster) ?>" width="<?= (int) ($media['width'] ?? 1920) ?>" height="<?= (int) ($media['height'] ?? 1080) ?>" aria-hidden="true" tabindex="-1">
            <?php if ($webm): ?><source src="<?= e($webm) ?>" type="video/webm"><?php endif; ?>
            <?php if ($mp4): ?><source src="<?= e($mp4) ?>" type="video/mp4"><?php endif; ?>
        </video>
    <?php endif; ?>
    <canvas class="bg-particles" data-bg-particles aria-hidden="true"></canvas>
    <div class="bg-overlay bg-overlay--<?= e($variant) ?>"></div>
</div>
