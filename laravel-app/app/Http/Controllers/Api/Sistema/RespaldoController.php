<?php

namespace App\Http\Controllers\Api\Sistema;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use ZipArchive;

class RespaldoController extends Controller
{
    private function checkAdmin(): ?JsonResponse
    {
        return $this->requireRole('admin');
    }

    public function getConfig(): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }
        return $this->jsonSuccess(['data' => BackupService::getConfig()]);
    }

    public function updateConfig(Request $request): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        $data = $this->getPayload($request);
        $cfg = BackupService::getConfig();
        $cfg['enabled'] = (bool) ($data['enabled'] ?? false);

        $reqDir = trim((string) ($data['directory'] ?? ''));
        if ($reqDir !== '' && !preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\/)/', $reqDir)) {
            return $this->jsonError('La ruta debe ser absoluta', 400);
        }

        $cfg['directory'] = $reqDir;
        $cfg['frequency_type'] = (string) ($data['frequency_type'] ?? 'startup');
        $cfg['frequency_value'] = (int) ($data['frequency_value'] ?? 1);

        BackupService::saveConfig($cfg);
        return $this->jsonSuccess(['message' => 'Configuración guardada exitosamente.']);
    }

    public function create(): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        [$ok, $result] = BackupService::createBackup('manual_backup');
        if ($ok) {
            return $this->jsonSuccess(['message' => 'Respaldo creado: ' . basename((string) $result)]);
        }
        return $this->jsonError((string) $result, 500);
    }

    public function list(): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }
        return $this->jsonSuccess(['data' => BackupService::listBackups()]);
    }

    public function delete(Request $request): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        $data = $this->getPayload($request);
        $filenames = $data['filenames'] ?? [];
        if (!is_array($filenames) || empty($filenames)) {
            return $this->jsonError('Ningún archivo seleccionado', 400);
        }

        [$deleted, $errors] = BackupService::deleteBackups($filenames);
        $msg = 'Archivos eliminados: ' . count($deleted) . '.';
        if (!empty($errors)) {
            $msg .= ' Errores: ' . count($errors) . '.';
        }
        return $this->jsonSuccess(['message' => $msg]);
    }

    public function download(string $filename): Response
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        $cfg = BackupService::getConfig();
        $backupDir = realpath((string) ($cfg['directory'] ?? ''));
        $safeName = basename($filename);
        if ($backupDir !== false) {
            $filePath = realpath($backupDir . DIRECTORY_SEPARATOR . $safeName);
            if ($filePath !== false && str_starts_with($filePath, $backupDir) && is_file($filePath)) {
                return response()->download($filePath, $safeName, ['Content-Type' => 'application/zip']);
            }
        }
        return $this->jsonError('Archivo no encontrado', 404);
    }

    public function restore(Request $request): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        if (!$request->hasFile('file')) {
            return $this->jsonError('No se envió ningún archivo.', 400);
        }
        $file = $request->file('file');
        if ($file === null || $file->getClientOriginalName() === '') {
            return $this->jsonError('Archivo vacío.', 400);
        }
        if ($file->getClientOriginalExtension() !== 'zip') {
            return $this->jsonError('Formato inválido. Debe ser un archivo .zip.', 400);
        }

        $baseDir = DatabaseService::getBaseDir();
        $tempPath = $baseDir . DIRECTORY_SEPARATOR . 'temp_restore.zip';

        try {
            DatabaseService::closeAllConnections();
            $file->move($baseDir, 'temp_restore.zip');
            $zip = new ZipArchive();
            if ($zip->open($tempPath) !== true) {
                @unlink($tempPath);
                return $this->jsonError('No se pudo abrir el archivo ZIP.', 400);
            }

            $restored = [];
            foreach (BackupService::DB_FILES as $db) {
                if ($zip->locateName($db) !== false) {
                    $zip->extractTo($baseDir, [$db]);
                    $restored[] = $db;
                }
            }

            $uploadsDir = DatabaseService::getStaticDir() . DIRECTORY_SEPARATOR . 'uploads';
            $restoredUploads = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (preg_match('#^(?:static/)?uploads/(documents|photos|qrs)/([A-Za-z0-9._-]+)$#', $entryName, $m)) {
                    $targetFolder = $uploadsDir . DIRECTORY_SEPARATOR . $m[1];
                    if (!is_dir($targetFolder)) {
                        @mkdir($targetFolder, 0775, true);
                    }
                    $content = $zip->getFromIndex($i);
                    if ($content !== false && @file_put_contents($targetFolder . DIRECTORY_SEPARATOR . $m[2], $content) !== false) {
                        $restoredUploads++;
                    }
                }
            }

            $zip->close();
            @unlink($tempPath);
            DatabaseService::initDb(true);

            $summary = 'Bases de datos restauradas: ' . (!empty($restored) ? implode(', ', $restored) : 'ninguna');
            if ($restoredUploads > 0) {
                $summary .= " · Archivos multimedia restaurados (uploads): {$restoredUploads}";
            }

            return $this->jsonSuccess([
                'message' => $summary . '. Reinicia el servidor si ves comportamientos inusuales.',
            ]);
        } catch (\Throwable $e) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function wipe(Request $request): JsonResponse
    {
        if ($err = $this->checkAdmin()) {
            return $err;
        }

        $data = $this->getPayload($request);
        $tables = $data['tables'] ?? [];
        if (!is_array($tables) || empty($tables)) {
            return $this->jsonError('Ninguna sección seleccionada para vaciar.', 400);
        }

        $inventoryId = DatabaseService::getCurrentInventoryId($request);
        [$ok, $msg] = BackupService::wipeTables($tables, $inventoryId);
        if ($ok) {
            return $this->jsonSuccess(['message' => $msg]);
        }
        return $this->jsonError($msg, 500);
    }
}
