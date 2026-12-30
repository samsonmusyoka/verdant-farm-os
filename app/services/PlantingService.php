<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

final class PlantingService
{
    /**
     * Auto-generate scheduled field activities from every active protocol step
     * for the crop, offset from the planting date. Returns the number created.
     */
    public static function generateActivities(int $plantingId): int
    {
        $planting = DB::fetch('SELECT * FROM plantings WHERE id = ?', [$plantingId]);
        if (!$planting) {
            throw new \RuntimeException('Planting not found.');
        }
        $existing = (int) DB::fetchColumn('SELECT COUNT(*) FROM field_activities WHERE planting_id = ?', [$plantingId]);
        if ($existing > 0) {
            return 0;
        }
        $protocols = DB::fetchAll('SELECT * FROM activity_protocols WHERE crop_id = ? AND is_active = 1 ORDER BY days_after_planting, id', [(int) $planting['crop_id']]);
        if (!$protocols) {
            return 0;
        }
        $base = strtotime((string) $planting['planting_date']);
        $count = 0;
        foreach ($protocols as $protocol) {
            $scheduled = date('Y-m-d', strtotime('+' . (int) $protocol['days_after_planting'] . ' days', $base));
            DB::insert('field_activities', [
                'farm_id' => (int) $planting['farm_id'], 'planting_id' => $plantingId, 'protocol_id' => (int) $protocol['id'],
                'activity_type_id' => (int) $protocol['activity_type_id'],
                'title' => (string) ($protocol['description'] ?: $protocol['name']),
                'scheduled_date' => $scheduled, 'status' => 'scheduled',
                'notes' => $protocol['instructions'], 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            $count++;
        }
        AuditService::log('create', 'field_activities', $plantingId, null, ['generated' => $count, 'protocol_source' => 'activity_protocols']);
        return $count;
    }

    /** Create a planting and immediately generate its protocol activities. */
    public static function createPlanting(array $data): int
    {
        return DB::transaction(static function () use ($data): int {
            $farmId = (int) $data['farm_id'];
            if (Auth::check() && !in_array($farmId, Auth::farmIds(), true)) {
                throw new \RuntimeException('You do not have access to the selected farm.');
            }
            $plot = DB::fetch('SELECT farm_id, area_ha FROM plots WHERE id = ?', [(int) $data['plot_id']]);
            if (!$plot || (int) $plot['farm_id'] !== $farmId) {
                throw new \RuntimeException('The selected plot does not belong to the selected farm.');
            }
            $season = DB::fetch('SELECT farm_id FROM seasons WHERE id = ?', [(int) $data['season_id']]);
            if (!$season || (int) $season['farm_id'] !== $farmId) {
                throw new \RuntimeException('The selected season does not belong to the selected farm.');
            }
            $crop = DB::fetch('SELECT default_yield_kg_ha FROM crops WHERE id = ?', [(int) $data['crop_id']]);
            $area = (float) $data['area_ha'];
            $expected = $data['expected_yield_kg'] ?? null;
            if (($expected === null || $expected === '') && $crop && $crop['default_yield_kg_ha'] !== null) {
                $expected = round($area * (float) $crop['default_yield_kg_ha'], 2);
            }
            $expectedDate = $data['expected_harvest_date'] ?? null;
            if (!$expectedDate) {
                $days = (int) DB::fetchColumn('SELECT COALESCE(duration_days, 0) FROM crops WHERE id = ?', [(int) $data['crop_id']]);
                if ($days > 0) {
                    $expectedDate = date('Y-m-d', strtotime('+' . $days . ' days', strtotime((string) $data['planting_date'])));
                }
            }
            $id = DB::insert('plantings', [
                'farm_id' => $farmId, 'plot_id' => (int) $data['plot_id'], 'crop_id' => (int) $data['crop_id'], 'season_id' => (int) $data['season_id'],
                'code' => trim((string) $data['code']), 'planting_date' => $data['planting_date'], 'expected_harvest_date' => $expectedDate,
                'area_ha' => $area, 'plant_count' => $data['plant_count'] ?: null, 'status' => $data['status'] ?? 'growing',
                'expected_yield_kg' => $expected, 'notes' => $data['notes'] ?? null, 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            $generated = self::generateActivities($id);
            AuditService::log('create', 'planting', $id, null, array_merge($data, ['id' => $id, 'generated_activities' => $generated]));
            return $id;
        });
    }

    /** Mark a scheduled activity complete. */
    public static function completeActivity(int $activityId, ?string $date = null, ?string $notes = null): array
    {
        $activity = DB::fetch('SELECT * FROM field_activities WHERE id = ?', [$activityId]);
        if (!$activity) {
            throw new \RuntimeException('Field activity not found.');
        }
        if (Auth::check() && !in_array((int) $activity['farm_id'], Auth::farmIds(), true)) {
            throw new \RuntimeException('You do not have access to this activity.');
        }
        $date = $date ?: date('Y-m-d');
        $update = ['status' => 'completed', 'completed_date' => $date, 'updated_by' => Auth::id()];
        if ($notes !== null && trim($notes) !== '') {
            $update['notes'] = trim(((string) $activity['notes']) . "\n" . trim($notes));
        }
        DB::update('field_activities', $update, 'id = ?', [$activityId]);
        AuditService::log('update', 'field_activity', $activityId, ['status' => $activity['status'], 'completed_date' => $activity['completed_date']], ['status' => 'completed', 'completed_date' => $date]);
        return ['id' => $activityId, 'planting_id' => (int) $activity['planting_id'], 'title' => $activity['title']];
    }

    /** Record a harvest, close the planting and auto-create a stock lot. */
    public static function recordHarvest(int $plantingId, array $data): int
    {
        return DB::transaction(static function () use ($plantingId, $data): int {
            $planting = DB::fetch('SELECT * FROM plantings WHERE id = ?', [$plantingId]);
            if (!$planting) {
                throw new \RuntimeException('Planting not found.');
            }
            if (Auth::check() && !in_array((int) $planting['farm_id'], Auth::farmIds(), true)) {
                throw new \RuntimeException('You do not have access to this planting.');
            }
            $lot = trim((string) ($data['lot_number'] ?? ''));
            if ($lot === '') {
                $lot = 'LOT-' . date('Ymd', strtotime((string) $data['harvest_date'])) . '-' . strtoupper(bin2hex(random_bytes(2)));
                while ((int) DB::fetchColumn('SELECT COUNT(*) FROM harvests WHERE lot_number = ?', [$lot]) > 0) {
                    $lot = 'LOT-' . date('Ymd', strtotime((string) $data['harvest_date'])) . '-' . strtoupper(bin2hex(random_bytes(2)));
                }
            }
            $quantity = (float) $data['quantity_kg'];
            $price = (float) ($data['price_per_kg'] ?? 0);
            $harvestId = DB::insert('harvests', [
                'farm_id' => (int) $planting['farm_id'], 'planting_id' => $plantingId, 'plot_id' => (int) $planting['plot_id'],
                'crop_id' => (int) $planting['crop_id'], 'season_id' => (int) $planting['season_id'],
                'harvest_date' => $data['harvest_date'], 'quantity_kg' => $quantity,
                'quality_grade_id' => !empty($data['quality_grade_id']) ? (int) $data['quality_grade_id'] : null,
                'moisture_pct' => ($data['moisture_pct'] ?? '') !== '' ? (float) $data['moisture_pct'] : null,
                'price_per_kg' => $price, 'lot_number' => $lot, 'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            DB::update('plantings', ['status' => 'harvested', 'actual_harvest_date' => $data['harvest_date'], 'updated_by' => Auth::id()], 'id = ?', [$plantingId]);
            $itemId = InventoryService::createHarvestLot($harvestId);
            AuditService::log('create', 'harvest', $harvestId, ['planting_status' => $planting['status']], ['planting_id' => $plantingId, 'quantity_kg' => $quantity, 'lot_number' => $lot, 'inventory_item_id' => $itemId]);
            return $harvestId;
        });
    }
}
