<?php

namespace App\Services;

use ZipArchive;

class BackupService
{
    public const DB_FILES = ['inventario.db', 'oficina.db', 'sistemas.db'];

    private static bool $checkedThisBoot = false;

    public static function getConfigPath(): string
    {
        return DatabaseService::getBaseDir() . DIRECTORY_SEPARATOR . 'config_backup.json';
    }

    public static function getDefaultConfig(): array
    {
        return [
            'enabled' => false,
            'directory' => DatabaseService::getBaseDir() . DIRECTORY_SEPARATOR . 'backups',
            'frequency_type' => 'startup',
            'frequency_value' => 1,
            'last_backup_date' => null,
        ];
    }

    public static function getConfig(): array
    {
        $path = self::getConfigPath();
        $default = self::getDefaultConfig();
        if (!is_file($path)) {
            return $default;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return $default;
        }
        return array_merge($default, $decoded);
    }

    public static function saveConfig(array $cfg): void
    {
        file_put_contents(self::getConfigPath(), json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function ensureBackupDir(string $dirPath): bool
    {
        if (is_dir($dirPath)) {
            return true;
        }
        return @mkdir($dirPath, 0775, true);
    }

    public static function createBackup(string $prefix = 'backup'): array
    {
        $cfg = self::getConfig();
        $backupDir = (string) ($cfg['directory'] ?? self::getDefaultConfig()['directory']);
        if (!self::ensureBackupDir($backupDir)) {
            return [false, 'No se pudo crear o acceder al directorio de respaldos.'];
        }

        $timestamp = date('Ymd_His');
        $zipFilename = "{$prefix}_{$timestamp}.zip";
        $zipPath = rtrim($backupDir, '\\/') . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return [false, 'No se pudo inicializar el archivo ZIP de respaldo.'];
        }

        $baseDir = DatabaseService::getBaseDir();
        foreach (self::DB_FILES as $db) {
            $dbPath = $baseDir . DIRECTORY_SEPARATOR . $db;
            if (is_file($dbPath)) {
                $zip->addFile($dbPath, $db);
            }
        }

        $uploadsDir = DatabaseService::getStaticDir() . DIRECTORY_SEPARATOR . 'uploads';
        foreach (['documents', 'photos', 'qrs'] as $folder) {
            $folderPath = $uploadsDir . DIRECTORY_SEPARATOR . $folder;
            if (!is_dir($folderPath)) {
                continue;
            }
            foreach (scandir($folderPath) ?: [] as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $fullPath = $folderPath . DIRECTORY_SEPARATOR . $file;
                if (is_file($fullPath)) {
                    $zip->addFile($fullPath, "uploads/{$folder}/{$file}");
                }
            }
        }
        $zip->close();

        return [true, $zipPath];
    }

    public static function listBackups(): array
    {
        $cfg = self::getConfig();
        $backupDir = (string) ($cfg['directory'] ?? self::getDefaultConfig()['directory']);
        if (!is_dir($backupDir)) {
            return [];
        }

        $files = [];
        foreach (scandir($backupDir) ?: [] as $f) {
            if (!str_ends_with(strtolower($f), '.zip')) {
                continue;
            }
            $fullPath = rtrim($backupDir, '\\/') . DIRECTORY_SEPARATOR . $f;
            if (!is_file($fullPath)) {
                continue;
            }
            $files[] = [
                'filename' => $f,
                'size_bytes' => (int) filesize($fullPath),
                'created_at' => date('c', (int) filemtime($fullPath)),
            ];
        }

        usort($files, fn (array $a, array $b) => strcmp($b['created_at'], $a['created_at']));
        return $files;
    }

    public static function deleteBackups(array $filenames): array
    {
        $cfg = self::getConfig();
        $backupDir = realpath((string) ($cfg['directory'] ?? self::getDefaultConfig()['directory']));
        $deleted = [];
        $errors = [];

        if ($backupDir === false) {
            return [$deleted, ['Directorio de respaldos inexistente']];
        }

        foreach ($filenames as $f) {
            $safeName = basename((string) $f);
            $path = realpath($backupDir . DIRECTORY_SEPARATOR . $safeName);
            if ($path !== false && str_starts_with($path, $backupDir) && is_file($path)) {
                if (@unlink($path)) {
                    $deleted[] = $safeName;
                } else {
                    $errors[] = "{$safeName}: No se pudo eliminar";
                }
            }
        }

        return [$deleted, $errors];
    }

    public static function wipeTables(array $tablesToWipe, string $inventoryId): array
    {
        [$ok, $result] = self::createBackup('pre_wipe_backup');
        if (!$ok) {
            return [false, "Falló el respaldo preventivo: {$result}"];
        }

        $dbFile = DatabaseService::INVENTORY_DB_MAP[$inventoryId] ?? "{$inventoryId}.db";
        $dbPath = DatabaseService::getBaseDir() . DIRECTORY_SEPARATOR . $dbFile;
        if (!is_file($dbPath)) {
            return [false, "La base de datos {$dbFile} no existe."];
        }

        $allowedWipe = ['substances', 'chemical_materials', 'didactic_materials', 'equipos', 'loans', 'control_mayor_records', 'change_history', 'change_requests'];
        $wiped = [];

        try {
            $pdo = DatabaseService::openSqlite($dbPath);
            foreach ($tablesToWipe as $table) {
                $t = (string) $table;
                if (in_array($t, $allowedWipe, true)) {
                    try {
                        $pdo->exec("DELETE FROM {$t}");
                        $wiped[] = $t;
                    } catch (\Throwable) {
                    }
                }
            }
        } catch (\Throwable $e) {
            return [false, 'Error accediendo a la base de datos: ' . $e->getMessage()];
        }

        $backupBase = basename((string) $result);
        return [true, 'Secciones vaciadas: ' . implode(', ', $wiped) . ". Respaldo guardado como {$backupBase}"];
    }

    public static function checkAndRunAutoBackupOncePerProcess(): void
    {
        if (self::$checkedThisBoot) {
            return;
        }
        self::$checkedThisBoot = true;
        $cfg = self::getConfig();
        if (empty($cfg['enabled'])) {
            return;
        }
        $freqType = (string) ($cfg['frequency_type'] ?? 'startup');
        if ($freqType === 'startup') {
            $last = $cfg['last_backup_date'] ?? null;
            if ($last && (time() - strtotime((string) $last)) < 300) {
                return;
            }
        }
        self::checkAndRunAutoBackup();
    }

    public static function checkAndRunAutoBackup(): void
    {
        $cfg = self::getConfig();
        if (empty($cfg['enabled'])) {
            return;
        }

        $freqType = (string) ($cfg['frequency_type'] ?? 'startup');
        $freqVal = max(1, (int) ($cfg['frequency_value'] ?? 1));
        $lastDateStr = $cfg['last_backup_date'] ?? null;

        $shouldRun = false;
        $now = time();

        if ($freqType === 'startup') {
            $shouldRun = true;
        } elseif (!empty($lastDateStr)) {
            $lastTs = strtotime((string) $lastDateStr);
            if ($lastTs === false) {
                $shouldRun = true;
            } elseif ($freqType === 'days' && $now >= ($lastTs + ($freqVal * 86400))) {
                $shouldRun = true;
            } elseif ($freqType === 'months' && $now >= ($lastTs + ($freqVal * 30 * 86400))) {
                $shouldRun = true;
            }
        } else {
            $shouldRun = true;
        }

        if ($shouldRun) {
            [$ok] = self::createBackup('autobackup');
            if ($ok) {
                $cfg['last_backup_date'] = date('c', $now);
                self::saveConfig($cfg);
            }
        }
    }
}
