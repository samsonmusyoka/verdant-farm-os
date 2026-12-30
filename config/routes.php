<?php
declare(strict_types=1);

/**
 * Route table. Keys per route:
 *   method, path, handler (Controller@method), permission, public, csrf,
 *   throttle, throttle_window, defaults.
 * `ops:table:{action}` permissions are resolved from config/ops.php.
 */
$r = [];
$add = static function (string $method, string $path, string $handler, array $extra = []) use (&$r): void {
    $r[] = array_merge(['method' => $method, 'path' => $path, 'handler' => $handler], $extra);
};
$api = ['throttle' => 180, 'throttle_window' => 60];

// ---------------------------------------------------------------------------
// Public: landing + authentication
// ---------------------------------------------------------------------------
$add('GET', '/', 'LandingController@index', ['public' => true]);
$add('GET', '/login', 'LandingController@showLogin', ['public' => true]);
$add('POST', '/login', 'LandingController@login', ['public' => true, 'throttle' => 20, 'throttle_window' => 60]);
$add('GET', '/register', 'LandingController@showRegister', ['public' => true]);
$add('POST', '/register', 'LandingController@register', ['public' => true, 'throttle' => 10, 'throttle_window' => 60]);
$add('GET', '/forgot-password', 'LandingController@showForgot', ['public' => true]);
$add('POST', '/forgot-password', 'LandingController@forgot', ['public' => true, 'throttle' => 10, 'throttle_window' => 60]);
$add('POST', '/logout', 'LandingController@logout');

// ---------------------------------------------------------------------------
// Dashboard
// ---------------------------------------------------------------------------
$add('GET', '/dashboard', 'DashboardController@index');
$add('POST', '/switch-farm', 'DashboardController@switchFarm');

// ---------------------------------------------------------------------------
// Friendly module pages (powered by the generic Ops engine)
// ---------------------------------------------------------------------------
$aliases = [
    '/crops/plots' => 'plots', '/crops/seasons' => 'seasons', '/crops/crops' => 'crops',
    '/crops/crop-categories' => 'crop_categories', '/crops/quality-grades' => 'quality_grades',
    '/crops/soil-types' => 'soil_types', '/crops/activity-types' => 'activity_types',
    '/crops/protocols' => 'activity_protocols', '/crops/field-activities' => 'field_activities',
    '/crops/input-applications' => 'input_applications', '/crops/harvests' => 'harvests',
    '/livestock' => 'animals', '/livestock/animals' => 'animals', '/livestock/types' => 'livestock_types',
    '/livestock/health' => 'animal_health_records', '/livestock/breeding' => 'breeding_records',
    '/livestock/production' => 'production_records', '/livestock/feed-types' => 'feed_types',
    '/livestock/feed-allocations' => 'feed_allocations',
    '/inventory' => 'inventory_items', '/inventory/items' => 'inventory_items', '/inventory/movements' => 'inventory_movements',
    '/equipment' => 'equipment', '/equipment/logs' => 'equipment_logs',
    '/finance' => 'transactions', '/finance/transactions' => 'transactions', '/finance/accounts' => 'accounts',
    '/finance/budgets' => 'budgets', '/finance/purchase-orders' => 'purchase_orders', '/finance/sales-orders' => 'sales_orders',
    '/finance/suppliers' => 'suppliers', '/finance/customers' => 'customers',
    '/employees' => 'employees', '/employees/crews' => 'crews', '/employees/sop-documents' => 'sop_documents',
    '/employees/time-logs' => 'time_logs', '/admin/farms' => 'farms',
];
foreach ($aliases as $path => $table) {
    $add('GET', $path, 'OpsController@index', ['permission' => 'ops:table:view', 'defaults' => ['table' => $table]]);
}

// ---------------------------------------------------------------------------
// Plantings module (protocols, activities, harvests)
// ---------------------------------------------------------------------------
$add('GET', '/crops/plantings', 'PlantingController@index', ['permission' => 'plantings.view']);
$add('GET', '/crops/plantings/create', 'PlantingController@create', ['permission' => 'plantings.create']);
$add('POST', '/crops/plantings', 'PlantingController@store', ['permission' => 'plantings.create']);
$add('GET', '/crops/plantings/{id}', 'PlantingController@show', ['permission' => 'plantings.view']);
$add('GET', '/produce', 'ProduceController@index', ['permission' => 'plantings.view']);
$add('POST', '/crops/plantings/{id}/activities/{activityId}/complete', 'PlantingController@completeActivity', ['permission' => 'plantings.update']);
$add('POST', '/crops/plantings/{id}/harvest', 'PlantingController@harvest', ['permission' => 'harvests.create']);

