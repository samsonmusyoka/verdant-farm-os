<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use Throwable;

/**
 * Resolves background media (video + poster) per logical slot and owns the
 * media library: provenance, slot mapping and local replacement uploads.
 */
final class MediaService
{
    /** @return array<string,mixed> */
    public static function config(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            $cfg = require BASE_PATH . '/config/media.php';
        }
        return $cfg;
    }

    /** @return array<int,string> */
    public static function slots(): array
    {
        return array_map(static fn(array $s): string => $s['label'], self::config()['slots']);
    }

    public static function slotExists(string $slot): bool
    {
        return isset(self::config()['slots'][$slot]);
    }

    /** Resolve the background media for a page slot (hero|auth|dashboard). */
    public static function forSlot(string $slot, ?int $farmId = null): array
    {
        $farmId ??= Auth::currentFarmId() ?? 1;
        $defaults = self::config()['slots'][$slot] ?? self::config()['slots']['hero'];
        $asset = null;
        try {
            $mappedId = (int) DB::fetchColumn('SELECT setting_value FROM settings WHERE farm_id = ? AND setting_key = ?', [$farmId, 'media_slot_' . $slot]);
            if ($mappedId > 0) {
                $asset = DB::fetch('SELECT * FROM media_assets WHERE id = ? AND active = 1', [$mappedId]);
            }
            if (!$asset) {
                $asset = DB::fetch("SELECT * FROM media_assets WHERE slot = ? AND active = 1 ORDER BY sort_order, id LIMIT 1", [$slot]);
            }
        } catch (Throwable $e) {
            Logger::exception($e, ['media_slot' => $slot]);
        }
        return $asset ? self::decorate($asset, $slot) : self::fromDefaults($slot, $defaults);
    }

    /** @return array<string,mixed> */
    private static function fromDefaults(string $slot, array $d): array
    {
        $item = [
            'id' => null, 'slot' => $slot, 'title' => $d['title'], 'provider' => $d['provider'], 'creator' => $d['creator'],
            'source_url' => $d['source_url'], 'license' => $d['license'], 'license_url' => $d['license_url'],
            'filename' => $d['filename'], 'webm_filename' => $d['webm_filename'] ?? null, 'poster_filename' => $d['poster_filename'] ?? null,
            'width' => $d['width'], 'height' => $d['height'], 'duration_seconds' => $d['duration_seconds'], 'size_bytes' => null, 'active' => 1,
        ];
        return self::decorate($item, $slot);
    }

    /** Decorate a DB/default row with URLs and file-availability flags. */
    public static function decorate(array $asset, ?string $slot = null): array
    {
        $slot ??= (string) ($asset['slot'] ?? 'hero');
        $videoDir = BASE_PATH . '/public/assets/video/';
        $posterDir = BASE_PATH . '/public/assets/posters/';
        $mp4 = self::safeBasename((string) ($asset['filename'] ?? ''));
        $webm = self::safeBasename((string) ($asset['webm_filename'] ?? ''));
        $poster = self::safeBasename((string) ($asset['poster_filename'] ?? ''));
        $mp4Exists = $mp4 !== '' && is_file($videoDir . $mp4);
        $webmExists = $webm !== '' && is_file($videoDir . $webm);
        $posterExists = $poster !== '' && is_file($posterDir . $poster);
        $fallbackPoster = self::config()['slots'][$slot]['poster_filename'] ?? 'hero-tractor.jpg';

        return [
            'id' => isset($asset['id']) ? (int) $asset['id'] : null,
            'slot' => $slot,
            'title' => (string) ($asset['title'] ?? 'Farm background'),
            'provider' => (string) ($asset['provider'] ?? 'local'),
            'creator' => (string) ($asset['creator'] ?? 'Unknown'),
            'source_url' => (string) ($asset['source_url'] ?? ''),
            'license' => (string) ($asset['license'] ?? 'Unknown'),
            'license_url' => (string) ($asset['license_url'] ?? ''),
            'filename' => $mp4,
            'webm_filename' => $webm !== '' ? $webm : null,
            'poster_filename' => $poster !== '' ? $poster : null,
            'mp4_url' => $mp4Exists ? url('/assets/video/' . rawurlencode($mp4)) : null,
            'webm_url' => $webmExists ? url('/assets/video/' . rawurlencode($webm)) : null,
            'poster_url' => $posterExists ? url('/assets/posters/' . rawurlencode($poster)) : (is_file($posterDir . $fallbackPoster) ? url('/assets/posters/' . rawurlencode($fallbackPoster)) : url('/assets/img/poster-fallback.svg')),
            'poster_available' => $posterExists || is_file($posterDir . $fallbackPoster),
            'available' => $mp4Exists || $webmExists,
            'width' => (int) ($asset['width'] ?? 1920),
            'height' => (int) ($asset['height'] ?? 1080),
            'duration_seconds' => (float) ($asset['duration_seconds'] ?? 0),
            'size_bytes' => isset($asset['size_bytes']) ? (int) $asset['size_bytes'] : null,
            'downloaded_at' => $asset['downloaded_at'] ?? null,
            'active' => (int) ($asset['active'] ?? 1),
            'original_slot' => (string) ($asset['slot'] ?? ''),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function assets(): array
    {
        return array_map(static fn(array $a): array => self::decorate($a), DB::fetchAll('SELECT * FROM media_assets ORDER BY sort_order, id'));
    }

    public static function find(int $id): ?array
    {
        $row = DB::fetch('SELECT * FROM media_assets WHERE id = ?', [$id]);
        return $row ? self::decorate($row) : null;
    }

    /** @return array<string,int|null> slot => mapped media_asset id */
    public static function mappings(?int $farmId = null): array
    {
        $farmId ??= Auth::currentFarmId() ?? 1;
        $rows = DB::fetchAll("SELECT setting_key, setting_value FROM settings WHERE farm_id = ? AND setting_key LIKE 'media_slot_%'", [$farmId]);
        $map = [];
        foreach ($rows as $row) {
            $map[substr($row['setting_key'], strlen('media_slot_'))] = (int) $row['setting_value'];
        }
        foreach (array_keys(self::slots()) as $slot) {
            $map[$slot] ??= null;
        }
        return $map;
    }

    /** Point a logical slot at another media asset (the "swap hero" action). */
    public static function activateSlot(string $slot, int $assetId, ?int $farmId = null): bool
    {
        if (!self::slotExists($slot)) {
            return false;
        }
        $asset = DB::fetch('SELECT * FROM media_assets WHERE id = ? AND active = 1', [$assetId]);
        if (!$asset) {
            return false;
        }
        $farmId ??= Auth::currentFarmId() ?? 1;
        self::putSetting($farmId, 'media_slot_' . $slot, (string) $assetId);
        AuditService::log('update', 'media_slot', $assetId, null, ['slot' => $slot, 'farm_id' => $farmId, 'media_asset_id' => $assetId]);
        return true;
    }

    public static function updateProvenance(int $id, array $data): void
    {
        $old = DB::fetch('SELECT * FROM media_assets WHERE id = ?', [$id]);
        if (!$old) {
            throw new \RuntimeException('Media asset not found.');
        }
        DB::update('media_assets', [
            'title' => trim((string) ($data['title'] ?? $old['title'])),
            'provider' => trim((string) ($data['provider'] ?? $old['provider'])),
            'creator' => trim((string) ($data['creator'] ?? $old['creator'])),
            'source_url' => trim((string) ($data['source_url'] ?? $old['source_url'])),
            'license' => trim((string) ($data['license'] ?? $old['license'])),
            'license_url' => trim((string) ($data['license_url'] ?? $old['license_url'])),
            'active' => isset($data['active']) ? 1 : 0,
            'updated_by' => Auth::id(),
        ], 'id = ?', [$id]);
        AuditService::log('update', 'media_asset', $id, $old, DB::fetch('SELECT * FROM media_assets WHERE id = ?', [$id]));
    }

    /**
     * Replace the video or poster for an existing asset with a local upload.
     * Validated by extension, detected MIME and size limits.
     */
    public static function replaceMedia(int $id, array $file, string $kind): array
    {
        $asset = DB::fetch('SELECT * FROM media_assets WHERE id = ?', [$id]);
        if (!$asset) {
            throw new \RuntimeException('Media asset not found.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new \RuntimeException('Upload failed. Please choose a file and try again.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $isVideo = $kind === 'video';
        $allowed = $isVideo ? (array) config('uploads.video_ext', ['mp4', 'webm']) : (array) config('uploads.image_ext', ['jpg', 'jpeg', 'png', 'webp']);
        if (!in_array($ext, $allowed, true)) {
            throw new \RuntimeException('Unsupported file type. Allowed: ' . implode(', ', $allowed) . '.');
        }
        $max = $isVideo ? (int) config('uploads.max_video', 10 * 1024 * 1024) : (int) config('uploads.max_image', 3 * 1024 * 1024);
        if ((int) $file['size'] > $max) {
            throw new \RuntimeException('File is too large. Maximum ' . fmt_bytes($max) . '.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);
        $expected = $isVideo
            ? ['mp4' => ['video/mp4'], 'webm' => ['video/webm', 'video/x-matroska']]
            : ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']];
        if (!in_array($mime, $expected[$ext] ?? [], true)) {
            throw new \RuntimeException('File content does not match its extension.');
        }
        $dir = $isVideo ? '/public/assets/video' : '/public/assets/posters';
        $prefix = $isVideo ? 'local-video-' : 'local-poster-';
        $newName = $prefix . $id . '-' . date('Ymd-His') . '.' . $ext;
        $dest = BASE_PATH . $dir . '/' . $newName;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            throw new \RuntimeException('Could not store the uploaded file. Check storage permissions.');
        }
        @chmod($dest, 0644);
        $update = ['provider' => 'local', 'creator' => Auth::user()['name'] ?? 'Local upload', 'source_url' => null,
            'license' => 'Local upload — rights confirmed by uploader', 'license_url' => null, 'downloaded_at' => date('Y-m-d H:i:s'),
            'active' => 1, 'updated_by' => Auth::id()];
        if ($isVideo) {
            if ($ext === 'webm') {
                $update['webm_filename'] = $newName;
            } else {
                $update['filename'] = $newName;
                $update['size_bytes'] = (int) filesize($dest);
            }
            $update['mime_type'] = $ext === 'webm' ? 'video/webm' : 'video/mp4';
        } else {
            $update['poster_filename'] = $newName;
        }
        DB::update('media_assets', $update, 'id = ?', [$id]);
        AuditService::log('update', 'media_asset', $id, $asset, array_merge($asset, $update));
        return ['filename' => $newName, 'kind' => $kind];
    }

    public static function putSetting(int $farmId, string $key, string $value): void
    {
        $existing = DB::fetch('SELECT id FROM settings WHERE farm_id = ? AND setting_key = ?', [$farmId, $key]);
        if ($existing) {
            DB::update('settings', ['setting_value' => $value, 'updated_by' => Auth::id()], 'id = ?', [$existing['id']]);
        } else {
            DB::insert('settings', ['farm_id' => $farmId, 'setting_key' => $key, 'setting_value' => $value, 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
        }
    }

    private static function safeBasename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        return preg_match('/^[A-Za-z0-9._-]+$/', $name) ? $name : '';
    }
}
