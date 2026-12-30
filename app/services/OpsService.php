<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Validator;
use PDOException;

/**
 * Metadata-driven CRUD engine shared by OpsController (web),
 * OpsApiController (JSON API) and CSV export.
 */
final class OpsService
{
    /** @var array<string,array<string,mixed>>|null */
    private static ?array $registry = null;
    /** @var array<string,array<int,string>> */
    private static array $optionCache = [];

    /** @return array<string,array<string,mixed>> */
    public static function registry(): array
    {
        if (self::$registry === null) {
            $cfg = require BASE_PATH . '/config/ops.php';
            self::$registry = $cfg['tables'] ?? [];
        }
        return self::$registry;
    }

    public static function tableExists(string $table): bool
    {
        return isset(self::registry()[$table]);
    }

    /** @return array<string,mixed> */
    public static function definition(string $table): array
    {
        if (!self::tableExists($table)) {
            abort(404, 'Unknown data table.');
        }
        return self::registry()[$table];
    }

    public static function permissionFor(string $table, string $action): string
    {
        $def = self::definition($table);
        return (string) ($def['permissions'][$action] ?? $def['permissions']['view'] ?? 'dashboard.view');
    }

    /** @return array<string,array<string,array<string,mixed>>> grouped tables for the data manager */
    public static function groupedTables(): array
    {
        $groups = [];
        foreach (self::registry() as $table => $def) {
            $groups[$def['group'] ?? 'Other'][$table] = $def;
        }
        return $groups;
    }

    /** @return array<string,mixed> validated, cleaned field values ready for persistence */
    public static function extract(string $table, array $input, bool $partial = false): array
    {
        $def = self::definition($table);
        $data = [];
        $truthy = static fn(mixed $v): int => in_array(strtolower((string) $v), ['1', 'on', 'true', 'yes'], true) ? 1 : 0;
        foreach ($def['fields'] as $field => $meta) {
            $type = $meta['type'] ?? 'text';
            if ($type === 'checkbox') {
                if (array_key_exists($field, $input) || !$partial) {
                    $data[$field] = $truthy($input[$field] ?? '0');
                }
                continue;
            }
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $value = is_string($input[$field]) ? trim($input[$field]) : $input[$field];
            if ($value === '' || $value === null) {
                $nullable = str_contains((string) ($meta['rules'] ?? ''), 'nullable');
                $data[$field] = $nullable ? null : ($value === '' ? '' : null);
                continue;
            }
            if (in_array($type, ['number'], true)) {
                $data[$field] = (int) $value;
            } elseif (in_array($type, ['decimal'], true)) {
                $data[$field] = (float) $value;
            } else {
                $data[$field] = $value;
            }
        }
        return $data;
    }

    /** @return array<string,string> */
    public static function validate(string $table, array $data, ?int $ignoreId = null): array
    {
        $def = self::definition($table);
        $rules = [];
        $labels = [];
        foreach ($def['fields'] as $field => $meta) {
            $rule = (string) ($meta['rules'] ?? 'nullable');
            if ($ignoreId !== null && preg_match('/unique:[a-z_]+,[a-z_]+/', $rule)) {
                $rule = preg_replace('/unique:([a-z_]+),([a-z_]+)/', 'unique:$1,$2,' . $ignoreId, $rule);
            }
            $rules[$field] = $rule;
            $labels[$field] = $meta['label'] ?? pretty_label($field);
        }
        $errors = Validator::validate($data, $rules, $labels);
        if (!isset($errors['farm_id']) && !empty($data['farm_id']) && Auth::check() && !in_array((int) $data['farm_id'], Auth::farmIds(), true)) {
            $errors['farm_id'] = 'You do not have access to the selected farm.';
        }
        if ($table === 'farms' && !empty($data['id']) && Auth::check() && !in_array((int) $data['id'], Auth::farmIds(), true)) {
            $errors['id'] = 'You do not have access to this farm.';
        }
        return $errors;
    }