// ---------------------------------------------------------------------------
// Tasks (assigned-scope aware)
// ---------------------------------------------------------------------------
$add('GET', '/tasks', 'TaskController@index', ['permission' => 'tasks.view']);
$add('GET', '/tasks/{id}', 'TaskController@show', ['permission' => 'tasks.view']);
$add('POST', '/tasks', 'TaskController@store', ['permission' => 'tasks.create']);
$add('POST', '/tasks/{id}/start', 'TaskController@start', ['permission' => 'tasks.complete']);
$add('POST', '/tasks/{id}/complete', 'TaskController@complete', ['permission' => 'tasks.complete']);
$add('POST', '/tasks/{id}/status', 'TaskController@updateStatus', ['permission' => 'tasks.assign']);
$add('POST', '/tasks/{id}/assignees', 'TaskController@addAssignees', ['permission' => 'tasks.assign']);
$add('POST', '/tasks/{id}/assignees/{assignmentId}/remove', 'TaskController@removeAssignee', ['permission' => 'tasks.assign']);
$add('POST', '/tasks/{id}/delete', 'TaskController@destroy', ['permission' => 'tasks.create']);

// ---------------------------------------------------------------------------
// Reports
// ---------------------------------------------------------------------------
$add('GET', '/reports', 'ReportController@index', ['permission' => 'reports.view']);
$add('GET', '/reports/export/csv', 'ReportController@csv', ['permission' => 'reports.export']);
$add('GET', '/reports/export/pdf', 'ReportController@pdf', ['permission' => 'reports.export']);

// ---------------------------------------------------------------------------
// Generic Ops engine (web)
// ---------------------------------------------------------------------------
$add('GET', '/admin/data', 'OpsController@dataManager');
$add('GET', '/search', 'OpsController@search');
$add('GET', '/admin/ops/{table}/export', 'OpsController@export', ['permission' => 'ops:table:view']);
$add('GET', '/admin/ops/{table}/create', 'OpsController@create', ['permission' => 'ops:table:create']);
$add('POST', '/admin/ops/{table}/bulk', 'OpsController@bulk', ['permission' => 'ops:table:update']);
$add('POST', '/admin/ops/{table}', 'OpsController@store', ['permission' => 'ops:table:create']);
$add('GET', '/admin/ops/{table}/{id}/edit', 'OpsController@edit', ['permission' => 'ops:table:update']);
$add('POST', '/admin/ops/{table}/{id}/delete', 'OpsController@destroy', ['permission' => 'ops:table:delete']);
$add('POST', '/admin/ops/{table}/{id}', 'OpsController@update', ['permission' => 'ops:table:update']);
$add('GET', '/admin/ops/{table}', 'OpsController@index', ['permission' => 'ops:table:view']);

// ---------------------------------------------------------------------------
// Announcements, messages, notifications
// ---------------------------------------------------------------------------
$add('GET', '/announcements', 'AnnouncementController@index', ['permission' => 'announcements.view']);
$add('GET', '/announcements/create', 'AnnouncementController@create', ['permission' => 'announcements.create']);
$add('POST', '/announcements', 'AnnouncementController@store', ['permission' => 'announcements.create']);
$add('GET', '/announcements/{id}/edit', 'AnnouncementController@edit', ['permission' => 'announcements.create']);
$add('POST', '/announcements/{id}/publish', 'AnnouncementController@publish', ['permission' => 'announcements.publish']);
$add('POST', '/announcements/{id}/read', 'AnnouncementController@read', ['permission' => 'announcements.view']);
$add('POST', '/announcements/{id}/delete', 'AnnouncementController@destroy', ['permission' => 'announcements.delete']);
$add('POST', '/announcements/{id}', 'AnnouncementController@update', ['permission' => 'announcements.create']);
$add('GET', '/announcements/{id}', 'AnnouncementController@show', ['permission' => 'announcements.view']);

$add('GET', '/messages', 'MessageController@index');
$add('GET', '/messages/create', 'MessageController@create');
$add('POST', '/messages', 'MessageController@store');
$add('POST', '/messages/{id}/reply', 'MessageController@reply');
$add('GET', '/messages/{id}', 'MessageController@show');

