<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;

/**
 * Portable pure-PHP database dump. Works without shell access or mysqldump:
 * reads SHOW CREATE TABLE + rows through PDO and writes a .sql file to
 * storage/backups. Created_at timestamps are preserved.
 */
final class BackupService
{
    public static function directory(): string
    {
        $dir = (string) config('paths.backups', BASE_PATH . '/storage/backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return rtrim($dir, '/\\');
    }

    /** @return string absolute path of the created backup */
    public static function create(): string
    {
        $pdo = DB::pdo();
        $filename = 'farm-system-' . date('Ymd-His') . '.sql';
        $path = self::directory() . DIRECTORY_SEPARATOR . $filename;
        $fh = fopen($path, 'wb');
        if ($fh === false) {
            throw new \RuntimeException('Could not create backup file. Check storage/backups permissions.');
        }
        try {
            fwrite($fh, "-- Verdant Farm OS database backup\n-- Generated: " . date('c') . "\n-- Database: " . config('db.name') . "\n\n");
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");
            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);
            foreach ($tables as $t) {
                $table = (string) $t[0];
                DB::assertIdentifier($table);
                $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(\PDO::FETCH_NUM);
                fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n\n");
                $stmt = $pdo->query("SELECT * FROM `$table`");
                $batch = [];
                $columns = null;
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    if ($columns === null) {
                        $columns = array_keys($row);
                    }
                    $vals = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($value) || is_float($value)) {
                            $vals[] = (string) $value;
                        } else {
                            $vals[] = $pdo->quote((string) $value);
                        }
                    }
                    $batch[] = '(' . implode(',', $vals) . ')';
                    if (count($batch) >= 100) {
                        fwrite($fh, "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch && $columns !== null) {
                    fwrite($fh, "INSERT INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                fwrite($fh, "\n");
            }
            // Triggers (e.g. append-only activity_log guards).
            try {
                $triggers = $pdo->query('SHOW TRIGGERS')->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($triggers as $trigger) {
                    $name = (string) $trigger['Trigger'];
                    $stmt = $pdo->prepare('SHOW CREATE TRIGGER `' . str_replace('`', '', $name) . '`');
                    $stmt->execute();
                    $row = $stmt->fetch(\PDO::FETCH_NUM);
                    if ($row && !empty($row[2])) {
                        fwrite($fh, "DELIMITER $$\n" . $row[2] . "$$\nDELIMITER ;\n\n");
                    }
                }
            } catch (\Throwable $e) {
                // Trigger export is best-effort; tables and data are complete.
            }
            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n-- End of backup\n");
        } finally {
            fclose($fh);
        }
        AuditService::log('create', 'backup', null, null, ['filename' => $filename, 'size_bytes' => filesize($path), 'by' => Auth::id()]);
        return $path;
    }

    /** @return array<int,array{filename:string,size_bytes:int,created_at:int,path:string}> */
    public static function list(): array
    {
        $dir = self::directory();
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        usort($files, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));
        return array_map(static fn(string $f): array => [
            'filename' => basename($f), 'size_bytes' => (int) filesize($f), 'created_at' => (int) filemtime($f), 'path' => $f,
        ], $files);
    }

    public static function safePath(string $filename): string
    {
        $filename = basename($filename);
        if (!preg_match('/^[A-Za-z0-9._-]+\.sql$/', $filename)) {
            throw new \RuntimeException('Invalid backup filename.');
        }
        $path = self::directory() . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            throw new \RuntimeException('Backup file not found.');
        }
        return $path;
    }
}
