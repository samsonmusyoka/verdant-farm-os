<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;

final class ReportService
{
    public const TYPES = [
        'harvest_summary' => 'Harvest summary',
        'financial_pnl' => 'Financial P&L',
        'cost_per_crop' => 'Cost-per-crop analysis',
        'inventory_movement' => 'Inventory movement',
        'task_completion' => 'Task completion',
        'livestock_production' => 'Livestock production',
    ];

    /** Normalise and whitelist report filters. */
    public static function filters(array $input): array
    {
        $dateFrom = self::validDate($input['date_from'] ?? null) ?? date('Y-01-01');
        $dateTo = self::validDate($input['date_to'] ?? null) ?? date('Y-m-d');
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'farm_id' => !empty($input['farm_id']) ? (int) $input['farm_id'] : null,
            'plot_id' => !empty($input['plot_id']) ? (int) $input['plot_id'] : null,
            'crop_id' => !empty($input['crop_id']) ? (int) $input['crop_id'] : null,
        ];
    }

    private static function validDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $dt && $dt->format('Y-m-d') === $value ? $value : null;
    }

    /** @return array<string,mixed> */
    public static function run(string $type, array $filters): array
    {
        if (!isset(self::TYPES[$type])) {
            $type = 'harvest_summary';
        }
        $farms = CalculationService::farmIds($filters);
        $ph = implode(',', array_fill(0, max(1, count($farms)), '?'));
        $from = $filters['date_from'];
        $to = $filters['date_to'];
        $farmName = !empty($filters['farm_id']) ? (string) DB::fetchColumn('SELECT name FROM farms WHERE id = ?', [(int) $filters['farm_id']]) : 'All accessible farms';

        $result = match ($type) {
            'financial_pnl' => self::financialPnl($farms, $ph, $from, $to),
            'cost_per_crop' => self::costPerCrop($farms, $ph, $from, $to),
            'inventory_movement' => self::inventoryMovement($farms, $ph, $from, $to),
            'task_completion' => self::taskCompletion($farms, $ph, $from, $to),
            'livestock_production' => self::livestockProduction($farms, $ph, $from, $to),
            default => self::harvestSummary($farms, $ph, $from, $to, $filters),
        };
        return array_merge([
            'type' => $type,
            'title' => self::TYPES[$type],
            'subtitle' => $farmName . ' · ' . fmt_date($from) . ' – ' . fmt_date($to),
            'filters' => $filters,
        ], $result);
    }

    private static function harvestSummary(array $farms, string $ph, string $from, string $to, array $filters): array
    {
        $sql = "SELECT h.harvest_date, f.name AS farm, p.name AS plot, c.name AS crop, h.lot_number, h.quantity_kg, pl.area_ha, COALESCE(g.name,'Ungraded') AS grade, h.price_per_kg, ROUND(h.quantity_kg * h.price_per_kg, 2) AS value
                FROM harvests h JOIN farms f ON f.id = h.farm_id JOIN plots p ON p.id = h.plot_id JOIN crops c ON c.id = h.crop_id
                JOIN plantings pl ON pl.id = h.planting_id LEFT JOIN quality_grades g ON g.id = h.quality_grade_id
                WHERE h.farm_id IN ($ph) AND h.harvest_date BETWEEN ? AND ?";
        $params = array_merge($farms, [$from, $to]);
        if (!empty($filters['plot_id'])) {
            $sql .= ' AND h.plot_id = ?';
            $params[] = (int) $filters['plot_id'];
        }
        if (!empty($filters['crop_id'])) {
            $sql .= ' AND h.crop_id = ?';
            $params[] = (int) $filters['crop_id'];
        }
        $sql .= ' ORDER BY h.harvest_date DESC, h.id DESC';
        $rows = DB::fetchAll($sql, $params);
        $qty = array_sum(array_map(static fn(array $r): float => (float) $r['quantity_kg'], $rows));
        $value = array_sum(array_map(static fn(array $r): float => (float) $r['value'], $rows));
        $area = array_sum(array_map(static fn(array $r): float => (float) $r['area_ha'], $rows));
        $avgYield = $area > 0 ? $qty / $area : 0;
        return [
            'columns' => ['harvest_date' => 'Harvest date', 'farm' => 'Farm', 'plot' => 'Plot', 'crop' => 'Crop', 'lot_number' => 'Lot', 'quantity_kg' => 'Quantity (kg)', 'area_ha' => 'Area (ha)', 'grade' => 'Grade', 'price_per_kg' => 'Price/kg', 'value' => 'Value'],
            'rows' => $rows,
            'totals' => ['quantity_kg' => $qty, 'value' => $value, 'area_ha' => $area],
            'cards' => [
                ['label' => 'Harvested quantity', 'value' => fmt_num($qty) . ' kg'],
                ['label' => 'Harvest value', 'value' => fmt_money($value)],
                ['label' => 'Weighted yield', 'value' => fmt_num($avgYield) . ' kg/ha'],
                ['label' => 'Harvest lots', 'value' => (string) count($rows)],
            ],
            'chart' => ['labels' => array_column($rows, 'lot_number'), 'values' => array_map(static fn(array $r): float => (float) $r['quantity_kg'], $rows), 'label' => 'Harvest kg by lot'],
        ];
    }

    private static function financialPnl(array $farms, string $ph, string $from, string $to): array
    {
        $rows = DB::fetchAll(
            "SELECT type, category, COUNT(*) AS transactions, ROUND(SUM(amount),2) AS total FROM transactions
             WHERE farm_id IN ($ph) AND type IN ('income','expense') AND transaction_date BETWEEN ? AND ? GROUP BY type, category ORDER BY type DESC, total DESC",
            array_merge($farms, [$from, $to])
        );
        $revenue = 0.0;
        $expenses = 0.0;
        foreach ($rows as &$row) {
            $row['type_label'] = pretty_label($row['type']);
            $row['category_label'] = pretty_label($row['category']);
            if ($row['type'] === 'income') {
                $revenue += (float) $row['total'];
            } else {
                $expenses += (float) $row['total'];
            }
        }
        unset($row);
        $net = $revenue - $expenses;
        return [
            'columns' => ['type_label' => 'Type', 'category_label' => 'Category', 'transactions' => 'Transactions', 'total' => 'Total'],
            'rows' => $rows,
            'totals' => ['revenue' => $revenue, 'expenses' => $expenses, 'net' => $net],
            'cards' => [
                ['label' => 'Total revenue', 'value' => fmt_money($revenue)],
                ['label' => 'Total expenses', 'value' => fmt_money($expenses)],
                ['label' => 'Net profit', 'value' => fmt_money($net)],
                ['label' => 'Net margin', 'value' => ($revenue > 0 ? number_format(($net / $revenue) * 100, 1) : '0.0') . '%'],
            ],
            'chart' => ['labels' => array_column($rows, 'category_label'), 'values' => array_map(static fn(array $r): float => (float) $r['total'], $rows), 'label' => 'Amount by category'],
        ];
    }

    private static function costPerCrop(array $farms, string $ph, string $from, string $to): array
    {
        $inputs = DB::fetchAll(
            "SELECT c.id crop_id, c.name crop, SUM(ia.cost) input_cost,
                SUM(CASE WHEN ia.input_type = 'seed' THEN ia.cost ELSE 0 END) seed_cost,
                SUM(CASE WHEN ia.input_type = 'fertilizer' THEN ia.cost ELSE 0 END) fertilizer_cost,
                SUM(CASE WHEN ia.input_type = 'chemical' THEN ia.cost ELSE 0 END) chemical_cost,
                SUM(CASE WHEN ia.input_type = 'labour' THEN ia.cost ELSE 0 END) labour_cost,
                SUM(CASE WHEN ia.input_type = 'other' THEN ia.cost ELSE 0 END) other_cost
             FROM input_applications ia JOIN plantings p ON p.id = ia.planting_id JOIN crops c ON c.id = p.crop_id
             WHERE ia.farm_id IN ($ph) AND ia.application_date BETWEEN ? AND ? GROUP BY c.id, c.name ORDER BY c.name",
            array_merge($farms, [$from, $to])
        );
        $harvestRows = DB::fetchAll(
            "SELECT crop_id, SUM(quantity_kg) kg FROM harvests WHERE farm_id IN ($ph) AND harvest_date BETWEEN ? AND ? GROUP BY crop_id",
            array_merge($farms, [$from, $to])
        );
        $kgByCrop = array_column($harvestRows, 'kg', 'crop_id');
        $total = 0.0;
        foreach ($inputs as &$row) {
            $kg = (float) ($kgByCrop[$row['crop_id']] ?? 0);
            $row['harvested_kg'] = $kg;
            $row['cost_per_kg'] = $kg > 0 ? round((float) $row['input_cost'] / $kg, 2) : null;
            $row['input_cost'] = round((float) $row['input_cost'], 2);
            $total += (float) $row['input_cost'];
        }
        unset($row);
        return [
            'columns' => ['crop' => 'Crop', 'seed_cost' => 'Seed', 'fertilizer_cost' => 'Fertilizer', 'chemical_cost' => 'Chemical', 'labour_cost' => 'Labour', 'other_cost' => 'Other', 'input_cost' => 'Total input cost', 'harvested_kg' => 'Harvested (kg)', 'cost_per_kg' => 'Cost per kg'],
            'rows' => $inputs,
            'totals' => ['input_cost' => $total],
            'cards' => [
                ['label' => 'Direct input spend', 'value' => fmt_money($total)],
                ['label' => 'Crops analysed', 'value' => (string) count($inputs)],
                ['label' => 'Harvested quantity', 'value' => fmt_num(array_sum(array_map('floatval', $kgByCrop))) . ' kg'],
                ['label' => 'Blended cost per kg', 'value' => array_sum(array_map('floatval', $kgByCrop)) > 0 ? fmt_money($total / array_sum(array_map('floatval', $kgByCrop))) : '—'],
            ],
            'chart' => ['labels' => array_column($inputs, 'crop'), 'values' => array_map(static fn(array $r): float => (float) $r['input_cost'], $inputs), 'label' => 'Input cost by crop'],
        ];
    }

    private static function inventoryMovement(array $farms, string $ph, string $from, string $to): array
    {
        $rows = DB::fetchAll(
            "SELECT m.movement_date, f.name AS farm, i.name AS item, i.unit, m.movement_type, m.quantity, m.unit_cost, m.total_cost, COALESCE(m.reference_type,'—') AS reference, m.notes
             FROM inventory_movements m JOIN farms f ON f.id = m.farm_id JOIN inventory_items i ON i.id = m.inventory_item_id
             WHERE m.farm_id IN ($ph) AND m.movement_date BETWEEN ? AND ? ORDER BY m.movement_date DESC, m.id DESC",
            array_merge($farms, [$from, $to])
        );
        $inValue = 0.0;
        $outValue = 0.0;
        $netQty = 0.0;
        foreach ($rows as &$row) {
            if ($row['movement_type'] === 'in') {
                $inValue += (float) $row['total_cost'];
                $netQty += (float) $row['quantity'];
            } elseif ($row['movement_type'] === 'out') {
                $outValue += (float) $row['total_cost'];
                $netQty -= (float) $row['quantity'];
            } else {
                $netQty += (float) $row['quantity'];
            }
        }
        unset($row);
        return [
            'columns' => ['movement_date' => 'Date', 'farm' => 'Farm', 'item' => 'Item', 'movement_type' => 'Type', 'quantity' => 'Qty', 'unit' => 'Unit', 'unit_cost' => 'Unit cost', 'total_cost' => 'Value', 'reference' => 'Reference', 'notes' => 'Notes'],
            'rows' => $rows,
            'totals' => ['in_value' => $inValue, 'out_value' => $outValue, 'net_qty' => $netQty],
            'cards' => [
                ['label' => 'Movements', 'value' => (string) count($rows)],
                ['label' => 'Stock in value', 'value' => fmt_money($inValue)],
                ['label' => 'Stock out value', 'value' => fmt_money($outValue)],
                ['label' => 'Net quantity moved', 'value' => fmt_num($netQty, 2)],
            ],
            'chart' => ['labels' => ['Stock in', 'Stock out'], 'values' => [$inValue, $outValue], 'label' => 'Movement value'],
        ];
    }

    private static function taskCompletion(array $farms, string $ph, string $from, string $to): array
    {
        $rows = DB::fetchAll(
            "SELECT t.due_date, f.name AS farm, t.title, t.category, t.priority, t.status,
                COALESCE((SELECT GROUP_CONCAT(DISTINCT COALESCE(u.name, c.name) ORDER BY COALESCE(u.name, c.name) SEPARATOR ', ')
                          FROM task_assignments ta LEFT JOIN users u ON u.id = ta.user_id LEFT JOIN crews c ON c.id = ta.crew_id WHERE ta.task_id = t.id), 'Unassigned') AS assignees
             FROM tasks t JOIN farms f ON f.id = t.farm_id WHERE t.farm_id IN ($ph) AND t.due_date BETWEEN ? AND ? ORDER BY t.due_date, t.id",
            array_merge($farms, [$from, $to])
        );
        $counts = ['pending' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($rows as &$row) {
            $row['priority_label'] = pretty_label($row['priority']);
            $row['status_label'] = pretty_label($row['status']);
            $row['overdue'] = in_array($row['status'], ['pending', 'in_progress'], true) && $row['due_date'] < date('Y-m-d') ? 'Yes' : 'No';
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
        }
        unset($row);
        $total = count($rows);
        $rate = $total > 0 ? ($counts['completed'] / $total) * 100 : 0.0;
        return [
            'columns' => ['due_date' => 'Due date', 'farm' => 'Farm', 'title' => 'Task', 'category' => 'Category', 'priority_label' => 'Priority', 'status_label' => 'Status', 'assignees' => 'Assignees', 'overdue' => 'Overdue'],
            'rows' => $rows,
            'totals' => $counts,
            'cards' => [
                ['label' => 'Tasks in period', 'value' => (string) $total],
                ['label' => 'Completed', 'value' => (string) $counts['completed']],
                ['label' => 'Completion rate', 'value' => number_format($rate, 1) . '%'],
                ['label' => 'Overdue open', 'value' => (string) count(array_filter($rows, static fn(array $r): bool => $r['overdue'] === 'Yes'))],
            ],
            'chart' => ['labels' => array_map('pretty_label', array_keys($counts)), 'values' => array_values($counts), 'label' => 'Tasks by status'],
        ];
    }

    private static function livestockProduction(array $farms, string $ph, string $from, string $to): array
    {
        $rows = DB::fetchAll(
            "SELECT p.production_date, f.name AS farm, lt.name AS livestock, p.product_type, p.quantity, p.unit, p.weight_kg, p.notes
             FROM production_records p JOIN farms f ON f.id = p.farm_id JOIN livestock_types lt ON lt.id = p.livestock_type_id
             WHERE p.farm_id IN ($ph) AND p.production_date BETWEEN ? AND ? ORDER BY p.production_date DESC, p.id DESC",
            array_merge($farms, [$from, $to])
        );
        $milk = 0.0;
        $eggs = 0.0;
        $weights = [];
        foreach ($rows as &$row) {
            $row['product_label'] = pretty_label($row['product_type']);
            if ($row['product_type'] === 'milk') {
                $milk += (float) $row['quantity'];
            } elseif ($row['product_type'] === 'egg') {
                $eggs += (float) $row['quantity'];
            } elseif ($row['product_type'] === 'weight' && $row['weight_kg'] !== null) {
                $weights[] = (float) $row['weight_kg'];
            }
        }
        unset($row);
        $avgWeight = $weights ? array_sum($weights) / count($weights) : 0.0;
        return [
            'columns' => ['production_date' => 'Date', 'farm' => 'Farm', 'livestock' => 'Livestock', 'product_label' => 'Product', 'quantity' => 'Quantity', 'unit' => 'Unit', 'weight_kg' => 'Weight (kg)', 'notes' => 'Notes'],
            'rows' => $rows,
            'totals' => ['milk_litres' => $milk, 'eggs' => $eggs, 'avg_weight_kg' => $avgWeight],
            'cards' => [
                ['label' => 'Milk production', 'value' => fmt_num($milk) . ' L'],
                ['label' => 'Egg collection', 'value' => fmt_num($eggs) . ' pcs'],
                ['label' => 'Average herd weight', 'value' => $avgWeight > 0 ? fmt_num($avgWeight, 1) . ' kg' : '—'],
                ['label' => 'Production records', 'value' => (string) count($rows)],
            ],
            'chart' => ['labels' => array_column($rows, 'production_date'), 'values' => array_map(static fn(array $r): float => (float) $r['quantity'], $rows), 'label' => 'Production quantity by record'],
        ];
    }

    public static function csv(array $report): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, array_values($report['columns']), ',', '"', '');
        foreach ($report['rows'] as $row) {
            $line = [];
            foreach (array_keys($report['columns']) as $key) {
                $val = $row[$key] ?? '';
                if (is_string($val) && preg_match('/^[=+\-@]/', $val)) {
                    $val = "'" . $val;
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

    /** Render a branded PDF with dompdf and send it as a download. */
    public static function pdf(array $report): never
    {
        if (!class_exists(\Dompdf\Dompdf::class)) {
            throw new \RuntimeException('PDF library is not installed. Run composer install.');
        }
        $title = e($report['title']);
        $subtitle = e($report['subtitle']);
        $cardsHtml = '';
        foreach ($report['cards'] as $card) {
            $cardsHtml .= '<div class="card"><span>' . e($card['label']) . '</span><strong>' . e($card['value']) . '</strong></div>';
        }
        $head = '';
        foreach ($report['columns'] as $label) {
            $head .= '<th>' . e($label) . '</th>';
        }
        $body = '';
        foreach ($report['rows'] as $row) {
            $body .= '<tr>';
            foreach (array_keys($report['columns']) as $key) {
                $val = $row[$key] ?? '';
                if (is_float($val)) {
                    $val = number_format($val, 2);
                }
                $body .= '<td>' . e($val) . '</td>';
            }
            $body .= '</tr>';
        }
        if (!$report['rows']) {
            $body = '<tr><td colspan="' . count($report['columns']) . '" style="text-align:center;color:#64748b;padding:18px;">No records match the selected filters.</td></tr>';
        }
        $generated = date('M j, Y H:i');
        $html = <<<HTML
<!DOCTYPE html><html><head><meta charset="utf-8"><style>
@page { margin: 28px 24px; }
body { font-family: DejaVu Sans, sans-serif; color: #0f2e25; font-size: 9px; }
.brand { font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; color: #0f766e; font-weight: bold; }
h1 { font-size: 20px; margin: 6px 0 2px; color: #052e22; }
.sub { color: #4b635b; font-size: 9px; margin-bottom: 12px; }
.cards { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 12px; }
.card { display: inline-block; width: 22%; border: 1px solid #d7e5df; border-radius: 8px; padding: 8px; margin-right: 6px; vertical-align: top; background: #f3faf6; }
.card span { display: block; color: #557269; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; }
.card strong { display: block; font-size: 13px; margin-top: 3px; color: #064e3b; }
table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
table.data th { background: #064e3b; color: #ecfdf5; text-align: left; padding: 6px 5px; font-size: 8px; }
table.data td { border-bottom: 1px solid #e2ece8; padding: 5px; vertical-align: top; }
table.data tr:nth-child(even) td { background: #f7fbf9; }
.footer { margin-top: 14px; color: #6b7f78; font-size: 8px; }
</style></head><body>
<div class="brand">Verdant Farm OS · Management Report</div>
<h1>{$title}</h1>
<div class="sub">{$subtitle} · Generated {$generated}</div>
<div>{$cardsHtml}</div>
<table class="data"><thead><tr>{$head}</tr></thead><tbody>{$body}</tbody></table>
<div class="footer">Confidential farm management report. Values are derived from live farm records at generation time.</div>
</body></html>
HTML;
        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $filename = $report['type'] . '-' . date('Ymd-His') . '.pdf';
        Response::download($filename, (string) $dompdf->output(), 'application/pdf');
    }
}
