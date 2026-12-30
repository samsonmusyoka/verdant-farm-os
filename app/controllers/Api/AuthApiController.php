<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\DB;
use App\Core\Validator;
use App\Services\NotificationService;

final class AuthApiController extends ApiController
{
    public function login(): void
    {
        $payload = $this->payload();
        $email = trim((string) ($payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');
        $errors = Validator::validate(['email' => $email, 'password' => $password], ['email' => 'required|email|max:160', 'password' => 'required|max:200']);
        if ($errors) {
            $this->fail('Please correct the highlighted fields.', $errors, 422);
        }
        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            $this->fail($result['message'], [], !empty($result['locked']) ? 429 : 401);
        }
        $this->ok($this->mePayload(), $result['message']);
    }

    public function logout(): void
    {
        Auth::logout();
        $this->ok(null, 'Signed out.');
    }

    public function me(): void
    {
        $this->ok($this->mePayload());
    }

    private function mePayload(): array
    {
        $user = Auth::user();
        $farms = DB::fetchAll('SELECT id, name, currency FROM farms WHERE id IN (' . implode(',', array_fill(0, max(1, count(Auth::farmIds())), '?')) . ') ORDER BY name', Auth::farmIds() ?: [0]);
        return [
            'user' => [
                'id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'],
                'role' => $user['role_name'], 'role_slug' => $user['role_slug'], 'farm_id' => $user['farm_id'] ? (int) $user['farm_id'] : null,
                'is_super_admin' => (int) $user['is_super_admin'] === 1, 'theme' => $user['theme'],
            ],
            'permissions' => array_keys(Auth::permissions()),
            'farms' => $farms,
            'current_farm_id' => Auth::currentFarmId(),
            'csrf_token' => CSRF::token(),
            'unread' => NotificationService::unreadCounts(),
            'impersonating' => Auth::isImpersonating(),
        ];
    }
}
