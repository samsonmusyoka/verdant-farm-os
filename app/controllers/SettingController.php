<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\AuditService;
use App\Services\MediaService;

final class SettingController extends Controller
{
    private const KEYS = ['area_unit', 'weight_unit', 'date_format', 'timezone', 'animated_background_default', 'low_data_mode_default', 'notification_defaults'];

    public function index(): void
    {
        $farmId = (int) (Auth::currentFarmId() ?? 1);
        $farm = DB::fetch('SELECT * FROM farms WHERE id = ?', [$farmId]) ?: [];
        $rows = DB::fetchAll('SELECT setting_key, setting_value FROM settings WHERE farm_id = ?', [$farmId]);
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        foreach (self::KEYS as $key) {
            $settings[$key] ??= '';
        }
        $this->view('admin/settings', [
            'title' => 'Settings', 'farm' => $farm, 'farmId' => $farmId, 'settings' => $settings,
            'assets' => MediaService::assets(), 'slots' => MediaService::config()['slots'],
            'timezones' => ['Africa/Nairobi', 'Africa/Kampala', 'Africa/Dar_es_Salaam', 'Africa/Kigali', 'Africa/Lagos', 'Africa/Accra', 'Africa/Johannesburg', 'UTC', 'Europe/London', 'America/New_York'],
            'currencies' => ['USD' => 'USD — US Dollar', 'EUR' => 'EUR — Euro', 'GBP' => 'GBP — Pound Sterling', 'KES' => 'KES — Kenyan Shilling', 'NGN' => 'NGN — Nigerian Naira', 'ZAR' => 'ZAR — South African Rand'],
        ]);
    }

    public function update(): void
    {
        $farmId = (int) (Auth::currentFarmId() ?? 1);
        $farm = DB::fetch('SELECT * FROM farms WHERE id = ?', [$farmId]);
        if (!$farm) {
            abort(404, 'Farm not found.');
        }
        $post = $_POST;
        $errors = [];
        $name = trim((string) ($post['farm_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 160) {
            $errors['farm_name'] = 'Farm name is required (max 160 characters).';
        }
        $currency = (string) ($post['currency'] ?? 'USD');
        if (!in_array($currency, ['USD', 'EUR', 'GBP', 'KES', 'NGN', 'ZAR'], true)) {
            $errors['currency'] = 'Choose a supported currency.';
        }
        $timezone = (string) ($post['timezone'] ?? 'Africa/Nairobi');
        if (!in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            $errors['timezone'] = 'Choose a valid timezone.';
        }
        $dateFormat = (string) ($post['date_format'] ?? 'M j, Y');
        if (!in_array($dateFormat, ['M j, Y', 'd M Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'], true)) {
            $errors['date_format'] = 'Choose a supported date format.';
        }
        $areaUnit = (string) ($post['area_unit'] ?? 'ha');
        if (!in_array($areaUnit, ['ha', 'acres'], true)) {
            $errors['area_unit'] = 'Choose hectares or acres.';
        }
        $weightUnit = (string) ($post['weight_unit'] ?? 'kg');
        if (!in_array($weightUnit, ['kg', 'lb', 'tonnes'], true)) {
            $errors['weight_unit'] = 'Choose a supported weight unit.';
        }
        if ($errors) {
            $this->failValidation($errors, $post, 'Settings could not be saved.', '/admin/settings');
        }
        $old = ['farm' => $farm];
        $update = ['name' => $name, 'currency' => $currency, 'timezone' => $timezone, 'updated_by' => Auth::id()];
        DB::update('farms', $update, 'id = ?', [$farmId]);
        $values = [
            'area_unit' => $areaUnit,
            'weight_unit' => $weightUnit,
            'date_format' => $dateFormat,
            'timezone' => $timezone,
            'animated_background_default' => !empty($post['animated_background_default']) ? '1' : '0',
            'low_data_mode_default' => !empty($post['low_data_mode_default']) ? '1' : '0',
            'notification_defaults' => implode(',', array_values(array_intersect((array) ($post['notification_defaults'] ?? []), ['in_app', 'email']))),
            'farm_name' => $name,
            'currency' => $currency,
        ];
        foreach ($values as $key => $value) {
            MediaService::putSetting($farmId, $key, (string) $value);
        }
        foreach (['hero', 'auth', 'dashboard'] as $slot) {
            $assetId = (int) ($post['media_slot_' . $slot] ?? ($post['media_slot_' . $slot] ?? 0));
            if ($assetId > 0 && DB::fetchColumn('SELECT id FROM media_assets WHERE id = ? AND active = 1', [$assetId])) {
                MediaService::putSetting($farmId, 'media_slot_' . $slot, (string) $assetId);
            }
        }
        // Optional logo upload.
        $file = request()->file('logo');
        if ($file) {
            $error = $this->storeLogo($file);
            if ($error !== null) {
                $this->flashError($error);
            }
        }
        AuditService::log('update', 'settings', $farmId, $old, ['farm' => $update, 'settings' => $values]);
        $this->flashSuccess('Settings saved. Changes are live across the app.');
        $this->redirect('/admin/settings');
    }

    private function storeLogo(array $file): ?string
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
        MediaService::putSetting((int) (Auth::currentFarmId() ?? 1), 'logo_path', '/assets/uploads/' . $newName);
        return null;
    }
}
