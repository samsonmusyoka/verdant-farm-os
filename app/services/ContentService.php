<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Editable site content, branding and public copy.
 * Values live as `content_*` rows in the settings table (primary farm id 1) and
 * fall back to the defaults below, so a fresh install matches the original design.
 */
final class ContentService
{
    public const FARM_ID = 1;

    /** Icon names accepted for feature cards (mirrors helpers.php icon()). */
    public const ICONS = [
        'sprout', 'leaf', 'cow', 'wallet', 'shield', 'tractor', 'box', 'chart', 'calendar', 'check',
        'users', 'map', 'basket', 'film', 'home', 'database', 'megaphone', 'mail', 'clock', 'receipt',
        'sliders', 'history', 'user', 'eye', 'refresh', 'pin', 'send',
    ];

    /** @var array<string,string>|null */
    private static ?array $rows = null;

    /** @return array<string,string> */
    public static function defaults(): array
    {
        $name = (string) config('app.name', 'Verdant Farm OS');
        return [
            'site_name' => $name,
            'site_tagline' => (string) config('app.tagline', 'Every acre. Every animal. One living dashboard.'),
            'contact_email' => '',
            'contact_phone' => '',
            'contact_address' => '',
            'landing_eyebrow' => 'Agri-tech operations platform',
            'landing_title' => 'Run the whole farm from',
            'landing_title_highlight' => 'one living dashboard.',
            'landing_lead' => $name . ' connects crops, livestock, inventories, equipment, finance, people and field tasks — so every acre, every animal and every dollar is visible in real time.',
            'landing_cta_primary' => 'Sign in to your farm',
            'landing_cta_secondary' => 'Request access',
            'landing_trust_1' => 'Role-based access · 63 permissions',
            'landing_trust_2' => '10 live KPIs · 7 real-time charts',
            'landing_trust_3' => 'Protocol-driven field activities',
            'landing_snapshot_title' => 'Live farm snapshot',
            'landing_footer' => '',
            'landing_credit' => '',
            'hide_landing_credit' => '0',
            'app_footer_note' => '',
            'auth_footer_note' => 'Secure session · CSRF protected · Role-based access.',
            'auth_login_title' => 'Welcome back',
            'auth_login_lead' => 'Sign in to manage crops, livestock, finance and field teams across your farms.',
        ];
    }

    /** @return array<int,array{icon:string,title:string,text:string}> */
    public static function defaultFeatures(): array
    {
        return [
            ['icon' => 'sprout', 'title' => 'Crops & plantings', 'text' => 'Plot registry, season planning, lifecycle stages, protocol activities, input applications and harvest lots.'],
            ['icon' => 'cow', 'title' => 'Livestock', 'text' => 'Animal registry with auto tags, health, breeding, production and feed allocations that deduct stock.'],
            ['icon' => 'wallet', 'title' => 'Finance', 'text' => 'Accounts, transactions, budgets, purchase orders and multi-line sales orders linked to harvest lots.'],
            ['icon' => 'shield', 'title' => 'Secure by design', 'text' => 'Prepared statements, CSRF tokens, login throttling, audit trail, role matrix and per-user overrides.'],
        ];
    }

    /** @return array<int,string> */
    public static function defaultSnapshotItems(): array
    {
        return [
            'Protocol templates that auto-schedule field work for every planting.',
            'Stock ledger — every movement in, out or adjustment is recorded and traceable.',
            'Harvest to lot — closing a planting creates a stock lot automatically.',
            'PDF & CSV reports for harvest, P&L, cost per crop, inventory, tasks and livestock.',
        ];
    }

    /** @return array<string,string> */
    private static function stored(): array
    {
        if (self::$rows === null) {
            $rows = [];
            try {
                foreach (DB::fetchAll("SELECT setting_key, setting_value FROM settings WHERE farm_id = ? AND setting_key LIKE 'content\\_%'", [self::FARM_ID]) as $row) {
                    $rows[substr((string) $row['setting_key'], 8)] = (string) $row['setting_value'];
                }
            } catch (\Throwable $e) {
                $rows = [];
            }
            self::$rows = $rows;
        }
        return self::$rows;
    }

