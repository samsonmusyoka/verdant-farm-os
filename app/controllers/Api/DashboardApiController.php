<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\CalculationService;

final class DashboardApiController extends ApiController
{
    public function all(): void
    {
        $filters = $this->filters();
        $this->ok([
            'kpis' => CalculationService::kpis($filters),
            'charts' => CalculationService::charts($filters),
            'calculations' => CalculationService::calculations($filters),
            'filters' => $filters,
            'generated_at' => date('c'),
        ]);
    }

    public function kpis(): void
    {
        $this->ok(CalculationService::kpis($this->filters()));
    }

    public function charts(): void
    {
        $this->ok(CalculationService::charts($this->filters()));
    }

    public function calculations(): void
    {
        $this->ok(CalculationService::calculations($this->filters()));
    }
}
