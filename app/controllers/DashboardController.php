<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\CalculationService;
use App\Services\MediaService;
use App\Services\NotificationService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        NotificationService::scanOperationalAlerts();
        $user = Auth::user();
        $filters = [];
        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'kpis' => CalculationService::kpis($filters),
            'charts' => CalculationService::charts($filters),
            'calculations' => CalculationService::calculations($filters),
            'media' => MediaService::forSlot('dashboard'),
            'farmName' => (string) (Auth::farmIds() ? \App\Core\DB::fetchColumn('SELECT name FROM farms WHERE id = ?', [Auth::currentFarmId()]) : ''),
            'user' => $user,
        ], 'app');
    }

    public function switchFarm(): void
    {
        $farmId = (int) request()->post('farm_id', 0);
        if (Auth::switchFarm($farmId)) {
            $this->flashSuccess('Switched farm context.');
        } else {
            $this->flashError('You do not have access to that farm.');
        }
        $this->back('/dashboard');
    }
}
