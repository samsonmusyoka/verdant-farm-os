<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use App\Services\MediaService;
use App\Services\NotificationService;

final class LandingController extends Controller
{
    public function index(): void
    {
        $media = MediaService::forSlot('hero', 1);
        $stats = [
            'farms' => (int) DB::fetchColumn('SELECT COUNT(*) FROM farms WHERE is_active = 1'),
            'hectares' => (float) DB::fetchColumn('SELECT COALESCE(SUM(size_ha),0) FROM farms WHERE is_active = 1'),
            'crops' => (int) DB::fetchColumn('SELECT COUNT(*) FROM crops'),
            'harvest_kg' => (float) DB::fetchColumn('SELECT COALESCE(SUM(quantity_kg),0) FROM harvests WHERE harvest_date >= ?', [date('Y-01-01')]),
            'active_plantings' => (int) DB::fetchColumn("SELECT COUNT(*) FROM plantings WHERE status IN ('growing','planned')"),
            'permissions' => (int) DB::fetchColumn('SELECT COUNT(*) FROM permissions'),
        ];
        $this->view('landing/index', ['title' => 'Farm operations, unified', 'media' => $media, 'stats' => $stats], 'public');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/login', ['title' => 'Sign in', 'media' => MediaService::forSlot('auth', 1)], 'auth');
    }

    public function login(): void
    {
        $request = request();
        $email = trim((string) $request->post('email', ''));
        $password = (string) $request->post('password', '');
        $errors = Validator::validate(['email' => $email, 'password' => $password], ['email' => 'required|email|max:160', 'password' => 'required|max:200']);
        if ($errors) {
            $this->renderLoginError(implode(' ', $errors), $email, 422);
            return;
        }
        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            $this->renderLoginError($result['message'], $email, !empty($result['locked']) ? 429 : 422);
            return;
        }
        $this->flashSuccess($result['message']);
        $this->redirect('/dashboard');
    }

    private function renderLoginError(string $error, string $email, int $status): void
    {
        http_response_code($status);
        $_SESSION['_old'] = ['email' => $email];
        $this->view('auth/login', ['title' => 'Sign in', 'media' => MediaService::forSlot('auth', 1), 'error' => $error], 'auth');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $farms = DB::fetchAll('SELECT id, name FROM farms WHERE is_active = 1 ORDER BY name');
        $this->view('auth/register', ['title' => 'Request access', 'media' => MediaService::forSlot('auth', 1), 'farms' => $farms], 'auth');
    }

    public function register(): void
    {
        $request = request();
        if ((string) $request->post('website', '') !== '') { // honeypot
            $this->redirect('/login');
        }
        $data = [
            'name' => trim((string) $request->post('name', '')),
            'email' => strtolower(trim((string) $request->post('email', ''))),
            'farm_id' => (int) $request->post('farm_id', 0),
            'reason' => trim((string) $request->post('reason', '')),
        ];
        $errors = Validator::validate($data, [
            'name' => 'required|max:120', 'email' => 'required|email|max:160|unique:users,email',
            'farm_id' => 'required|integer|exists:farms,id', 'reason' => 'required|min:10|max:600',
        ], ['farm_id' => 'Farm', 'reason' => 'Reason for access']);
        if ($errors) {
            $_SESSION['_old'] = $data;
            http_response_code(422);
            $this->view('auth/register', ['title' => 'Request access', 'media' => MediaService::forSlot('auth', 1), 'farms' => DB::fetchAll('SELECT id, name FROM farms WHERE is_active = 1 ORDER BY name'), 'errors' => $errors], 'auth');
            return;
        }
        $farmName = (string) DB::fetchColumn('SELECT name FROM farms WHERE id = ?', [$data['farm_id']]);
        NotificationService::notify(1, 'registration_request', 'Access request: ' . $data['name'], $data['email'] . ' requested access to ' . $farmName . '. Reason: ' . $data['reason'], '/admin/users', null, true);
        $this->flashSuccess('Thanks — your access request has been sent to the administrator. You will receive credentials once approved.');
        $this->redirect('/login');
    }

    public function showForgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Reset password', 'media' => MediaService::forSlot('auth', 1)], 'auth');
    }

    public function forgot(): void
    {
        $email = trim((string) request()->post('email', ''));
        $errors = Validator::validate(['email' => $email], ['email' => 'required|email|max:160']);
        if ($errors) {
            $_SESSION['_old'] = ['email' => $email];
            http_response_code(422);
            $this->view('auth/forgot', ['title' => 'Reset password', 'media' => MediaService::forSlot('auth', 1), 'errors' => $errors], 'auth');
            return;
        }
        // Stub: no mail transport is configured. Never disclose whether the address exists.
        $this->flashSuccess('If an account exists for that email, a password reset link will be sent by your farm administrator.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        Auth::logout();
        \flash_set('success', 'You have been signed out securely.');
        $this->redirect('/login');
    }
}
