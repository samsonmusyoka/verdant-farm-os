<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\AuditService;
use App\Services\SmsService;

final class SmsController extends Controller
{
    public function index(): void
    {
        $canSend = Auth::can('sms.send');
        $farmScope = $this->farmScope();
        $filters = [
            'audience_type' => (string) ($_GET['audience_type'] ?? 'all'),
            'role_id' => (int) ($_GET['role_id'] ?? 0),
            'farm_id' => (int) ($_GET['farm_id'] ?? 0),
            'user_ids' => array_values(array_unique(array_filter(array_map('intval', (array) ($_GET['user_ids'] ?? []))))),
        ];
        if (!isset(SmsService::audiences()[$filters['audience_type']])) {
            $filters['audience_type'] = 'all';
        }
        $previewed = ($_GET['preview'] ?? '') === '1';
        $preview = null;
        $previewError = '';
        if ($previewed) {
            $parsed = $this->audienceValue($filters);
            $previewError = $parsed['error'];
            if ($previewError === '') {
                $preview = SmsService::preview($filters['audience_type'], $parsed['value'], $farmScope);
            }
        }
        $campaigns = DB::fetchAll(
            'SELECT c.*, u.name AS created_by_name FROM sms_campaigns c LEFT JOIN users u ON u.id = c.created_by ORDER BY c.id DESC LIMIT 25'
        );
        $roles = DB::fetchAll('SELECT id, name FROM roles ORDER BY id');
        $farms = $farmScope === null
            ? DB::fetchAll('SELECT id, name FROM farms ORDER BY name')
            : ($farmScope ? DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . implode(',', array_fill(0, count($farmScope), '?')) . ') ORDER BY name', $farmScope) : []);
        $members = SmsService::resolveAudience('all', '', $farmScope);
        $config = SmsService::config();
        $this->view('admin/sms/index', [
            'title' => 'Bulk SMS',
            'canSend' => $canSend,
            'campaigns' => $campaigns,
            'stats' => SmsService::stats(),
            'filters' => $filters,
            'previewed' => $previewed,
            'preview' => $preview,
            'previewError' => $previewError,
            'audiences' => SmsService::audiences(),
            'roles' => $roles,
            'farms' => $farms,
            'members' => $members,
            'config' => $config,
            'gateway' => SmsService::describeGateway($config),
        ]);
    }

    public function send(): void
    {
        $post = $_POST;
        $title = trim((string) ($post['title'] ?? ''));
        $message = trim((string) ($post['message'] ?? ''));
        $type = (string) ($post['audience_type'] ?? 'all');
        $value = trim((string) ($post['audience_value'] ?? ''));
        $farmScope = $this->farmScope();
        $errors = [];
        if ($title === '' || mb_strlen($title) > 160) {
            $errors['title'] = 'Campaign title is required (max 160 characters).';
        }
        if ($message === '') {
            $errors['message'] = 'Write the SMS message before sending.';
        } elseif (mb_strlen($message) > SmsService::MAX_MESSAGE) {
            $errors['message'] = 'SMS messages can be at most ' . SmsService::MAX_MESSAGE . ' characters.';
        }
        if (!isset(SmsService::audiences()[$type])) {
            $errors['audience_type'] = 'Choose a valid audience.';
        }
        $preview = null;
        if (!$errors) {
            $preview = SmsService::preview($type, $value, $farmScope);
            if ($preview['total'] === 0) {
                $errors['audience_type'] = 'No active members match this audience. Pick another audience or check member phone numbers.';
            } elseif ($preview['valid'] === 0) {
                $errors['audience_type'] = 'None of the selected members have a valid phone number. Update their profiles first.';
            }
        }
        if ($errors) {
            $_SESSION['_old'] = $post;
            $_SESSION['_errors'] = $errors;
            $this->flashError('SMS was not sent. ' . implode(' ', array_slice(array_values($errors), 0, 3)));
            $query = ['preview' => '1', 'audience_type' => $type];
            if ($type === 'role') {
                $query['role_id'] = (int) $value;
            } elseif ($type === 'farm') {
                $query['farm_id'] = (int) $value;
            } elseif ($type === 'users') {
                $query['user_ids'] = array_values(array_filter(array_map('intval', explode(',', $value))));
            }
            $this->redirect('/admin/sms?' . http_build_query($query));
        }
        try {
            $result = SmsService::send($title, $message, $type, $value, $farmScope, Auth::currentFarmId());
            $flash = 'SMS campaign “' . $title . '” processed: ' . $result['sent'] . ' sent, ' . $result['failed'] . ' failed.';
            if ($result['provider'] === 'log') {
                $flash .= ' Log driver is active — messages were recorded in the outbox log, not delivered to handsets.';
            }
            if ($result['sent'] > 0) {
                $this->flashSuccess($flash);
            } else {
                $this->flashError($flash);
            }
            $this->redirect('/admin/sms/' . $result['campaign_id']);
        } catch (\Throwable $e) {
            $this->flashError('SMS could not be sent. Please try again.');
            $this->redirect('/admin/sms');
        }
    }

    public function show(string $id = ''): void
    {
        $campaign = DB::fetch(
            'SELECT c.*, f.name AS farm_name, u.name AS created_by_name
             FROM sms_campaigns c LEFT JOIN farms f ON f.id = c.farm_id LEFT JOIN users u ON u.id = c.created_by
             WHERE c.id = ?',
            [(int) $id]
        );
        if (!$campaign) {
            abort(404, 'SMS campaign not found.');
        }
        $messages = DB::fetchAll('SELECT * FROM sms_messages WHERE campaign_id = ? ORDER BY id', [(int) $id]);
        $this->view('admin/sms/show', [
            'title' => 'SMS campaign',
            'campaign' => $campaign,
            'messages' => $messages,
            'audienceLabel' => SmsService::describeAudience((string) $campaign['audience_type'], $campaign['audience_value'] ?? ''),
        ]);
    }

    public function saveSettings(): void
    {
        $driver = (string) ($_POST['sms_driver'] ?? 'log');
        if (!in_array($driver, ['log', 'http'], true)) {
            $driver = 'log';
        }
        $url = trim((string) ($_POST['sms_api_url'] ?? ''));
        if ($url !== '' && !preg_match('~^https?://~i', $url)) {
            $this->flashError('Gateway URL must start with http:// or https://.');
            $this->redirect('/admin/sms');
        }
        $sender = trim((string) ($_POST['sms_sender_id'] ?? ''));
        if (mb_strlen($sender) > 40) {
            $sender = mb_substr($sender, 0, 40);
        }
        $countryCode = trim((string) ($_POST['sms_country_code'] ?? '+254'));
        if (!preg_match('/^\+\d{1,4}$/', $countryCode)) {
            $countryCode = '+254';
        }
        $oldConfig = SmsService::config();
        SmsService::putSetting('sms_driver', $driver);
        SmsService::putSetting('sms_api_url', $url);
        SmsService::putSetting('sms_sender_id', $sender);
        SmsService::putSetting('sms_country_code', $countryCode);
        $newKey = trim((string) ($_POST['sms_api_key'] ?? ''));
        if ($newKey !== '') {
            SmsService::putSetting('sms_api_key', $newKey);
        } elseif (!empty($_POST['sms_clear_key'])) {
            SmsService::putSetting('sms_api_key', '');
        }
        AuditService::log('update', 'sms_settings', SmsService::FARM_ID,
            ['driver' => $oldConfig['driver'], 'api_url' => $oldConfig['api_url'], 'sender_id' => $oldConfig['sender_id'], 'country_code' => $oldConfig['country_code'], 'api_key_set' => $oldConfig['api_key'] !== ''],
            ['driver' => $driver, 'api_url' => $url, 'sender_id' => $sender, 'country_code' => $countryCode, 'api_key_set' => SmsService::config()['api_key'] !== '']
        );
        $this->flashSuccess('SMS gateway settings saved. Active driver: ' . ($driver === 'log' ? 'Log (outbox only)' : 'HTTP gateway') . '.');
        $this->redirect('/admin/sms');
    }

    /** @return int[]|null Accessible farm ids, or null for super admins (unrestricted). */
    private function farmScope(): ?array
    {
        $user = Auth::user();
        return (int) ($user['is_super_admin'] ?? 0) === 1 ? null : Auth::farmIds();
    }

    /**
     * Turn the audience filters into the stored audience value and validate the selection.
     * @param array{audience_type:string,role_id:int,farm_id:int,user_ids:int[]} $filters
     * @return array{value:string,error:string}
     */
    private function audienceValue(array $filters): array
    {
        $value = '';
        $error = '';
        if ($filters['audience_type'] === 'role') {
            if ($filters['role_id'] <= 0 || !DB::fetchColumn('SELECT id FROM roles WHERE id = ?', [$filters['role_id']])) {
                $error = 'Choose a role to send to.';
            }
            $value = (string) $filters['role_id'];
        } elseif ($filters['audience_type'] === 'farm') {
            $farm = $filters['farm_id'] > 0 ? DB::fetch('SELECT id, name FROM farms WHERE id = ?', [$filters['farm_id']]) : null;
            if (!$farm) {
                $error = 'Choose a farm to send to.';
            } elseif ($this->farmScope() !== null && !in_array($filters['farm_id'], $this->farmScope() ?? [], true)) {
                $error = 'You do not have access to that farm.';
            }
            $value = (string) $filters['farm_id'];
        } elseif ($filters['audience_type'] === 'users') {
            if (!$filters['user_ids']) {
                $error = 'Select at least one member to send to.';
            }
            $value = implode(',', $filters['user_ids']);
        }
        return ['value' => $value, 'error' => $error];
    }
}
