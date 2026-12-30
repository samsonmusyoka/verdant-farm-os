<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Response;
use App\Services\BackupService;

final class AdminController extends Controller
{
    public function auditLog(): void
    {
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'action' => trim((string) ($_GET['action'] ?? '')),
            'entity' => trim((string) ($_GET['entity'] ?? '')),
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(al.entity_type LIKE ? OR u.name LIKE ? OR al.action LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if ($filters['action'] !== '') {
            $where[] = 'al.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['entity'] !== '') {
            $where[] = 'al.entity_type = ?';
            $params[] = $filters['entity'];
        }
        $whereSql = implode(' AND ', $where);
        $perPage = 25;
        $total = (int) DB::fetchColumn("SELECT COUNT(*) FROM activity_log al LEFT JOIN users u ON u.id = al.user_id WHERE $whereSql", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        $logs = DB::fetchAll(
            "SELECT al.*, u.name AS user_name FROM activity_log al LEFT JOIN users u ON u.id = al.user_id WHERE $whereSql ORDER BY al.id DESC LIMIT $perPage OFFSET $offset",
            $params
        );
        $actions = array_column(DB::fetchAll('SELECT DISTINCT action FROM activity_log ORDER BY action'), 'action');
        $entities = array_column(DB::fetchAll('SELECT DISTINCT entity_type FROM activity_log ORDER BY entity_type'), 'entity_type');
        $this->view('admin/audit', [
            'title' => 'Audit log', 'logs' => $logs, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => $filters, 'actions' => $actions, 'entities' => $entities,
        ]);
    }

    public function backup(): void
    {
        $this->view('admin/backup', ['title' => 'Backups', 'backups' => BackupService::list()]);
    }

    public function createBackup(): void
    {
        try {
            $filename = BackupService::create();
            $this->flashSuccess('Database backup created: ' . $filename);
        } catch (\Throwable $e) {
            $this->flashError('Backup failed: ' . $e->getMessage());
        }
        $this->redirect('/admin/backup');
    }

    public function downloadBackup(): void
    {
        $filename = (string) ($_GET['file'] ?? '');
        try {
            $path = BackupService::safePath($filename);
            Response::file($path, basename($path), 'application/sql');
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
            $this->redirect('/admin/backup');
        }
    }
}
