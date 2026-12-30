<?php
use App\Core\Auth;
use App\Services\ContentService;
use App\Services\OpsService;

$appName = ContentService::siteName();
$user = auth_user();
$currentPath = $currentPath ?? request()->path();
$counts = $counts ?? ['announcements' => 0, 'notifications' => 0];
$opsPerm = static fn(string $table): string => OpsService::permissionFor($table, 'view');
$sections = [
    'Overview' => [
        ['Dashboard', '/dashboard', 'dashboard', null, null],
        ['Announcements', '/announcements', 'megaphone', 'announcements.view', 'announcements'],
        ['Messages', '/messages', 'mail', null, null],
        ['Community', '/community', 'users', 'community.view', null],
        ['Produce tracker', '/produce', 'sprout', 'plantings.view', null],
        ['Tasks', '/tasks', 'check', 'tasks.view', null],
        ['Reports', '/reports', 'chart', 'reports.view', null],
    ],
    'Crops' => [
        ['Plantings', '/crops/plantings', 'sprout', 'plantings.view', null],
        ['Plots', '/crops/plots', 'map', $opsPerm('plots'), null],
        ['Crops', '/crops/crops', 'leaf', $opsPerm('crops'), null],
        ['Seasons', '/crops/seasons', 'calendar', $opsPerm('seasons'), null],
        ['Protocols', '/crops/protocols', 'calendar', $opsPerm('activity_protocols'), null],
        ['Field activities', '/crops/field-activities', 'check', $opsPerm('field_activities'), null],
        ['Input applications', '/crops/input-applications', 'leaf', $opsPerm('input_applications'), null],
        ['Harvests', '/crops/harvests', 'basket', $opsPerm('harvests'), null],
    ],
    'Livestock' => [
        ['Animals', '/livestock/animals', 'cow', $opsPerm('animals'), null],
        ['Health records', '/livestock/health', 'shield', $opsPerm('animal_health_records'), null],
        ['Breeding', '/livestock/breeding', 'cow', $opsPerm('breeding_records'), null],
        ['Production', '/livestock/production', 'chart', $opsPerm('production_records'), null],
        ['Feed types', '/livestock/feed-types', 'basket', $opsPerm('feed_types'), null],
        ['Feed allocations', '/livestock/feed-allocations', 'basket', $opsPerm('feed_allocations'), null],
        ['Livestock types', '/livestock/types', 'cow', $opsPerm('livestock_types'), null],
    ],
    'Inventory & equipment' => [
        ['Inventory items', '/inventory/items', 'box', $opsPerm('inventory_items'), null],
        ['Stock movements', '/inventory/movements', 'refresh', $opsPerm('inventory_movements'), null],
        ['Equipment', '/equipment', 'tractor', $opsPerm('equipment'), null],
        ['Equipment logs', '/equipment/logs', 'history', $opsPerm('equipment_logs'), null],
    ],
    'Finance' => [
        ['Transactions', '/finance/transactions', 'wallet', $opsPerm('transactions'), null],
        ['Accounts', '/finance/accounts', 'receipt', $opsPerm('accounts'), null],
        ['Budgets', '/finance/budgets', 'chart', $opsPerm('budgets'), null],
        ['Purchase orders', '/finance/purchase-orders', 'receipt', $opsPerm('purchase_orders'), null],
        ['Sales orders', '/finance/sales-orders', 'basket', $opsPerm('sales_orders'), null],
        ['Suppliers', '/finance/suppliers', 'users', $opsPerm('suppliers'), null],
        ['Customers', '/finance/customers', 'users', $opsPerm('customers'), null],
    ],
    'People' => [
        ['Employees', '/employees', 'users', $opsPerm('employees'), null],
        ['Crews', '/employees/crews', 'users', $opsPerm('crews'), null],
        ['SOP documents', '/employees/sop-documents', 'receipt', $opsPerm('sop_documents'), null],
        ['Time logs', '/employees/time-logs', 'clock', $opsPerm('time_logs'), null],
    ],
    'Administration' => [
        ['Data manager', '/admin/data', 'database', null, null],
        ['Users', '/admin/users', 'user', 'users.view', null],
        ['Roles & permissions', '/admin/roles', 'shield', 'roles.view', null],
        ['Farms', '/admin/farms', 'home', $opsPerm('farms'), null],
        ['Settings', '/admin/settings', 'sliders', 'settings.view', null],
        ['Site content', '/admin/content', 'edit', 'settings.view', null],
        ['Community moderation', '/community/manage', 'megaphone', 'community.manage', null],
        ['Bulk SMS', '/admin/sms', 'send', 'sms.view', null],
        ['Media library', '/admin/media', 'film', 'media.view', null],
        ['Audit log', '/admin/audit', 'history', 'audit.view', null],
        ['Backups', '/admin/backup', 'database', 'backup.manage', null],
    ],
];
$isActive = static function (string $path) use ($currentPath): bool {
    if ($path === '/dashboard') {
        return $currentPath === '/dashboard';
    }
    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};
?>
<aside class="sidebar" id="app-sidebar" data-sidebar aria-label="Primary navigation">
    <div class="sidebar-head">
        <a class="brand brand--sidebar" href="<?= e(url('/dashboard')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= \App\Services\ContentService::brandMark() ?></span>
            <span class="brand-text"><strong><?= e($appName) ?></strong><small><?= e($user['farm_name'] ?? 'Farm operations') ?></small></span>
        </a>
        <button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Close navigation"><?= icon('back') ?></button>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($sections as $sectionLabel => $items): ?>
            <?php
            $visible = array_filter($items, static fn(array $item): bool => $item[3] === null || can((string) $item[3]));
            if (!$visible) {
                continue;
            }
            ?>
            <div class="nav-section">
                <p class="nav-section-title"><?= e($sectionLabel) ?></p>
                <?php foreach ($visible as [$label, $path, $ic, $perm, $badgeKey]): ?>
                    <a class="nav-link<?= $isActive($path) ? ' is-active' : '' ?>" href="<?= e(url($path)) ?>"<?= $isActive($path) ? ' aria-current="page"' : '' ?>>
                        <?= icon($ic) ?>
                        <span><?= e($label) ?></span>
                        <?php if ($badgeKey === 'announcements' && (int) $counts['announcements'] > 0): ?>
                            <span class="nav-badge" data-announcement-badge><?= (int) $counts['announcements'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
        <div class="sidebar-user">
            <span class="avatar"><?= e(initials((string) ($user['name'] ?? 'User'))) ?></span>
            <span class="sidebar-user-text"><strong><?= e($user['name'] ?? '') ?></strong><small><?= e($user['role_name'] ?? '') ?></small></span>
        </div>
    </div>
</aside>
