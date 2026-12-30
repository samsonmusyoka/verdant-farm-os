<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\AuditService;
use App\Services\ContentService;

/**
 * Site content & branding editor — public copy, logo and landing-page cards.
 * Values are stored in the settings table (farm 1) and rendered on the next request.
 */
final class ContentController extends Controller
{
    private const LIMITS = [
        'site_name' => 80,
        'site_tagline' => 160,
        'contact_email' => 160,
        'contact_phone' => 40,
        'contact_address' => 160,
        'landing_eyebrow' => 80,
        'landing_title' => 120,
        'landing_title_highlight' => 120,
        'landing_lead' => 400,
        'landing_cta_primary' => 60,
        'landing_cta_secondary' => 60,
        'landing_trust_1' => 90,
        'landing_trust_2' => 90,
        'landing_trust_3' => 90,
        'landing_snapshot_title' => 80,
        'landing_footer' => 240,
        'landing_credit' => 240,
        'app_footer_note' => 160,
        'auth_footer_note' => 160,
        'auth_login_title' => 80,
        'auth_login_lead' => 300,
    ];

    public function index(): void
    {
        $this->view('admin/content', [
            'title' => 'Site content',
            'site' => ContentService::all(),
            'features' => ContentService::features(),
            'snapshotItems' => ContentService::snapshotItems(),
            'logoUrl' => ContentService::logoUrl(),
            'icons' => ContentService::ICONS,
            'errors' => $_SESSION['_errors'] ?? [],
            'canEdit' => Auth::can('settings.update'),
        ]);
        unset($_SESSION['_errors']);
    }

    public function update(): void
    {
        $post = $_POST;
        $errors = [];
        $scalars = [];
        foreach (self::LIMITS as $key => $max) {
            $value = trim((string) ($post[$key] ?? ''));
            if (mb_strlen($value) > $max) {
                $errors[$key] = 'Must be ' . $max . ' characters or fewer.';
            }
            $scalars[$key] = $value;
        }
        if ($scalars['site_name'] === '') {
            $errors['site_name'] = 'Site name is required.';
        }
        if ($scalars['landing_title'] === '') {
            $errors['landing_title'] = 'Hero title is required.';
        }
        if ($scalars['landing_lead'] === '') {
            $errors['landing_lead'] = 'Hero paragraph is required.';
        }
        if ($scalars['auth_login_title'] === '') {
            $errors['auth_login_title'] = 'Login heading is required.';
        }
        if ($scalars['contact_email'] !== '' && !filter_var($scalars['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['contact_email'] = 'Enter a valid email address.';
        }
        $scalars['hide_landing_credit'] = !empty($post['hide_landing_credit']) ? '1' : '0';

        $features = [];
        foreach ((array) ($post['features'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            $icon = (string) ($row['icon'] ?? 'sprout');
            if ($title === '' && $text === '') {
                continue;
            }
            if ($title === '') {
                $errors['features'] = 'Every feature card needs a title.';
                continue;
            }
            if (mb_strlen($title) > 80) {
                $errors['features'] = 'Feature card titles must be 80 characters or fewer.';
                $title = mb_substr($title, 0, 80);
            }
            if (mb_strlen($text) > 400) {
                $errors['features'] = 'Feature card descriptions must be 400 characters or fewer.';
                $text = mb_substr($text, 0, 400);
            }
            $features[] = ['icon' => in_array($icon, ContentService::ICONS, true) ? $icon : 'sprout', 'title' => $title, 'text' => $text];
            if (count($features) >= 12) {
                break;
            }
        }

        $items = [];
        foreach ((array) ($post['snapshot_items'] ?? []) as $item) {
            $item = trim((string) $item);
            if ($item === '') {
                continue;
            }
            if (mb_strlen($item) > 200) {
                $errors['snapshot_items'] = 'Snapshot bullets must be 200 characters or fewer.';
                $item = mb_substr($item, 0, 200);
            }
            $items[] = $item;
            if (count($items) >= 8) {
                break;
            }
        }

        if ($errors) {
            $this->failValidation($errors, $post, 'Site content could not be saved.', '/admin/content');
        }

        $old = [
            'content' => ContentService::all(),
            'features' => ContentService::features(),
            'snapshot_items' => ContentService::snapshotItems(),
            'logo' => ContentService::logoUrl(),
        ];

        ContentService::save($scalars, $features, $items);

        if (!empty($post['remove_logo'])) {
            ContentService::removeLogo();
        }
        $file = request()->file('logo');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $logoError = ContentService::storeLogo($file);
            if ($logoError !== null) {
                $this->flashError($logoError);
            }
        }

        AuditService::log('update', 'site_content', ContentService::FARM_ID, $old, [
            'content' => $scalars,
            'features' => $features,
            'snapshot_items' => $items,
            'logo' => ContentService::logoUrl(),
        ]);
        $this->flashSuccess('Site content saved. Changes are live on the website.');
        $this->redirect('/admin/content');
    }
}
