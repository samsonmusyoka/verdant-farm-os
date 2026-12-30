<?php
declare(strict_types=1);

/**
 * UI metadata for the RBAC matrix. The authoritative permission rows and
 * grants live in the database (permissions, role_permissions, user_permissions).
 */
return [
    'modules' => [
        'crops' => ['label' => 'Crops', 'icon' => 'sprout', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        'plantings' => ['label' => 'Plantings', 'icon' => 'calendar', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete', 'approve' => 'Approve']],
        'harvests' => ['label' => 'Harvests', 'icon' => 'basket', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        'plots' => ['label' => 'Plots', 'icon' => 'map', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        'livestock' => ['label' => 'Livestock', 'icon' => 'cow', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        'inventory' => ['label' => 'Inventory', 'icon' => 'box', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete']],
        'equipment' => ['label' => 'Equipment', 'icon' => 'tractor', 'actions' => ['view' => 'View', 'manage' => 'Manage']],
        'finance' => ['label' => 'Finance', 'icon' => 'wallet', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete', 'approve' => 'Approve']],
        'employees' => ['label' => 'Employees', 'icon' => 'users', 'actions' => ['view' => 'View', 'manage' => 'Manage']],
        'payroll' => ['label' => 'Payroll', 'icon' => 'receipt', 'actions' => ['view' => 'View', 'process' => 'Process']],
        'tasks' => ['label' => 'Tasks', 'icon' => 'check', 'actions' => ['view' => 'View', 'create' => 'Create', 'assign' => 'Assign', 'complete' => 'Complete']],
        'reports' => ['label' => 'Reports', 'icon' => 'chart', 'actions' => ['view' => 'View', 'export' => 'Export']],
        'announcements' => ['label' => 'Announcements', 'icon' => 'megaphone', 'actions' => ['view' => 'View', 'create' => 'Create', 'publish' => 'Publish', 'delete' => 'Delete']],
        'community' => ['label' => 'Community', 'icon' => 'users', 'actions' => ['view' => 'View', 'manage' => 'Moderate']],
        'sms' => ['label' => 'Bulk SMS', 'icon' => 'send', 'actions' => ['view' => 'View', 'send' => 'Send']],
        'users' => ['label' => 'Users', 'icon' => 'user', 'actions' => ['view' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete', 'assign_role' => 'Assign role', 'assign_permissions' => 'User overrides']],
        'roles' => ['label' => 'Roles', 'icon' => 'shield', 'actions' => ['view' => 'View', 'manage' => 'Manage']],
        'farms' => ['label' => 'Farms', 'icon' => 'home', 'actions' => ['view' => 'View', 'manage' => 'Manage']],
        'settings' => ['label' => 'Settings', 'icon' => 'sliders', 'actions' => ['view' => 'View', 'update' => 'Update']],
        'media' => ['label' => 'Media Library', 'icon' => 'film', 'actions' => ['view' => 'View', 'manage' => 'Manage']],
        'audit' => ['label' => 'Audit Log', 'icon' => 'history', 'actions' => ['view' => 'View']],
        'backup' => ['label' => 'Backups', 'icon' => 'database', 'actions' => ['manage' => 'Manage']],
        'admin' => ['label' => 'Administration', 'icon' => 'lock', 'actions' => ['impersonate' => 'Impersonate user']],
    ],
];
