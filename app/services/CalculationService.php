<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/**
 * Every KPI, chart dataset and agri-financial calculation is derived from
 * live SQL through this service. No hard-coded dashboard numbers.
 */
final class CalculationService
{
    /** @return int[] */
    public static function farmIds(array $filters = []): array
    {
        $accessible = Auth::farmIds();
        if (!empty($filters['farm_id'])) {
            $id = (int) $filters['farm_id'];
            return in_array($id, $accessible, true) ? [$id] : [];
        }
        return $accessible ?: [0];
    }

    private static function ph(array $ids): string
    {
        return implode(',', array_fill(0, max(1, count($ids)), '?'));
    }

    /** @return string[] YYYY-MM keys for the trailing N months including current */
    public static function monthKeys(int $months = 12): array
    {
        $keys = [];
        $start = new \DateTimeImmutable(date('Y-m-01'));
        for ($i = $months - 1; $i >= 0; $i--) {
            $keys[] = $start->modify("-$i months")->format('Y-m');
        }
        return $keys;
    }

    private static function monthLabels(array $keys): array
    {
        return array_map(static fn(string $ym): string => date('M Y', strtotime($ym . '-01')), $keys);
    }

    /** @return array<int,array<string,mixed>> 10 KPI cards */
    public static function kpis(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $ph = self::ph($farms);
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $yearStart = date('Y-01-01');
        $yearEnd = date('Y-12-31');
        $currency = (string) (Auth::user()['currency'] ?? 'USD');

        $area = (float) DB::fetchColumn("SELECT COALESCE(SUM(area_ha),0) FROM plantings WHERE farm_id IN ($ph) AND status = 'growing'", $farms);
        $activePlantings = (int) DB::fetchColumn("SELECT COUNT(*) FROM plantings WHERE farm_id IN ($ph) AND status = 'growing'", $farms);
        $expected = (float) DB::fetchColumn("SELECT COALESCE(SUM(p.expected_yield_kg),0) FROM plantings p LEFT JOIN seasons s ON s.id = p.season_id WHERE p.farm_id IN ($ph) AND p.status IN ('planned','growing') AND COALESCE(s.is_current,0) = 1", $farms);
        $expectedCount = (int) DB::fetchColumn("SELECT COUNT(*) FROM plantings p LEFT JOIN seasons s ON s.id = p.season_id WHERE p.farm_id IN ($ph) AND p.status IN ('planned','growing') AND COALESCE(s.is_current,0) = 1", $farms);
        $actual = (float) DB::fetchColumn("SELECT COALESCE(SUM(quantity_kg),0) FROM harvests WHERE farm_id IN ($ph) AND harvest_date BETWEEN ? AND ?", array_merge($farms, [$yearStart, $today]));

        $revMtd = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'income' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$monthStart, $today]));
        $revYtd = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'income' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$yearStart, $today]));
        $expMtd = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'expense' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$monthStart, $today]));
        $expYtd = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'expense' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$yearStart, $today]));
        $margin = $revYtd - $expYtd;
        $marginPct = $revYtd > 0 ? ($margin / $revYtd) * 100 : 0.0;
        $livestock = (int) DB::fetchColumn("SELECT COUNT(*) FROM animals WHERE farm_id IN ($ph) AND status = 'active'", $farms);
        $livestockTypes = (int) DB::fetchColumn("SELECT COUNT(DISTINCT livestock_type_id) FROM animals WHERE farm_id IN ($ph) AND status = 'active'", $farms);
        $lowStock = (int) DB::fetchColumn("SELECT COUNT(*) FROM inventory_items WHERE farm_id IN ($ph) AND quantity_on_hand <= reorder_level", $farms);
        $expiring = (int) DB::fetchColumn("SELECT COUNT(*) FROM inventory_items WHERE farm_id IN ($ph) AND expiry_date IS NOT NULL AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 45 DAY)", $farms);

        $taskParams = $farms;
        $taskScope = '';
        if (!Auth::can('tasks.assign')) {
            $uid = (int) Auth::id();
            $taskScope = ' AND EXISTS (SELECT 1 FROM task_assignments ta LEFT JOIN employees e ON e.user_id = ? LEFT JOIN crew_members cm ON cm.crew_id = ta.crew_id AND cm.employee_id = e.id WHERE ta.task_id = t.id AND (ta.user_id = ? OR cm.employee_id IS NOT NULL))';
            $taskParams[] = $uid;
            $taskParams[] = $uid;
        }
        $overdue = (int) DB::fetchColumn("SELECT COUNT(*) FROM tasks t WHERE t.farm_id IN ($ph) AND t.due_date < CURDATE() AND t.status IN ('pending','in_progress')$taskScope", $taskParams);
        $openTasks = (int) DB::fetchColumn("SELECT COUNT(*) FROM tasks t WHERE t.farm_id IN ($ph) AND t.status IN ('pending','in_progress')$taskScope", $taskParams);
        $unread = AnnouncementService::unreadCount((int) Auth::id());

        $card = static function (string $key, string $label, string $value, string $sub, string $icon, string $tone = 'emerald', float $progress = 0.0): array {
            return ['key' => $key, 'label' => $label, 'value' => $value, 'sub' => $sub, 'icon' => $icon, 'tone' => $tone, 'progress' => max(0, min(100, $progress))];
        };
        $fmtMoney = static fn(float $v): string => fmt_money($v, $currency);
        return [
            $card('active_area', 'Active planted area', fmt_num($area, 1) . ' ha', $activePlantings . ' growing planting(s)', 'sprout', 'emerald', $area > 0 ? min(100, $area / 1.2) : 0),
            $card('expected_harvest', 'Expected harvest this season', fmt_num($expected) . ' kg', $expectedCount . ' planned / growing planting(s)', 'basket', 'gold', $actual > 0 ? min(100, ($actual / max(1, $actual + $expected)) * 100) : 0),
            $card('actual_harvest', 'Actual harvest to date', fmt_num($actual) . ' kg', 'Harvested in ' . date('Y'), 'chart', 'teal', $actual > 0 ? min(100, ($actual / max(1, $actual + $expected)) * 100) : 0),
            $card('revenue_mtd', 'Revenue MTD', $fmtMoney($revMtd), 'YTD ' . $fmtMoney($revYtd), 'wallet', 'emerald', 0),
            $card('expenses_mtd', 'Expenses MTD', $fmtMoney($expMtd), 'YTD ' . $fmtMoney($expYtd), 'receipt', 'gold', 0),
            $card('gross_margin', 'Gross margin YTD', $fmtMoney($margin), number_format($marginPct, 1) . '% of revenue', 'chart', $margin >= 0 ? 'emerald' : 'bad', max(0, min(100, $marginPct))),
            $card('livestock', 'Active livestock', fmt_num($livestock) . ' head', $livestockTypes . ' livestock type(s)', 'cow', 'teal', 0),
            $card('low_stock', 'Low-stock items', (string) $lowStock, $expiring . ' expiring within 45 days', 'box', $lowStock > 0 ? 'bad' : 'emerald', 0),
            $card('overdue_tasks', 'Overdue tasks', (string) $overdue, $openTasks . ' open task(s) in total', 'check', $overdue > 0 ? 'bad' : 'emerald', 0),
            $card('unread_announcements', 'Unread announcements', (string) $unread, $unread > 0 ? 'Open the announcements board' : 'You are all caught up', 'megaphone', $unread > 0 ? 'gold' : 'emerald', 0),
        ];
    }

    /** 1 — Yield trend: harvest kg by month, last 12 months. */
    public static function yieldTrend(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $keys = self::monthKeys();
        $params = array_merge($farms, [$keys[0] . '-01']);
        $rows = DB::fetchAll("SELECT DATE_FORMAT(harvest_date, '%Y-%m') ym, SUM(quantity_kg) total FROM harvests WHERE farm_id IN (" . self::ph($farms) . ") AND harvest_date >= ? GROUP BY ym", $params);
        $map = array_column($rows, 'total', 'ym');
        return ['labels' => self::monthLabels($keys), 'datasets' => [['label' => 'Harvest (kg)', 'data' => array_map(static fn(string $k): float => round((float) ($map[$k] ?? 0), 2), $keys)]]];
    }

    /** 2 — Plantings by status (doughnut). */
    public static function plantingsByStatus(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $rows = DB::fetchAll("SELECT status, COUNT(*) c FROM plantings WHERE farm_id IN (" . self::ph($farms) . ") GROUP BY status ORDER BY FIELD(status,'growing','planned','harvested','failed')", $farms);
        $map = array_column($rows, 'c', 'status');
        $order = ['growing', 'planned', 'harvested', 'failed'];
        return ['labels' => array_map('pretty_label', $order), 'datasets' => [['label' => 'Plantings', 'data' => array_map(static fn(string $s): int => (int) ($map[$s] ?? 0), $order)]]];
    }

    /** 3 — Revenue vs Expense by month, last 12 months. */
    public static function revenueExpense(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $keys = self::monthKeys();
        $rows = DB::fetchAll("SELECT DATE_FORMAT(transaction_date, '%Y-%m') ym, type, SUM(amount) total FROM transactions WHERE farm_id IN (" . self::ph($farms) . ") AND type IN ('income','expense') AND transaction_date >= ? GROUP BY ym, type", array_merge($farms, [$keys[0] . '-01']));
        $rev = [];
        $exp = [];
        foreach ($rows as $row) {
            if ($row['type'] === 'income') {
                $rev[$row['ym']] = (float) $row['total'];
            } else {
                $exp[$row['ym']] = (float) $row['total'];
            }
        }
        return ['labels' => self::monthLabels($keys), 'datasets' => [
            ['label' => 'Revenue', 'data' => array_map(static fn(string $k): float => round($rev[$k] ?? 0, 2), $keys)],
            ['label' => 'Expenses', 'data' => array_map(static fn(string $k): float => round($exp[$k] ?? 0, 2), $keys)],
        ]];
    }

    /** 4 — Cost breakdown per crop (stacked bar): seed, fertilizer, chemical, labour, other. */
    public static function costBreakdown(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $rows = DB::fetchAll(
            "SELECT c.name crop, ia.input_type, SUM(ia.cost) total FROM input_applications ia JOIN plantings p ON p.id = ia.planting_id JOIN crops c ON c.id = p.crop_id
             WHERE ia.farm_id IN (" . self::ph($farms) . ") GROUP BY c.name, ia.input_type ORDER BY c.name",
            $farms
        );
        $crops = [];
        $pivot = [];
        foreach ($rows as $row) {
            $crops[$row['crop']] = true;
            $pivot[$row['crop']][$row['input_type']] = (float) $row['total'];
        }
        $crops = array_keys($crops);
        $types = ['seed' => 'Seed', 'fertilizer' => 'Fertilizer', 'chemical' => 'Chemical', 'labour' => 'Labour', 'other' => 'Other'];
        $datasets = [];
        foreach ($types as $key => $label) {
            $datasets[] = ['label' => $label, 'data' => array_map(static fn(string $c): float => round($pivot[$c][$key] ?? 0, 2), $crops)];
        }
        return ['labels' => $crops ?: ['No input data'], 'datasets' => $crops ? $datasets : array_map(static fn(array $d): array => ['label' => $d['label'], 'data' => [0]], $datasets)];
    }

    /** 5 — Livestock production trend by product type. */
    public static function livestockProduction(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $keys = self::monthKeys();
        $rows = DB::fetchAll("SELECT DATE_FORMAT(production_date, '%Y-%m') ym, product_type, SUM(quantity) total FROM production_records WHERE farm_id IN (" . self::ph($farms) . ") AND production_date >= ? GROUP BY ym, product_type", array_merge($farms, [$keys[0] . '-01']));
        $products = [];
        $pivot = [];
        foreach ($rows as $row) {
            $products[$row['product_type']] = true;
            $pivot[$row['product_type']][$row['ym']] = (float) $row['total'];
        }
        if (!$products) {
            $products = ['milk' => true];
        }
        $datasets = [];
        foreach (array_keys($products) as $product) {
            $datasets[] = ['label' => ucfirst($product), 'data' => array_map(static fn(string $k): float => round($pivot[$product][$k] ?? 0, 2), $keys)];
        }
        return ['labels' => self::monthLabels($keys), 'datasets' => $datasets, 'unit' => 'mixed units (L / kg / pcs)'];
    }

    /** 6 — Budget vs actual by enterprise per month. */
    public static function budgetVsActual(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $keys = self::monthKeys();
        $budgetRows = DB::fetchAll("SELECT DATE_FORMAT(period_start, '%Y-%m') ym, enterprise, SUM(budgeted_amount) total FROM budgets WHERE farm_id IN (" . self::ph($farms) . ") AND period_start >= ? GROUP BY ym, enterprise", array_merge($farms, [$keys[0] . '-01']));
        $txRows = DB::fetchAll("SELECT DATE_FORMAT(transaction_date, '%Y-%m') ym, category, SUM(amount) total FROM transactions WHERE farm_id IN (" . self::ph($farms) . ") AND type = 'expense' AND transaction_date >= ? GROUP BY ym, category", array_merge($farms, [$keys[0] . '-01']));
        $budget = ['crops' => [], 'livestock' => []];
        foreach ($budgetRows as $row) {
            if (isset($budget[$row['enterprise']])) {
                $budget[$row['enterprise']][$row['ym']] = (float) $row['total'];
            }
        }
        $livestockCats = ['feed', 'veterinary'];
        $actual = ['crops' => [], 'livestock' => []];
        foreach ($txRows as $row) {
            $ent = in_array($row['category'], $livestockCats, true) ? 'livestock' : 'crops';
            $actual[$ent][$row['ym']] = ($actual[$ent][$row['ym']] ?? 0) + (float) $row['total'];
        }
        $series = static fn(array $map): array => array_map(static fn(string $k): float => round($map[$k] ?? 0, 2), $keys);
        return ['labels' => self::monthLabels($keys), 'datasets' => [
            ['label' => 'Crops — budget', 'data' => $series($budget['crops'])],
            ['label' => 'Crops — actual', 'data' => $series($actual['crops'])],
            ['label' => 'Livestock — budget', 'data' => $series($budget['livestock'])],
            ['label' => 'Livestock — actual', 'data' => $series($actual['livestock'])],
        ]];
    }

    /** 7 — Inventory stock levels vs reorder threshold. */
    public static function inventoryLevels(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $rows = DB::fetchAll("SELECT name, unit, quantity_on_hand, reorder_level FROM inventory_items WHERE farm_id IN (" . self::ph($farms) . ") ORDER BY (quantity_on_hand / GREATEST(reorder_level, 1)) ASC, name LIMIT 14", $farms);
        return [
            'labels' => array_map(static fn(array $r): string => mb_strimwidth($r['name'], 0, 26, '…'), $rows),
            'units' => array_column($rows, 'unit'),
            'datasets' => [
                ['label' => 'On hand', 'data' => array_map(static fn(array $r): float => (float) $r['quantity_on_hand'], $rows), 'kind' => 'bar'],
                ['label' => 'Reorder level', 'data' => array_map(static fn(array $r): float => (float) $r['reorder_level'], $rows), 'kind' => 'line'],
            ],
        ];
    }

    /** Full dataset for the 7 charts (also used by the JSON API). */
    public static function charts(array $filters = []): array
    {
        return [
            'yield_trend' => self::yieldTrend($filters),
            'plantings_status' => self::plantingsByStatus($filters),
            'revenue_expense' => self::revenueExpense($filters),
            'cost_breakdown' => self::costBreakdown($filters),
            'livestock_production' => self::livestockProduction($filters),
            'budget_vs_actual' => self::budgetVsActual($filters),
            'inventory_levels' => self::inventoryLevels($filters),
        ];
    }

    /**
     * Agri-financial calculations exposed on the Reports page.
     * @return array<string,array{label:string,value:string,formula:string,note:string}>
     */
    public static function calculations(array $filters = []): array
    {
        $farms = self::farmIds($filters);
        $ph = self::ph($farms);
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $currency = (string) (Auth::user()['currency'] ?? 'USD');

        $harvestKg = (float) DB::fetchColumn("SELECT COALESCE(SUM(quantity_kg),0) FROM harvests WHERE farm_id IN ($ph) AND harvest_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $harvestedArea = (float) DB::fetchColumn("SELECT COALESCE(SUM(area_ha),0) FROM plantings WHERE farm_id IN ($ph) AND status = 'harvested'", $farms);
        $yieldPerHa = $harvestedArea > 0 ? $harvestKg / $harvestedArea : 0.0;

        $inputCosts = (float) DB::fetchColumn("SELECT COALESCE(SUM(cost),0) FROM input_applications WHERE farm_id IN ($ph) AND application_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $costPerKg = $harvestKg > 0 ? $inputCosts / $harvestKg : 0.0;

        $revenue = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'income' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $expenses = (float) DB::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE farm_id IN ($ph) AND type = 'expense' AND transaction_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $fixedCats = ['fuel', 'other'];
        $expenseRows = DB::fetchAll("SELECT category, SUM(amount) total FROM transactions WHERE farm_id IN ($ph) AND type = 'expense' AND transaction_date BETWEEN ? AND ? GROUP BY category", array_merge($farms, [$dateFrom, $dateTo]));
        $expByCat = array_column($expenseRows, 'total', 'category');
        $fixed = 0.0;
        foreach ($fixedCats as $cat) {
            $fixed += (float) ($expByCat[$cat] ?? 0);
        }
        $variable = max(0.0, $expenses - $fixed);
        $grossMargin = $revenue - $variable;
        $avgPrice = $harvestKg > 0 ? $revenue / $harvestKg : 0.0;
        $varCostPerKg = $harvestKg > 0 ? $variable / $harvestKg : 0.0;
        $breakEven = ($avgPrice - $varCostPerKg) > 0 ? $fixed / ($avgPrice - $varCostPerKg) : null;

        $feedKg = (float) DB::fetchColumn("SELECT COALESCE(SUM(quantity_kg),0) FROM feed_allocations WHERE farm_id IN ($ph) AND allocation_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $weightGain = (float) DB::fetchColumn("SELECT COALESCE(SUM(quantity),0) FROM production_records WHERE farm_id IN ($ph) AND product_type = 'weight' AND production_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $fcr = $weightGain > 0 ? $feedKg / $weightGain : null;

        $headcount = (int) DB::fetchColumn("SELECT COUNT(*) FROM animals WHERE farm_id IN ($ph) AND acquisition_date <= ?", array_merge($farms, [$dateTo]));
        $deaths = (int) DB::fetchColumn("SELECT COUNT(*) FROM animals WHERE farm_id IN ($ph) AND status = 'dead' AND acquisition_date <= ?", array_merge($farms, [$dateTo]));
        $mortality = $headcount > 0 ? ($deaths / $headcount) * 100 : 0.0;

        $inventoryValue = (float) DB::fetchColumn("SELECT COALESCE(SUM(quantity_on_hand * unit_cost),0) FROM inventory_items WHERE farm_id IN ($ph)", $farms);
        $cogs = $variable;
        $turnover = $inventoryValue > 0 ? $cogs / $inventoryValue : 0.0;

        $netProfit = $revenue - $expenses;
        $investment = (float) DB::fetchColumn("SELECT COALESCE(SUM(opening_balance),0) FROM accounts WHERE farm_id IN ($ph) AND type = 'asset'", $farms);
        $roi = $investment > 0 ? ($netProfit / $investment) * 100 : 0.0;

        $labourCost = (float) DB::fetchColumn("SELECT COALESCE(SUM(tl.hours * tl.hourly_rate),0) FROM time_logs tl WHERE tl.farm_id IN ($ph) AND tl.work_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));
        $taskCount = (int) DB::fetchColumn("SELECT COUNT(DISTINCT task_id) FROM time_logs WHERE farm_id IN ($ph) AND task_id IS NOT NULL AND work_date BETWEEN ? AND ?", array_merge($farms, [$dateFrom, $dateTo]));

        return [
            'yield_per_ha' => ['label' => 'Yield per hectare', 'value' => fmt_num($yieldPerHa, 1) . ' kg/ha', 'formula' => 'harvest.quantity_kg ÷ harvested plot.area_ha', 'note' => fmt_num($harvestKg) . ' kg ÷ ' . fmt_num($harvestedArea, 1) . ' ha'],
            'cost_per_kg' => ['label' => 'Cost per kg', 'value' => fmt_money($costPerKg, $currency), 'formula' => 'allocated input costs ÷ harvested kg', 'note' => fmt_money($inputCosts, $currency) . ' ÷ ' . fmt_num($harvestKg) . ' kg'],
            'gross_margin' => ['label' => 'Gross margin', 'value' => fmt_money($grossMargin, $currency), 'formula' => 'revenue − variable costs (all expenses except fuel & other fixed overhead)', 'note' => 'Revenue ' . fmt_money($revenue, $currency) . ' − variable costs ' . fmt_money($variable, $currency)],
            'break_even_yield' => ['label' => 'Break-even yield', 'value' => $breakEven !== null ? fmt_num($breakEven) . ' kg' : 'Not reachable', 'formula' => 'fixed costs ÷ (price per kg − variable cost per kg)', 'note' => 'Fixed ' . fmt_money($fixed, $currency) . '; price ' . fmt_money($avgPrice, $currency) . '/kg; variable ' . fmt_money($varCostPerKg, $currency) . '/kg'],
            'feed_conversion' => ['label' => 'Feed conversion ratio', 'value' => $fcr !== null ? number_format($fcr, 2) : '—', 'formula' => 'feed kg ÷ weight gain kg', 'note' => fmt_num($feedKg) . ' kg feed ÷ ' . fmt_num($weightGain) . ' kg recorded weight'],
            'mortality_rate' => ['label' => 'Mortality rate', 'value' => number_format($mortality, 2) . '%', 'formula' => 'deaths ÷ opening headcount × 100', 'note' => $deaths . ' death(s) ÷ ' . $headcount . ' animal(s)'],
            'inventory_turnover' => ['label' => 'Inventory turnover', 'value' => number_format($turnover, 2) . '×', 'formula' => 'COGS ÷ average inventory value (current value proxy)', 'note' => fmt_money($cogs, $currency) . ' ÷ ' . fmt_money($inventoryValue, $currency)],
            'roi' => ['label' => 'Return on investment', 'value' => number_format($roi, 1) . '%', 'formula' => 'net profit ÷ total investment × 100', 'note' => 'Net profit ' . fmt_money($netProfit, $currency) . ' ÷ asset base ' . fmt_money($investment, $currency)],
            'labour_per_task' => ['label' => 'Labour cost per task', 'value' => $taskCount > 0 ? fmt_money($labourCost / $taskCount, $currency) : '—', 'formula' => 'time_logs hours × hourly rate ÷ tasks logged', 'note' => fmt_money($labourCost, $currency) . ' across ' . $taskCount . ' task(s)'],
        ];
    }
}
