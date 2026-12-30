<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use App\Services\OpsService;
use App\Services\PlantingService;

final class PlantingController extends Controller
{
    public function index(): void
    {
        $result = OpsService::paginate('plantings', $_GET);
        $activities = DB::fetchAll(
            "SELECT fa.*, p.code AS planting_code, at.name AS type_name FROM field_activities fa
             JOIN plantings p ON p.id = fa.planting_id JOIN activity_types at ON at.id = fa.activity_type_id
             WHERE fa.status IN ('scheduled','in_progress') AND fa.farm_id IN (" . $this->farmPlaceholders() . ")
             ORDER BY fa.scheduled_date ASC LIMIT 8",
            Auth::farmIds()
        );
        $counts = ['planned' => 0, 'growing' => 0, 'harvested' => 0, 'failed' => 0];
        foreach (DB::fetchAll('SELECT status, COUNT(*) c FROM plantings WHERE farm_id IN (' . $this->farmPlaceholders() . ') GROUP BY status', Auth::farmIds()) as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        $this->view('plantings/index', [
            'title' => 'Plantings', 'result' => $result, 'upcoming' => $activities, 'counts' => $counts,
            'canCreate' => Auth::can('plantings.create'), 'canUpdate' => Auth::can('plantings.update'),
        ]);
    }

    public function create(): void
    {
        $fields = OpsService::prepareFields('plantings');
        $row = ['farm_id' => $this->currentFarmId(), 'planting_date' => date('Y-m-d'), 'status' => 'planned', 'area_ha' => '', 'code' => 'P-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4))];
        $this->view('plantings/form', ['title' => 'New planting', 'fields' => $fields, 'row' => $row, 'errors' => $_SESSION['_errors'] ?? []]);
        unset($_SESSION['_errors']);
    }

    public function store(): void
    {
        $post = $_POST;
        $data = [
            'farm_id' => (int) ($post['farm_id'] ?? 0), 'plot_id' => (int) ($post['plot_id'] ?? 0),
            'crop_id' => (int) ($post['crop_id'] ?? 0), 'season_id' => (int) ($post['season_id'] ?? 0),
            'code' => trim((string) ($post['code'] ?? '')), 'planting_date' => trim((string) ($post['planting_date'] ?? '')),
            'expected_harvest_date' => trim((string) ($post['expected_harvest_date'] ?? '')) ?: null,
            'area_ha' => trim((string) ($post['area_ha'] ?? '')), 'plant_count' => trim((string) ($post['plant_count'] ?? '')) ?: null,
            'status' => (string) ($post['status'] ?? 'planned'),
            'expected_yield_kg' => trim((string) ($post['expected_yield_kg'] ?? '')) ?: null, 'notes' => trim((string) ($post['notes'] ?? '')) ?: null,
        ];
        $errors = Validator::validate($data, [
            'farm_id' => 'required|integer|exists:farms,id', 'plot_id' => 'required|integer|exists:plots,id',
            'crop_id' => 'required|integer|exists:crops,id', 'season_id' => 'required|integer|exists:seasons,id',
            'code' => 'required|max:40|unique:plantings,code', 'planting_date' => 'required|date',
            'expected_harvest_date' => 'nullable|date', 'area_ha' => 'required|numeric|between:0.01,100000',
            'plant_count' => 'nullable|integer|between:0,100000000', 'status' => 'required|in:planned,growing,harvested,failed',
            'expected_yield_kg' => 'nullable|numeric|between:0,1000000000', 'notes' => 'nullable|max:500',
        ], ['farm_id' => 'Farm', 'plot_id' => 'Plot', 'crop_id' => 'Crop', 'season_id' => 'Season']);
        if ($errors) {
            $this->failValidation($errors, $post, 'Please correct the highlighted fields.', '/crops/plantings/create');
        }
        try {
            $id = PlantingService::createPlanting($data);
            $count = (int) DB::fetchColumn('SELECT COUNT(*) FROM field_activities WHERE planting_id = ?', [$id]);
            $this->flashSuccess('Planting created — ' . $count . ' protocol activities auto-generated.');
            $this->redirect('/crops/plantings/' . $id);
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $_SESSION['_old'] = $post;
            $this->redirect('/crops/plantings/create');
        }
    }

    public function show(string $id = ''): void
    {
        $planting = DB::fetch(
            'SELECT p.*, f.name AS farm_name, pl.name AS plot_name, c.name AS crop_name, c.variety, s.name AS season_name
             FROM plantings p JOIN farms f ON f.id = p.farm_id JOIN plots pl ON pl.id = p.plot_id
             JOIN crops c ON c.id = p.crop_id JOIN seasons s ON s.id = p.season_id WHERE p.id = ?',
            [(int) $id]
        );
        if (!$planting) {
            abort(404, 'Planting not found.');
        }
        $this->requireFarmAccess((int) $planting['farm_id']);
        $activities = DB::fetchAll(
            'SELECT fa.*, at.name AS type_name, u.name AS assignee_name FROM field_activities fa
             JOIN activity_types at ON at.id = fa.activity_type_id LEFT JOIN users u ON u.id = fa.assigned_to
             WHERE fa.planting_id = ? ORDER BY fa.scheduled_date, fa.id',
            [(int) $id]
        );
        $harvests = DB::fetchAll('SELECT h.*, g.name AS grade_name FROM harvests h LEFT JOIN quality_grades g ON g.id = h.quality_grade_id WHERE h.planting_id = ? ORDER BY h.harvest_date DESC', [(int) $id]);
        $inputs = DB::fetchAll('SELECT * FROM input_applications WHERE planting_id = ? ORDER BY application_date DESC', [(int) $id]);
        $grades = DB::fetchAll('SELECT id, name FROM quality_grades ORDER BY id');
        $harvested = array_sum(array_map(static fn(array $h): float => (float) $h['quantity_kg'], $harvests));
        $inputCost = array_sum(array_map(static fn(array $i): float => (float) $i['cost'], $inputs));
        $this->view('plantings/show', [
            'title' => $planting['code'], 'planting' => $planting, 'activities' => $activities,
            'harvests' => $harvests, 'inputs' => $inputs, 'grades' => $grades,
            'harvested' => $harvested, 'inputCost' => $inputCost,
            'canUpdate' => Auth::can('plantings.update'), 'canHarvest' => Auth::can('harvests.create'),
        ]);
    }

    public function completeActivity(string $id = '', string $activityId = ''): void
    {
        try {
            $activity = DB::fetch('SELECT id, planting_id, farm_id FROM field_activities WHERE id = ? AND planting_id = ?', [(int) $activityId, (int) $id]);
            if (!$activity) {
                throw new \RuntimeException('Activity not found for this planting.');
            }
            $this->requireFarmAccess((int) $activity['farm_id']);
            PlantingService::completeActivity((int) $activityId, (string) request()->post('completed_date', '') ?: null, (string) request()->post('notes', '') ?: null);
            $this->flashSuccess('Field activity marked complete.');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        }
        $this->redirect('/crops/plantings/' . (int) $id);
    }

    public function harvest(string $id = ''): void
    {
        $post = $_POST;
        $data = [
            'harvest_date' => trim((string) ($post['harvest_date'] ?? '')),
            'quantity_kg' => trim((string) ($post['quantity_kg'] ?? '')),
            'price_per_kg' => trim((string) ($post['price_per_kg'] ?? '0')),
            'quality_grade_id' => trim((string) ($post['quality_grade_id'] ?? '')),
            'moisture_pct' => trim((string) ($post['moisture_pct'] ?? '')),
            'lot_number' => trim((string) ($post['lot_number'] ?? '')),
            'notes' => trim((string) ($post['notes'] ?? '')) ?: null,
        ];
        $errors = Validator::validate($data, [
            'harvest_date' => 'required|date', 'quantity_kg' => 'required|numeric|between:0.01,1000000000',
            'price_per_kg' => 'required|numeric|between:0,1000000', 'quality_grade_id' => 'nullable|integer|exists:quality_grades,id',
            'moisture_pct' => 'nullable|numeric|between:0,100', 'lot_number' => 'nullable|max:60', 'notes' => 'nullable|max:500',
        ], ['quality_grade_id' => 'Quality grade', 'quantity_kg' => 'Quantity (kg)', 'price_per_kg' => 'Price per kg']);
        if ($data['lot_number'] !== '' && (int) DB::fetchColumn('SELECT COUNT(*) FROM harvests WHERE lot_number = ?', [$data['lot_number']]) > 0) {
            $errors['lot_number'] = 'That lot number is already in use.';
        }
        if ($errors) {
            $this->failValidation($errors, $post, 'Harvest could not be recorded.', '/crops/plantings/' . (int) $id);
        }
        try {
            $harvestId = PlantingService::recordHarvest((int) $id, $data);
            $this->flashSuccess('Harvest recorded, planting closed and a stock lot was created automatically.');
            $this->redirect('/crops/plantings/' . (int) $id . '#harvest-' . $harvestId);
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $_SESSION['_old'] = $post;
            $this->redirect('/crops/plantings/' . (int) $id);
        }
    }

    private function farmPlaceholders(): string
    {
        $farms = Auth::farmIds();
        return $farms ? implode(',', array_fill(0, count($farms), '?')) : 'NULL';
    }
}
