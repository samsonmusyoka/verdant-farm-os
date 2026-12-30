<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Services\ReportService;

final class ReportController extends Controller
{
    public function index(): void
    {
        $type = (string) ($_GET['type'] ?? 'harvest_summary');
        if (!isset(ReportService::TYPES[$type])) {
            $type = 'harvest_summary';
        }
        $filters = ReportService::filters($_GET);
        $report = ReportService::run($type, $filters);
        $farms = DB::fetchAll('SELECT id, name FROM farms WHERE id IN (' . $this->ph() . ') ORDER BY name', Auth::farmIds() ?: [0]);
        $plots = DB::fetchAll('SELECT id, name FROM plots WHERE farm_id IN (' . $this->ph() . ') ORDER BY name', Auth::farmIds() ?: [0]);
        $crops = DB::fetchAll('SELECT id, name FROM crops ORDER BY name');
        $this->view('reports/index', [
            'title' => 'Reports', 'types' => ReportService::TYPES, 'type' => $type, 'filters' => $filters,
            'report' => $report, 'farms' => $farms, 'plots' => $plots, 'crops' => $crops,
            'canExport' => Auth::can('reports.export'),
        ]);
    }

    public function csv(): void
    {
        $type = (string) ($_GET['type'] ?? 'harvest_summary');
        $report = ReportService::run($type, ReportService::filters($_GET));
        Response::download($report['type'] . '-' . date('Ymd-His') . '.csv', ReportService::csv($report), 'text/csv; charset=utf-8');
    }

    public function pdf(): void
    {
        $type = (string) ($_GET['type'] ?? 'harvest_summary');
        ReportService::pdf(ReportService::run($type, ReportService::filters($_GET)));
    }

    private function ph(): string
    {
        $ids = Auth::farmIds();
        return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
    }
}
