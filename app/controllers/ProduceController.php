<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;

final class ProduceController extends Controller
{
    private const SCOPES = ['ongoing', 'ready', 'growing', 'harvested', 'all'];

    public function index(): void
    {
        $farms = Auth::farmIds();
        $scope = (string) ($_GET['scope'] ?? 'ongoing');
        if (!in_array($scope, self::SCOPES, true)) {
            $scope = 'ongoing';
        }
        $farmFilter = (int) ($_GET['farm_id'] ?? 0);
        if ($farmFilter > 0 && !in_array($farmFilter, $farms, true)) {
            $farmFilter = 0;
        }
        $rows = [];
        $farmOptions = [];
        if ($farms) {
            $ph = implode(',', array_fill(0, count($farms), '?'));
            $farmOptions = DB::fetchAll("SELECT id, name FROM farms WHERE id IN ($ph) ORDER BY name", $farms);
            $params = $farms;
            $sql = "SELECT p.id, p.code, p.farm_id, p.plot_id, p.crop_id, p.season_id, p.planting_date, p.expected_harvest_date,
                           p.actual_harvest_date, p.area_ha, p.plant_count, p.status, p.expected_yield_kg, p.notes,
                           f.name AS farm_name, pl.name AS plot_name, c.name AS crop_name, c.variety AS crop_variety,
                           c.unit AS crop_unit, s.name AS season_name,
                           COALESCE((SELECT SUM(h.quantity_kg) FROM harvests h WHERE h.planting_id = p.id), 0) AS harvested_kg
                    FROM plantings p
                    JOIN farms f ON f.id = p.farm_id
                    JOIN plots pl ON pl.id = p.plot_id
                    JOIN crops c ON c.id = p.crop_id
                    LEFT JOIN seasons s ON s.id = p.season_id
                    WHERE p.farm_id IN ($ph)";
            if ($farmFilter > 0) {
                $sql .= ' AND p.farm_id = ?';
                $params[] = $farmFilter;
            }
            $sql .= " ORDER BY FIELD(p.status, 'growing', 'planned', 'harvested', 'failed'), p.expected_harvest_date IS NULL, p.expected_harvest_date ASC, p.id DESC";
            $rows = DB::fetchAll($sql, $params);
        }
        $todayTs = strtotime(date('Y-m-d'));
        $items = [];
        $counts = ['ongoing' => 0, 'ready_now' => 0, 'ready_soon' => 0, 'late' => 0, 'harvested' => 0, 'all' => count($rows)];
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            $expectedTs = !empty($row['expected_harvest_date']) ? strtotime((string) $row['expected_harvest_date']) : null;
            $plantedTs = !empty($row['planting_date']) ? strtotime((string) $row['planting_date']) : null;
            $daysLeft = $expectedTs !== null ? (int) round(($expectedTs - $todayTs) / 86400) : null;

            $progress = 0;
            if (in_array($status, ['harvested', 'failed'], true)) {
                $progress = 100;
            } elseif ($plantedTs !== null && $expectedTs !== null && $expectedTs > $plantedTs) {
                $progress = (int) floor((($todayTs - $plantedTs) / ($expectedTs - $plantedTs)) * 100);
            } elseif ($status === 'growing') {
                $progress = 50;
            }
            $progress = max(0, min(100, $progress));

            if ($status === 'harvested') {
                $readiness = 'harvested';
                $readinessLabel = 'Harvested';
                $tone = 'ok';
            } elseif ($status === 'failed') {
                $readiness = 'failed';
                $readinessLabel = 'Failed';
                $tone = 'bad';
            } elseif ($status === 'planned') {
                $readiness = 'planned';
                $readinessLabel = 'Planned';
                $tone = 'neutral';
            } elseif ($daysLeft === null) {
                $readiness = 'growing';
                $readinessLabel = 'Growing';
                $tone = 'neutral';
            } elseif ($daysLeft < 0) {
                $readiness = 'late';
                $readinessLabel = 'Harvest window passed';
                $tone = 'bad';
            } elseif ($daysLeft <= 3) {
                $readiness = 'ready_now';
                $readinessLabel = $daysLeft === 0 ? 'Ready today' : 'Ready now';
                $tone = 'ok';
            } elseif ($daysLeft <= 14) {
                $readiness = 'ready_soon';
                $readinessLabel = 'Ready soon';
                $tone = 'warn';
            } else {
                $readiness = 'growing';
                $readinessLabel = 'Growing';
                $tone = 'neutral';
            }

            if (in_array($status, ['planned', 'growing'], true)) {
                $counts['ongoing']++;
            }
            if ($status === 'harvested') {
                $counts['harvested']++;
            }
            if ($readiness === 'ready_now') {
                $counts['ready_now']++;
            } elseif ($readiness === 'ready_soon') {
                $counts['ready_soon']++;
            } elseif ($readiness === 'late') {
                $counts['late']++;
            }

            $keep = match ($scope) {
                'ongoing' => in_array($status, ['planned', 'growing'], true),
                'ready' => in_array($readiness, ['ready_now', 'ready_soon', 'late'], true),
                'growing' => $readiness === 'growing',
                'harvested' => $status === 'harvested',
                default => true,
            };
            if (!$keep) {
                continue;
            }
            $item = $row;
            $item['days_left'] = $daysLeft;
            $item['progress'] = $progress;
            $item['readiness'] = $readiness;
            $item['readiness_label'] = $readinessLabel;
            $item['tone'] = $tone;
            $items[] = $item;
        }
        $this->view('produce/index', [
            'title' => 'Produce tracker',
            'items' => $items,
            'counts' => $counts,
            'scope' => $scope,
            'farmFilter' => $farmFilter,
            'farmOptions' => $farmOptions,
            'today' => date('Y-m-d'),
        ]);
    }
}
