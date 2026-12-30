<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Auth;
use App\Core\DB;
use App\Services\InventoryService;

echo "== Inventory stock rollback & atomicity ==\n";

// Act as the seeded admin so farm scoping allows farm 1 items.
$admin = DB::fetch("SELECT id FROM users WHERE email = 'admin@verdant.test'");
$_SESSION['user_id'] = (int) $admin['id'];
$_SESSION['farm_id'] = 1;
Auth::reset();

$item = DB::fetch("SELECT * FROM inventory_items WHERE farm_id = 1 AND quantity_on_hand > 10 AND category = 'fertilizer' ORDER BY id LIMIT 1");
if (!$item) {
    $item = DB::fetch('SELECT * FROM inventory_items WHERE farm_id = 1 AND quantity_on_hand > 10 ORDER BY id LIMIT 1');
}
test_assert($item !== null, 'a seeded inventory item with stock exists');
$itemId = (int) $item['id'];
$beforeQty = (float) $item['quantity_on_hand'];

// 1) Over-issuing stock is refused and NOTHING is written.
$movementsBefore = (int) DB::fetchColumn('SELECT COUNT(*) FROM inventory_movements WHERE inventory_item_id = ?', [$itemId]);
$e = test_capture(static fn() => InventoryService::adjustStock($itemId, 'out', $beforeQty + 1000, 0.0, 'manual', null, date('Y-m-d'), 'rollback test'));
test_assert($e instanceof RuntimeException, 'issuing more stock than available throws a RuntimeException');
test_assert(str_contains((string) ($e?->getMessage() ?? ''), 'Insufficient stock'), 'error message explains the insufficient stock');
$afterQty = (float) DB::fetchColumn('SELECT quantity_on_hand FROM inventory_items WHERE id = ?', [$itemId]);
$movementsAfter = (int) DB::fetchColumn('SELECT COUNT(*) FROM inventory_movements WHERE inventory_item_id = ?', [$itemId]);
test_same($beforeQty, $afterQty, 'quantity_on_hand is unchanged after a refused movement');
test_same($movementsBefore, $movementsAfter, 'no movement row is written for a refused movement');

// 2) A failure inside the surrounding transaction rolls the stock change back.
$e = test_capture(static function () use ($itemId): void {
    DB::transaction(static function () use ($itemId): void {
        InventoryService::adjustStock($itemId, 'in', 7, 1.0, 'manual', null, date('Y-m-d'), 'rollback test');
        throw new RuntimeException('simulated downstream failure');
    });
});
test_assert($e instanceof RuntimeException && $e->getMessage() === 'simulated downstream failure', 'simulated downstream failure propagates');
$qtyAfterRollback = (float) DB::fetchColumn('SELECT quantity_on_hand FROM inventory_items WHERE id = ?', [$itemId]);
$movementsAfterRollback = (int) DB::fetchColumn('SELECT COUNT(*) FROM inventory_movements WHERE inventory_item_id = ?', [$itemId]);
test_same($beforeQty, $qtyAfterRollback, 'stock update is rolled back when a later step fails');
test_same($movementsBefore, $movementsAfterRollback, 'movement row is rolled back when a later step fails');

// 3) A valid adjustment updates stock and appends exactly one movement, then we undo it.
$result = InventoryService::adjustStock($itemId, 'in', 3, 2.5, 'manual', null, date('Y-m-d'), 'rollback test (valid)');
test_assert(abs(($result['new_quantity'] ?? 0) - ($beforeQty + 3)) < 0.0001, 'valid stock-in adds the quantity');
$movement = DB::fetch('SELECT * FROM inventory_movements WHERE id = ?', [(int) $result['movement_id']]);
test_assert($movement !== null && $movement['movement_type'] === 'in' && abs((float) $movement['quantity'] - 3.0) < 0.0001, 'movement row records the stock-in');
$undo = InventoryService::adjustStock($itemId, 'out', 3, 2.5, 'manual', null, date('Y-m-d'), 'rollback test (undo)');
test_assert(abs(($undo['new_quantity'] ?? 0) - $beforeQty) < 0.0001, 'reversing the adjustment restores the original quantity');

// Clean up the two test movement rows so the seeded demo data is untouched.
DB::execute('DELETE FROM inventory_movements WHERE id IN (?, ?)', [(int) $result['movement_id'], (int) $undo['movement_id']]);
$finalQty = (float) DB::fetchColumn('SELECT quantity_on_hand FROM inventory_items WHERE id = ?', [$itemId]);
test_same($beforeQty, $finalQty, 'cleanup restores the seeded stock level');

unset($_SESSION['user_id'], $_SESSION['farm_id']);
Auth::reset();

exit(test_summary('Stock rollback'));
