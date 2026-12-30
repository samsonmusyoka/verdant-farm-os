<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

final class InventoryService
{
    /**
     * Atomically change stock on hand and append an inventory_movements row.
     * Rolls back the stock update if the movement insert fails.
     *
     * @return array{item:array<string,mixed>,movement_id:int,new_quantity:float}
     */
    public static function adjustStock(int $itemId, string $type, float $quantity, float $unitCost = 0.0, string $refType = 'manual', ?int $refId = null, ?string $date = null, ?string $notes = null): array
    {
        if (!in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new \InvalidArgumentException('Invalid movement type.');
        }
        return DB::transaction(static function () use ($itemId, $type, $quantity, $unitCost, $refType, $refId, $date, $notes): array {
            $item = DB::fetch('SELECT * FROM inventory_items WHERE id = ? FOR UPDATE', [$itemId]);
            if (!$item) {
                throw new \RuntimeException('Inventory item not found.');
            }
            if (Auth::check() && !in_array((int) $item['farm_id'], Auth::farmIds(), true)) {
                throw new \RuntimeException('You do not have access to this inventory item.');
            }
            $delta = match ($type) {
                'in' => abs($quantity),
                'out' => -abs($quantity),
                'adjustment' => $quantity,
            };
            if (abs($delta) < 0.0001) {
                throw new \RuntimeException('Quantity must not be zero.');
            }
            $oldQty = (float) $item['quantity_on_hand'];
            $newQty = round($oldQty + $delta, 3);
            if ($newQty < 0) {
                throw new \RuntimeException('Insufficient stock for ' . $item['name'] . ': ' . fmt_num($oldQty, 2) . ' ' . $item['unit'] . ' available.');
            }
            $cost = $unitCost > 0 ? $unitCost : (float) $item['unit_cost'];
            $totalCost = round($delta * $cost, 2);
            $movementId = DB::insert('inventory_movements', [
                'farm_id' => (int) $item['farm_id'],
                'inventory_item_id' => $itemId,
                'movement_type' => $type,
                'quantity' => $type === 'adjustment' ? $delta : abs($quantity),
                'unit_cost' => $cost,
                'total_cost' => $totalCost,
                'reference_type' => mb_substr($refType, 0, 60),
                'reference_id' => $refId,
                'movement_date' => $date ?: date('Y-m-d'),
                'notes' => $notes ? mb_substr($notes, 0, 500) : null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            DB::update('inventory_items', ['quantity_on_hand' => $newQty, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => Auth::id()], 'id = ?', [$itemId]);
            AuditService::log('update', 'inventory_item', $itemId, ['quantity_on_hand' => $oldQty], ['quantity_on_hand' => $newQty, 'movement_id' => $movementId, 'movement_type' => $type]);
            $item['quantity_on_hand'] = $newQty;
            return ['item' => $item, 'movement_id' => $movementId, 'new_quantity' => $newQty];
        });
    }

    /** Receive a purchase order: mark received, add stock for linked lines, post expense. */
    public static function receivePurchaseOrder(int $poId): array
    {
        return DB::transaction(static function () use ($poId): array {
            $po = DB::fetch('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE', [$poId]);
            if (!$po) {
                throw new \RuntimeException('Purchase order not found.');
            }
            if (in_array($po['status'], ['received', 'invoiced', 'paid', 'cancelled'], true)) {
                return ['received' => false, 'message' => 'Purchase order is already ' . $po['status'] . '.'];
            }
            $lines = DB::fetchAll('SELECT * FROM purchase_order_lines WHERE purchase_order_id = ?', [$poId]);
            $stocked = 0;
            foreach ($lines as $line) {
                if (empty($line['inventory_item_id'])) {
                    continue;
                }
                $remaining = (float) $line['quantity'] - (float) $line['received_qty'];
                if ($remaining <= 0) {
                    continue;
                }
                $item = DB::fetch('SELECT id, unit FROM inventory_items WHERE id = ?', [(int) $line['inventory_item_id']]);
                if ($item && strtolower((string) $item['unit']) !== strtolower((string) $line['unit']) && !in_array(strtolower((string) $line['unit']), ['unit', 'units', 'pcs'], true)) {
                    // Units differ (e.g. kg vs L); still receive the numeric quantity and flag it in notes.
                    $notes = 'PO ' . $po['po_number'] . ' receipt (line unit ' . $line['unit'] . ' vs item unit ' . $item['unit'] . ')';
                } else {
                    $notes = 'PO ' . $po['po_number'] . ' receipt';
                }
                self::adjustStock((int) $line['inventory_item_id'], 'in', $remaining, (float) $line['unit_price'], 'purchase_order', $poId, date('Y-m-d'), $notes);
                DB::update('purchase_order_lines', ['received_qty' => $line['quantity'], 'updated_by' => Auth::id()], 'id = ?', [(int) $line['id']]);
                $stocked++;
            }
            DB::update('purchase_orders', ['status' => 'received', 'received_date' => date('Y-m-d'), 'updated_by' => Auth::id()], 'id = ?', [$poId]);

            $existing = DB::fetchColumn("SELECT id FROM transactions WHERE reference_type = 'purchase_order' AND reference_id = ? AND type = 'expense' LIMIT 1", [$poId]);
            if (!$existing && (float) $po['total'] > 0) {
                $accountId = DB::fetchColumn("SELECT id FROM accounts WHERE farm_id = ? AND type = 'expense' ORDER BY (code = '5500') DESC, id LIMIT 1", [(int) $po['farm_id']]);
                if ($accountId) {
                    DB::insert('transactions', [
                        'farm_id' => (int) $po['farm_id'], 'account_id' => (int) $accountId, 'transaction_date' => date('Y-m-d'),
                        'type' => 'expense', 'category' => 'inventory_purchase',
                        'description' => 'Purchase order ' . $po['po_number'] . ' received', 'amount' => (float) $po['total'],
                        'reference_type' => 'purchase_order', 'reference_id' => $poId, 'payment_method' => 'accounts_payable',
                        'created_by' => Auth::id(), 'updated_by' => Auth::id(),
                    ]);
                }
            }

            // Notify farm managers and admins with access to this farm.
            $recipients = DB::fetchAll(
                "SELECT DISTINCT u.id FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN user_farm_access ufa ON ufa.user_id = u.id
                 WHERE u.is_active = 1 AND r.slug IN ('admin','manager') AND (ufa.farm_id = ? OR u.farm_id = ? OR u.is_super_admin = 1)",
                [(int) $po['farm_id'], (int) $po['farm_id']]
            );
            NotificationService::notifyUsers(array_column($recipients, 'id'), 'purchase_order_received', 'Purchase order received: ' . $po['po_number'], $stocked . ' line(s) added to inventory. Total ' . fmt_money((float) $po['total']), '/finance/purchase-orders', (int) $po['farm_id']);
            AuditService::log('update', 'purchase_order', $poId, ['status' => $po['status']], ['status' => 'received', 'received_date' => date('Y-m-d'), 'stocked_lines' => $stocked]);
            return ['received' => true, 'message' => 'Purchase order ' . $po['po_number'] . ' received. ' . $stocked . ' inventory line(s) updated.'];
        });
    }

    /** Create a stock lot for a recorded harvest (inventory item + opening movement). */
    public static function createHarvestLot(int $harvestId): int
    {
        $harvest = DB::fetch(
            'SELECT h.*, c.name AS crop_name, p.farm_id, p.code AS planting_code FROM harvests h JOIN crops c ON c.id = h.crop_id JOIN plantings p ON p.id = h.planting_id WHERE h.id = ?',
            [$harvestId]
        );
        if (!$harvest) {
            throw new \RuntimeException('Harvest not found.');
        }
        $sku = 'LOT-' . strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) $harvest['lot_number']));
        $sku = mb_substr($sku, 0, 40);
        if ((int) DB::fetchColumn('SELECT COUNT(*) FROM inventory_items WHERE sku = ?', [$sku]) > 0) {
            $sku = mb_substr($sku, 0, 30) . '-' . $harvestId;
        }
        $itemId = DB::insert('inventory_items', [
            'farm_id' => (int) $harvest['farm_id'], 'sku' => $sku,
            'name' => 'Harvest lot ' . $harvest['lot_number'] . ' — ' . $harvest['crop_name'],
            'category' => 'harvest_produce', 'unit' => 'kg', 'quantity_on_hand' => (float) $harvest['quantity_kg'],
            'reorder_level' => 0, 'unit_cost' => (float) $harvest['price_per_kg'], 'location' => 'Harvest store',
            'notes' => 'Auto-created from harvest ' . $harvest['lot_number'] . ' (' . $harvest['planting_code'] . ')',
            'created_by' => Auth::id(), 'updated_by' => Auth::id(),
        ]);
        DB::insert('inventory_movements', [
            'farm_id' => (int) $harvest['farm_id'], 'inventory_item_id' => $itemId, 'movement_type' => 'in',
            'quantity' => (float) $harvest['quantity_kg'], 'unit_cost' => (float) $harvest['price_per_kg'],
            'total_cost' => round((float) $harvest['quantity_kg'] * (float) $harvest['price_per_kg'], 2),
            'reference_type' => 'harvest', 'reference_id' => $harvestId, 'movement_date' => $harvest['harvest_date'],
            'notes' => 'Harvest lot ' . $harvest['lot_number'] . ' auto-created', 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
        ]);
        AuditService::log('create', 'inventory_item', $itemId, null, ['sku' => $sku, 'source' => 'harvest', 'harvest_id' => $harvestId]);
        return $itemId;
    }
}