// ---------------------------------------------------------------------------
// Community group chat + moderation
// ---------------------------------------------------------------------------
$add('GET', '/community', 'CommunityController@index', ['permission' => 'community.view']);
$add('POST', '/community/messages', 'CommunityController@post', ['permission' => 'community.view', 'throttle' => 60, 'throttle_window' => 60]);
$add('GET', '/community/manage', 'CommunityController@manage', ['permission' => 'community.manage']);
$add('POST', '/community/messages/{id}/moderate', 'CommunityController@moderate', ['permission' => 'community.manage']);
$add('POST', '/community/channels', 'CommunityController@createChannel', ['permission' => 'community.manage']);
$add('POST', '/community/channels/{id}', 'CommunityController@updateChannel', ['permission' => 'community.manage']);
$add('POST', '/community/channels/{id}/delete', 'CommunityController@deleteChannel', ['permission' => 'community.manage']);
$add('POST', '/community/bans', 'CommunityController@ban', ['permission' => 'community.manage']);
$add('POST', '/community/bans/{id}/remove', 'CommunityController@unban', ['permission' => 'community.manage']);

$add('GET', '/notifications', 'NotificationController@index');
$add('GET', '/notifications/feed', 'NotificationController@feed');
$add('POST', '/notifications/read-all', 'NotificationController@readAll');
$add('POST', '/notifications/{id}/read', 'NotificationController@read');
$add('GET', '/settings/notifications', 'NotificationController@preferences');
$add('POST', '/settings/notifications', 'NotificationController@savePreferences');

// ---------------------------------------------------------------------------
// Administration: users, roles, settings, media, audit, backup
// ---------------------------------------------------------------------------
$add('GET', '/admin/users', 'UserController@index', ['permission' => 'users.view']);
$add('GET', '/admin/users/create', 'UserController@create', ['permission' => 'users.create']);
$add('POST', '/admin/users', 'UserController@store', ['permission' => 'users.create']);
$add('GET', '/admin/users/{id}/permissions', 'UserController@overrides', ['permission' => 'users.assign_permissions']);
$add('POST', '/admin/users/{id}/permissions', 'UserController@saveOverrides', ['permission' => 'users.assign_permissions']);
$add('POST', '/admin/users/{id}/impersonate', 'UserController@impersonate', ['permission' => 'admin.impersonate']);
$add('GET', '/admin/users/{id}/edit', 'UserController@edit', ['permission' => 'users.update']);
$add('POST', '/admin/users/{id}/delete', 'UserController@destroy', ['permission' => 'users.delete']);
$add('POST', '/admin/users/{id}', 'UserController@update', ['permission' => 'users.update']);
$add('POST', '/impersonate/stop', 'UserController@stopImpersonating');

$add('GET', '/admin/roles', 'RoleController@index', ['permission' => 'roles.view']);
$add('GET', '/admin/roles/create', 'RoleController@create', ['permission' => 'roles.manage']);
$add('POST', '/admin/roles', 'RoleController@store', ['permission' => 'roles.manage']);
$add('GET', '/admin/roles/{id}/permissions', 'RoleController@permissions', ['permission' => 'roles.manage']);
$add('POST', '/admin/roles/{id}/permissions', 'RoleController@savePermissions', ['permission' => 'roles.manage']);
$add('GET', '/admin/roles/{id}/edit', 'RoleController@edit', ['permission' => 'roles.manage']);
$add('POST', '/admin/roles/{id}/delete', 'RoleController@destroy', ['permission' => 'roles.manage']);
$add('POST', '/admin/roles/{id}', 'RoleController@update', ['permission' => 'roles.manage']);

$add('GET', '/admin/settings', 'SettingController@index', ['permission' => 'settings.view']);
$add('POST', '/admin/settings', 'SettingController@update', ['permission' => 'settings.update']);
$add('GET', '/admin/content', 'ContentController@index', ['permission' => 'settings.view']);
$add('POST', '/admin/content', 'ContentController@update', ['permission' => 'settings.update']);
$add('GET', '/admin/sms', 'SmsController@index', ['permission' => 'sms.view']);
$add('POST', '/admin/sms/send', 'SmsController@send', ['permission' => 'sms.send']);
$add('POST', '/admin/sms/settings', 'SmsController@saveSettings', ['permission' => 'sms.send']);
$add('GET', '/admin/sms/{id}', 'SmsController@show', ['permission' => 'sms.view']);
$add('GET', '/admin/audit', 'AdminController@auditLog', ['permission' => 'audit.view']);
$add('GET', '/admin/backup', 'AdminController@backup', ['permission' => 'backup.manage']);
$add('POST', '/admin/backup/create', 'AdminController@createBackup', ['permission' => 'backup.manage']);
$add('GET', '/admin/backup/download', 'AdminController@downloadBackup', ['permission' => 'backup.manage']);