    /** @return array<int,string> id => label for FK dropdowns */
    public static function options(string $table, string $field, string $search = ''): array
    {
        $def = self::definition($table);
        $meta = $def['fields'][$field] ?? null;
        if (!$meta || ($meta['type'] ?? '') !== 'fk') {
            return [];
        }
        $fk = $meta['fk'];
        $fkTable = (string) $fk['table'];
        $labelCol = (string) ($fk['label'] ?? 'name');
        DB::assertIdentifier($fkTable);
        DB::assertIdentifier($labelCol);
        $cacheKey = $fkTable . ':' . $labelCol . ':' . $search;
        if (isset(self::$optionCache[$cacheKey])) {
            return self::$optionCache[$cacheKey];
        }
        $where = [];
        $params = [];
        $targetDef = self::registry()[$fkTable] ?? null;
        if ($targetDef && ($targetDef['scope'] ?? 'global') === 'farm') {
            $farms = Auth::farmIds();
            if (!$farms) {
                return self::$optionCache[$cacheKey] = [];
            }
            $where[] = 'farm_id IN (' . implode(',', array_fill(0, count($farms), '?')) . ')';
            $params = array_merge($params, $farms);
        } elseif ($fkTable === 'farms' && Auth::check()) {
            $farms = Auth::farmIds();
            if (!$farms) {
                return self::$optionCache[$cacheKey] = [];
            }
            $where[] = 'id IN (' . implode(',', array_fill(0, count($farms), '?')) . ')';
            $params = array_merge($params, $farms);
        }
        if ($fkTable === 'users') {
            $where[] = 'is_active = 1';
        }
        if ($search !== '') {
            $where[] = "`$labelCol` LIKE ?";
            $params[] = '%' . $search . '%';
        }
        $sql = "SELECT id, `$labelCol` AS label FROM `$fkTable`" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY `$labelCol` LIMIT 500";
        $rows = DB::fetchAll($sql, $params);
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = (string) $row['label'];
        }
        return self::$optionCache[$cacheKey] = $out;
    }

    /** @return array<string,mixed> field => meta with options injected for FK fields */
    public static function prepareFields(string $table): array
    {
        $def = self::definition($table);
        $fields = $def['fields'];
        foreach ($fields as $name => &$meta) {
            if (($meta['type'] ?? '') === 'fk') {
                $meta['options'] = self::options($table, $name);
            }
        }
        unset($meta);
        return $fields;
    }

    private static function scopeClause(string $table, array &$params): string
    {
        $def = self::definition($table);
        $scope = $def['scope'] ?? 'global';
        $farms = Auth::farmIds();
        if (Auth::user() && (int) (Auth::user()['is_super_admin'] ?? 0) === 1) {
            // Super Admin bypasses farm scoping; task assignee scoping still applies for their own worker view only if lacking tasks.assign (never for super admin).
        }
        if (in_array($scope, ['farm', 'self', 'tasks'], true)) {
            if (Auth::user() && (int) (Auth::user()['is_super_admin'] ?? 0) !== 1) {
                if (!$farms) {
                    return '1 = 0';
                }
                $ph = implode(',', array_fill(0, count($farms), '?'));
                $params = array_merge($params, $farms);
                $clause = $scope === 'self' ? "t.id IN ($ph)" : "t.farm_id IN ($ph)";
            } else {
                $clause = '1 = 1';
            }
            if ($scope === 'tasks' && Auth::check() && !Auth::can('tasks.assign')) {
                $uid = (int) Auth::id();
                $clause .= ' AND EXISTS (SELECT 1 FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ? LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id WHERE ta.task_id = t.id AND (ta.user_id = ? OR cm.employee_id IS NOT NULL))';
                $params[] = $uid;
                $params[] = $uid;
            }
            return $clause;
        }
        return '1 = 1';
    }

    private static function accessibleRow(string $table, int $id): array
    {
        $params = [];
        $clause = self::scopeClause($table, $params);
        $row = DB::fetch("SELECT t.* FROM `$table` t WHERE t.id = ? AND $clause", array_merge([$id], $params));
        if (!$row) {
            abort(404, 'Record not found or outside your farm access.');
        }
        return $row;
    }

    /**
     * Paginated list with search, sort and farm scoping.
     * @return array<string,mixed>
     */
    public static function paginate(string $table, array $query = []): array
    {
        $def = self::definition($table);
        DB::assertIdentifier($table);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = max(5, min(100, (int) ($query['per_page'] ?? 15)));
        $search = trim((string) ($query['q'] ?? ''));
        $sortable = array_merge(['id', 'created_at', 'updated_at'], array_keys($def['fields']));
        $sort = in_array((string) ($query['sort'] ?? ''), $sortable, true) ? (string) $query['sort'] : (string) ($def['default_sort'] ?? 'id');
        $dir = strtolower((string) ($query['dir'] ?? ($def['default_order'] ?? 'asc'))) === 'desc' ? 'DESC' : 'ASC';

        $params = [];
        $where = [self::scopeClause($table, $params)];
        if ($search !== '' && !empty($def['search'])) {
            $parts = [];
            foreach ($def['search'] as $col) {
                DB::assertIdentifier($col);
                $parts[] = "t.`$col` LIKE ?";
                $params[] = '%' . $search . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) DB::fetchColumn("SELECT COUNT(*) FROM `$table` t WHERE $whereSql", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $rows = DB::fetchAll("SELECT t.* FROM `$table` t WHERE $whereSql ORDER BY t.`$sort` $dir, t.id DESC LIMIT $perPage OFFSET $offset", $params);
        $rows = array_map(static fn(array $row): array => self::decorateRow($table, $row), $rows);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage, 'sort' => $sort, 'dir' => strtolower($dir), 'search' => $search];
    }

    private static function decorateRow(string $table, array $row): array
    {
        $def = self::definition($table);
        $display = [];
        foreach ($def['fields'] as $field => $meta) {
            if (!array_key_exists($field, $row)) {
                continue;
            }
            $value = $row[$field];
            $type = $meta['type'] ?? 'text';
            if ($type === 'fk') {
                $opts = self::options($table, $field);
                $display[$field] = $opts[(int) $value] ?? ($value === null ? '—' : '#' . $value);
            } elseif ($type === 'select') {
                $display[$field] = $meta['options'][(string) $value] ?? pretty_label((string) $value);
            } elseif ($type === 'checkbox') {
                $display[$field] = ((int) $value === 1) ? 'Yes' : 'No';
            } elseif ($type === 'date') {
                $display[$field] = fmt_date($value ? (string) $value : null);
            } else {
                $display[$field] = $value;
            }
        }
        $row['_display'] = $display;
        return $row;
    }

    public static function find(string $table, int $id): array
    {
        return self::decorateRow($table, self::accessibleRow($table, $id));
    }

    /** Create a row through the metadata engine and run table-specific hooks. */
    public static function create(string $table, array $input): int
    {
        $def = self::definition($table);
        $data = self::extract($table, $input);
        $errors = self::validate($table, $data);
        if ($errors) {
            throw new \App\Core\ValidationException($errors);
        }
        $id = DB::transaction(static function () use ($table, $data): int {
            if ($table === 'inventory_movements') {
                return self::createMovement($data);
            }
            if ($table === 'feed_allocations') {
                return FeedService::allocate($data);
            }
            $data['created_by'] = Auth::id();
            $data['updated_by'] = Auth::id();
            $id = DB::insert($table, $data);
            if ($table === 'plantings') {
                PlantingService::generateActivities($id);
            } elseif ($table === 'harvests') {
                InventoryService::createHarvestLot($id);
                if (!empty($data['planting_id'])) {
                    DB::update('plantings', ['status' => 'harvested', 'actual_harvest_date' => $data['harvest_date'], 'updated_by' => Auth::id()], 'id = ?', [(int) $data['planting_id']]);
                }
            } elseif ($table === 'purchase_orders' && ($data['status'] ?? '') === 'received') {
                DB::update('purchase_orders', ['status' => 'ordered'], 'id = ?', [$id]);
                InventoryService::receivePurchaseOrder($id);
            }
            if (!in_array($table, ['inventory_movements', 'feed_allocations'], true)) {
                AuditService::log('create', rtrim($table, 's'), $id, null, array_merge($data, ['id' => $id]));
            }
            return $id;
        });
        return $id;
    }

    private static function createMovement(array $data): int
    {
        $item = DB::fetch('SELECT farm_id FROM inventory_items WHERE id = ?', [(int) $data['inventory_item_id']]);
        if (!$item || (int) $item['farm_id'] !== (int) $data['farm_id']) {
            throw new \RuntimeException('The selected inventory item does not belong to the selected farm.');
        }
        $result = InventoryService::adjustStock((int) $data['inventory_item_id'], (string) $data['movement_type'], (float) $data['quantity'], (float) $data['unit_cost'], (string) ($data['reference_type'] ?? 'manual'), !empty($data['reference_id']) ? (int) $data['reference_id'] : null, (string) $data['movement_date'], $data['notes'] ?? null);
        return (int) $result['movement_id'];
    }

    public static function update(string $table, int $id, array $input): void
    {
        $old = self::accessibleRow($table, $id);
        $data = self::extract($table, $input);
        $errors = self::validate($table, $data, $id);
        if ($errors) {
            throw new \App\Core\ValidationException($errors);
        }
        DB::transaction(static function () use ($table, $id, $old, $data): void {
            if ($table === 'inventory_movements') {
                throw new \RuntimeException('Stock movements are immutable. Record a new adjustment instead.');
            }
            if ($table === 'tasks' && ($data['status'] ?? '') === 'completed' && empty($old['completed_at'])) {
                $data['completed_at'] = date('Y-m-d H:i:s');
            }
            $receivedNow = $table === 'purchase_orders' && ($data['status'] ?? '') === 'received' && $old['status'] !== 'received';
            if ($receivedNow) {
                $data['status'] = 'ordered';
            }
            $qtyDelta = 0.0;
            if ($table === 'inventory_items' && array_key_exists('quantity_on_hand', $data)) {
                $qtyDelta = round((float) $data['quantity_on_hand'] - (float) $old['quantity_on_hand'], 3);
                $data['quantity_on_hand'] = (float) $old['quantity_on_hand'];
            }
            $data['updated_by'] = Auth::id();
            DB::update($table, $data, 'id = ?', [$id]);
            if ($table === 'inventory_items' && abs($qtyDelta) > 0.0001) {
                InventoryService::adjustStock($id, 'adjustment', $qtyDelta, (float) ($data['unit_cost'] ?? $old['unit_cost']), 'adjustment', null, date('Y-m-d'), 'Quantity edited via data manager');
            }
            if ($receivedNow) {
                InventoryService::receivePurchaseOrder($id);
            }
            if ($table === 'sales_orders' && ($data['status'] ?? '') === 'paid' && $old['status'] !== 'paid') {
                $exists = DB::fetchColumn("SELECT id FROM transactions WHERE reference_type = 'sale_order' AND reference_id = ? AND type = 'income' LIMIT 1", [$id]);
                if (!$exists && (float) $old['total'] > 0) {
                    $accountId = DB::fetchColumn("SELECT id FROM accounts WHERE farm_id = ? AND type = 'revenue' ORDER BY (code = '4000') DESC, id LIMIT 1", [(int) $old['farm_id']]);
                    if ($accountId) {
                        DB::insert('transactions', [
                            'farm_id' => (int) $old['farm_id'], 'account_id' => (int) $accountId, 'transaction_date' => date('Y-m-d'), 'type' => 'income',
                            'category' => 'crop_sales', 'description' => 'Sales order ' . $old['so_number'] . ' paid', 'amount' => (float) $old['total'],
                            'reference_type' => 'sale_order', 'reference_id' => $id, 'payment_method' => 'bank_transfer', 'created_by' => Auth::id(), 'updated_by' => Auth::id(),
                        ]);
                    }
                }
            }
            AuditService::log('update', rtrim($table, 's'), $id, $old, array_merge($old, $data));
        });
    }

    public static function delete(string $table, int $id): void
    {
        $def = self::definition($table);
        $old = self::accessibleRow($table, $id);
        if ($table === 'inventory_movements') {
            throw new \RuntimeException('Stock movements are immutable and cannot be deleted.');
        }
        if ($table === 'farms' && count(Auth::farmIds()) <= 1) {
            throw new \RuntimeException('You cannot delete your only accessible farm.');
        }
        try {
            DB::delete($table, 'id = ?', [$id]);
        } catch (PDOException $e) {
            if (str_starts_with((string) $e->getCode(), '23')) {
                throw new \RuntimeException('This ' . strtolower($def['singular'] ?? 'record') . ' is referenced by other records and cannot be deleted.');
            }
            throw $e;
        }
        AuditService::log('delete', rtrim($table, 's'), $id, $old, null);
    }

    /**
     * Bulk actions: delete, or change status. Returns count affected.
     * @param int[] $ids
     */
    public static function bulk(string $table, string $action, array $ids, ?string $status = null): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i): bool => $i > 0)));
        if (!$ids) {
            return 0;
        }
        $count = 0;
        foreach ($ids as $id) {
            if ($action === 'delete') {
                self::delete($table, $id);
                $count++;
            } elseif ($action === 'status' && $status !== null && $status !== '') {
                $meta = self::definition($table)['fields']['status'] ?? null;
                if (!$meta || !isset($meta['options'][$status])) {
                    throw new \RuntimeException('Status changes are not supported for this table.');
                }
                $row = self::accessibleRow($table, $id);
                self::update($table, $id, array_merge($row, ['status' => $status]));
                $count++;
            }
        }
        return $count;
    }

    /** Inline edit for a single field; returns the decorated row. */
    public static function inlineUpdate(string $table, int $id, string $field, mixed $value): array
    {
        $def = self::definition($table);
        if (!isset($def['fields'][$field]) || in_array(($def['fields'][$field]['type'] ?? ''), ['fk', 'password'], true)) {
            throw new \RuntimeException('This field cannot be edited inline.');
        }
        $row = self::accessibleRow($table, $id);
        self::update($table, $id, array_merge($row, [$field => $value]));
        return self::find($table, $id);
    }

    /** Export all scoped rows as CSV. */
    public static function exportCsv(string $table, array $query = []): string
    {
        $def = self::definition($table);
        $query['per_page'] = 100;
        // Pull in chunks to avoid memory spikes but cover > 100 rows.
        $params = [];
        $where = self::scopeClause($table, $params);
        $search = trim((string) ($query['q'] ?? ''));
        if ($search !== '' && !empty($def['search'])) {
            $parts = [];
            foreach ($def['search'] as $col) {
                $parts[] = "t.`$col` LIKE ?";
                $params[] = '%' . $search . '%';
            }
            $where .= ' AND (' . implode(' OR ', $parts) . ')';
        }
        $sortable = array_merge(['id', 'created_at'], array_keys($def['fields']));
        $sort = in_array((string) ($query['sort'] ?? ''), $sortable, true) ? (string) $query['sort'] : (string) ($def['default_sort'] ?? 'id');
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $rows = DB::fetchAll("SELECT t.* FROM `$table` t WHERE $where ORDER BY t.`$sort` $dir, t.id ASC LIMIT 10000", $params);
        $fh = fopen('php://temp', 'r+');
        $include = $query['fields'] ?? $def['list'] ?? array_keys($def['fields']);
        $headers = ['id'];
        foreach ($include as $field) {
            if (isset($def['fields'][$field])) {
                $headers[] = $def['fields'][$field]['label'] ?? $field;
            }
        }
        fputcsv($fh, $headers, ',', '"', '');
        foreach ($rows as $row) {
            $row = self::decorateRow($table, $row);
            $line = [$row['id']];
            foreach ($include as $field) {
                if (!isset($def['fields'][$field])) {
                    continue;
                }
                $val = $field === 'farm_id' ? ($row['_display']['farm_id'] ?? $row['farm_id']) : ($row['_display'][$field] ?? $row[$field] ?? '');
                if (is_string($val) && preg_match('/^[=+\-@]/', $val)) {
                    $val = "'" . $val; // CSV formula-injection guard
                }
                $line[] = $val;
            }
            fputcsv($fh, $line, ',', '"', '');
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return "\xEF\xBB\xBF" . $csv;
    }
}
