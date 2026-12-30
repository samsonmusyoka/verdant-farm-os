<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

final class FeedService
{
    /** Allocate feed and (optionally) deduct the linked inventory item atomically. */
    public static function allocate(array $data): int
    {
        return DB::transaction(static function () use ($data): int {
            $farmId = (int) $data['farm_id'];
            if (Auth::check() && !in_array($farmId, Auth::farmIds(), true)) {
                throw new \RuntimeException('You do not have access to this farm.');
            }
            $itemId = !empty($data['inventory_item_id']) ? (int) $data['inventory_item_id'] : null;
            if ($itemId) {
                $item = DB::fetch('SELECT farm_id FROM inventory_items WHERE id = ?', [$itemId]);
                if (!$item || (int) $item['farm_id'] !== $farmId) {
                    throw new \RuntimeException('The selected inventory item does not belong to this farm.');
                }
            }
            $quantity = (float) $data['quantity_kg'];
            $cost = (float) $data['cost'];
            $id = DB::insert('feed_allocations', [
                'farm_id' => $farmId,
                'animal_id' => !empty($data['animal_id']) ? (int) $data['animal_id'] : null,
                'livestock_type_id' => !empty($data['livestock_type_id']) ? (int) $data['livestock_type_id'] : null,
                'feed_type_id' => (int) $data['feed_type_id'], 'inventory_item_id' => $itemId,
                'allocation_date' => $data['allocation_date'], 'quantity_kg' => $quantity, 'cost' => $cost,
                'notes' => $data['notes'] ?? null, 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
            ]);
            if ($itemId) {
                InventoryService::adjustStock($itemId, 'out', $quantity, $quantity > 0 ? $cost / $quantity : 0, 'feed_allocation', $id, $data['allocation_date'], 'Feed allocation #' . $id);
            }
            AuditService::log('create', 'feed_allocation', $id, null, array_merge($data, ['id' => $id]));
            return $id;
        });
    }
}