$add('GET', '/admin/media', 'MediaController@index', ['permission' => 'media.view']);
$add('POST', '/admin/media/activate', 'MediaController@activate', ['permission' => 'media.manage']);
$add('POST', '/admin/media/{id}/provenance', 'MediaController@provenance', ['permission' => 'media.manage']);
$add('POST', '/admin/media/{id}/replace', 'MediaController@replace', ['permission' => 'media.manage']);

// ---------------------------------------------------------------------------
// JSON API v1 (session-authenticated, rate limited, CSRF protected for writes)
// ---------------------------------------------------------------------------
$add('POST', '/api/v1/auth/login', 'Api\AuthApiController@login', ['public' => true, 'throttle' => 20, 'throttle_window' => 60]);
$add('POST', '/api/v1/auth/logout', 'Api\AuthApiController@logout', $api);
$add('GET', '/api/v1/auth/me', 'Api\AuthApiController@me', $api);
$add('GET', '/api/v1/me', 'Api\AuthApiController@me', $api);

$add('GET', '/api/v1/dashboard', 'Api\DashboardApiController@all', $api);
$add('GET', '/api/v1/dashboard/kpis', 'Api\DashboardApiController@kpis', $api);
$add('GET', '/api/v1/dashboard/charts', 'Api\DashboardApiController@charts', $api);
$add('GET', '/api/v1/dashboard/calculations', 'Api\DashboardApiController@calculations', $api);

$add('GET', '/api/v1/ops/{table}/options/{field}', 'Api\OpsApiController@options', array_merge($api, ['permission' => 'ops:table:view']));
$add('POST', '/api/v1/ops/{table}/bulk', 'Api\OpsApiController@bulk', array_merge($api, ['permission' => 'ops:table:update']));
$add('POST', '/api/v1/ops/{table}/{id}/inline', 'Api\OpsApiController@inline', array_merge($api, ['permission' => 'ops:table:update']));
$add('GET', '/api/v1/ops/{table}', 'Api\OpsApiController@index', array_merge($api, ['permission' => 'ops:table:view']));
$add('POST', '/api/v1/ops/{table}', 'Api\OpsApiController@store', array_merge($api, ['permission' => 'ops:table:create']));
$add('GET', '/api/v1/ops/{table}/{id}', 'Api\OpsApiController@show', array_merge($api, ['permission' => 'ops:table:view']));
$add('PUT', '/api/v1/ops/{table}/{id}', 'Api\OpsApiController@update', array_merge($api, ['permission' => 'ops:table:update']));
$add('PATCH', '/api/v1/ops/{table}/{id}', 'Api\OpsApiController@update', array_merge($api, ['permission' => 'ops:table:update']));
$add('DELETE', '/api/v1/ops/{table}/{id}', 'Api\OpsApiController@destroy', array_merge($api, ['permission' => 'ops:table:delete']));

$add('GET', '/api/v1/notifications', 'Api\NotificationApiController@index', $api);
$add('POST', '/api/v1/notifications/read-all', 'Api\NotificationApiController@readAll', $api);
$add('POST', '/api/v1/notifications/{id}/read', 'Api\NotificationApiController@read', $api);
$add('GET', '/api/v1/community/messages', 'Api\CommunityApiController@messages', array_merge($api, ['permission' => 'community.view']));
$add('GET', '/api/v1/announcements', 'Api\AnnouncementApiController@index', array_merge($api, ['permission' => 'announcements.view']));
$add('POST', '/api/v1/announcements/{id}/read', 'Api\AnnouncementApiController@read', array_merge($api, ['permission' => 'announcements.view']));
$add('GET', '/api/v1/media', 'Api\MediaApiController@index', array_merge($api, ['permission' => 'media.view']));
$add('POST', '/api/v1/media/activate', 'Api\MediaApiController@activate', array_merge($api, ['permission' => 'media.manage']));

return $r;