    /** @return array<string,string> */
    public static function all(): array
    {
        return array_merge(self::defaults(), self::stored());
    }

    public static function get(string $key): string
    {
        $all = self::all();
        return (string) ($all[$key] ?? '');
    }

    public static function siteName(): string
    {
        $name = trim(self::get('site_name'));
        return $name !== '' ? $name : (string) config('app.name', 'Verdant Farm OS');
    }

    public static function tagline(): string
    {
        return self::get('site_tagline');
    }

    /** @return array<int,array{icon:string,title:string,text:string}> */
    public static function features(): array
    {
        $decoded = json_decode((string) (self::stored()['landing_features'] ?? ''), true);
        if (!is_array($decoded)) {
            $decoded = self::defaultFeatures();
        }
        $out = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $icon = (string) ($item['icon'] ?? 'sprout');
            $out[] = [
                'icon' => in_array($icon, self::ICONS, true) ? $icon : 'sprout',
                'title' => $title,
                'text' => trim((string) ($item['text'] ?? '')),
            ];
        }
        return $out;
    }

    /** @return array<int,string> */
    public static function snapshotItems(): array
    {
        $decoded = json_decode((string) (self::stored()['landing_snapshot_items'] ?? ''), true);
        if (!is_array($decoded)) {
            $decoded = self::defaultSnapshotItems();
        }
        $items = [];
        foreach ($decoded as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $items[] = $item;
            }
        }
        return $items;
    }

    /** Custom logo path (relative URL) or null when the default leaf mark is in use. */
    public static function logoUrl(): ?string
    {
        try {
            $path = trim((string) DB::fetchColumn('SELECT setting_value FROM settings WHERE farm_id = ? AND setting_key = ?', [self::FARM_ID, 'logo_path']));
        } catch (\Throwable $e) {
            return null;
        }
        if ($path === '' || $path === '/assets/img/logo-mark.svg') {
            return null;
        }
        return preg_match('~^/assets/[A-Za-z0-9._/-]+$~', $path) ? $path : null;
    }

    /** Inner HTML of the brand mark: custom logo image or the default leaf icon. */
    public static function brandMark(): string
    {
        $logo = self::logoUrl();
        if ($logo !== null) {
            return '<img class="brand-logo" src="' . e(url($logo)) . '" alt="">';
        }
        return icon('leaf');
    }

    /**
     * @param array<string,string> $scalars
     * @param array<int,array{icon:string,title:string,text:string}> $features
     * @param array<int,string> $items
     */
    public static function save(array $scalars, array $features, array $items): void
    {
        foreach ($scalars as $key => $value) {
            MediaService::putSetting(self::FARM_ID, 'content_' . $key, (string) $value);
        }
        MediaService::putSetting(self::FARM_ID, 'content_landing_features', (string) json_encode(array_values($features), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        MediaService::putSetting(self::FARM_ID, 'content_landing_snapshot_items', (string) json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        self::$rows = null;
    }

    /** Store an uploaded logo image and point logo_path at it. Returns an error message or null. */
    public static function storeLogo(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return 'Logo upload failed.';
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return 'Logo must be a JPG, PNG or WebP image.';
        }
        if ((int) $file['size'] > (int) config('uploads.max_image', 3 * 1024 * 1024)) {
            return 'Logo is too large (max 3 MB).';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Logo content does not match its extension.';
        }
        $newName = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.' . $ext;
        $dir = BASE_PATH . '/public/assets/uploads';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $newName)) {
            return 'Could not store the uploaded logo.';
        }
        MediaService::putSetting(self::FARM_ID, 'logo_path', '/assets/uploads/' . $newName);
        return null;
    }

    /** Revert to the default leaf brand mark. */
    public static function removeLogo(): void
    {
        MediaService::putSetting(self::FARM_ID, 'logo_path', '');
    }
}
