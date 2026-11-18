<?php

namespace App\Http\Controllers\Api\Sistema;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use App\Services\FileUploadService;
use App\Services\XlsxWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use PDO;

class HerramientasController extends Controller
{
    public function health(): JsonResponse
    {
        $report = DatabaseService::getHealthReport();
        $statusCode = $report['status'] === 'ok' ? 200 : 503;
        return $this->jsonSuccess(['data' => $report], $statusCode);
    }

    public function uploadPhoto(Request $request): JsonResponse
    {
        try {
            if ($request->isJson()) {
                $data = $request->json();
                $imageData = $data['image'] ?? null;
                if (is_string($imageData) && trim($imageData) !== '') {
                    $path = FileUploadService::storePhotoFromBase64($imageData, 'photo');
                    return $this->jsonSuccess(['image_path' => $path]);
                }
            }

            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                if ($file !== null && $file->getClientOriginalName() !== '') {
                    $path = FileUploadService::storePhotoFromUploadedFile($file, 'photo');
                    return $this->jsonSuccess(['image_path' => $path]);
                }
            }

            return $this->jsonError('No se recibió ninguna imagen válida', 400);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function uploadPdf(Request $request): JsonResponse
    {
        try {
            if ($request->hasFile('pdf')) {
                $file = $request->file('pdf');
                if ($file !== null && $file->getClientOriginalName() !== '') {
                    $path = FileUploadService::storePdfFromUploadedFile($file, 'doc');
                    return $this->jsonSuccess(['pdf_path' => $path]);
                }
            }

            return $this->jsonError('No se recibió ningún archivo PDF válido', 400);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function scanQr(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $qrCode = trim((string) ($data['qr_code'] ?? ($data['qr_content'] ?? '')));
        if ($qrCode === '') {
            return $this->jsonError('Falta el código QR', 400);
        }

        $pdo = DatabaseService::getConnection();

        $intId = -1;
        if (preg_match('/substance[s]?\/(\d+)/i', $qrCode, $m) || preg_match('/LAB-SUB(?:STANCES)?-(\d+)/i', $qrCode, $m)) {
            $intId = (int) $m[1];
        } elseif (ctype_digit($qrCode)) {
            $intId = (int) $qrCode;
        }

        if ($intId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM substances WHERE id = ? LIMIT 1');
            $stmt->execute([$intId]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($sub) {
                return $this->jsonSuccess(['type' => 'substance', 'data' => $sub]);
            }
        }

        // Búsqueda indexada rápida en substances (sin cargar toda la tabla en memoria)
        $subStmt = $pdo->prepare("SELECT * FROM substances
            WHERE UPPER(qr_content) = UPPER(?)
               OR UPPER(cas_number) = UPPER(?)
               OR LOWER(name) LIKE ?
            LIMIT 1");
        $subStmt->execute([$qrCode, $qrCode, '%' . mb_strtolower($qrCode) . '%']);
        $sub = $subStmt->fetch(PDO::FETCH_ASSOC);

        if (!$sub) {
            $subFallback = $pdo->prepare("SELECT * FROM substances
                WHERE (cas_number IS NOT NULL AND LENGTH(TRIM(cas_number)) >= 4 AND INSTR(?, TRIM(cas_number)) > 0)
                   OR (name IS NOT NULL AND LENGTH(TRIM(name)) >= 3 AND INSTR(LOWER(?), LOWER(TRIM(name))) > 0)
                LIMIT 1");
            $subFallback->execute([$qrCode, $qrCode]);
            $sub = $subFallback->fetch(PDO::FETCH_ASSOC);
        }

        if ($sub) {
            return $this->jsonSuccess(['type' => 'substance', 'data' => $sub]);
        }

        $chemId = $intId;
        if (preg_match('/chemical_materials\/(\d+)/i', $qrCode, $m) || preg_match('/LAB-CHM-(\d+)/i', $qrCode, $m)) {
            $chemId = (int) $m[1];
        }
        $chemStmt = $pdo->prepare("SELECT * FROM chemical_materials
            WHERE id = ? OR qr_content = ? OR ('LAB-CHEMICAL_MATERIALS-' || id) = ? OR ('LAB-CHM-' || id) = ? OR barcode = ? OR inventory_number = ? OR serial_number = ? LIMIT 1");
        $chemStmt->execute([$chemId, $qrCode, $qrCode, $qrCode, $qrCode, $qrCode, $qrCode]);
        $chem = $chemStmt->fetch(PDO::FETCH_ASSOC);
        if ($chem) {
            return $this->jsonSuccess(['type' => 'chemical_material', 'data' => $chem]);
        }

        $didId = $intId;
        if (preg_match('/didactic_materials\/(\d+)/i', $qrCode, $m) || preg_match('/LAB-DID-(\d+)/i', $qrCode, $m)) {
            $didId = (int) $m[1];
        }
        $didStmt = $pdo->prepare("SELECT * FROM didactic_materials
            WHERE id = ? OR qr_content = ? OR ('LAB-DIDACTIC_MATERIALS-' || id) = ? OR ('LAB-DID-' || id) = ? LIMIT 1");
        $didStmt->execute([$didId, $qrCode, $qrCode, $qrCode]);
        $did = $didStmt->fetch(PDO::FETCH_ASSOC);
        if ($did) {
            return $this->jsonSuccess(['type' => 'didactic_material', 'data' => $did]);
        }

        return $this->jsonError("No se encontró ningún reactivo o material con el código QR: {$qrCode}", 404);
    }

    public function exportDatabase(): Response
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }
        $dbPath = DatabaseService::getMainDbPath();
        if (!is_file($dbPath)) {
            return $this->jsonError('Base de datos no encontrada', 404);
        }
        return response()->download($dbPath, 'inventario_backup.db', ['Content-Type' => 'application/octet-stream']);
    }

    public function importDatabase(Request $request): JsonResponse
    {
        if ($err = $this->requireRole('admin')) {
            return $err;
        }

        try {
            if (!$request->hasFile('database')) {
                return $this->jsonError('No se recibió ningún archivo', 400);
            }
            $file = $request->file('database');
            if ($file === null || $file->getClientOriginalName() === '') {
                return $this->jsonError('Nombre de archivo vacío', 400);
            }

            FileUploadService::validateUploadedSqlite($file);

            $dbPath = DatabaseService::getMainDbPath();
            $tempPath = $dbPath . '.temp';
            $file->move(dirname($dbPath), basename($tempPath));

            try {
                $testPdo = DatabaseService::openSqlite($tempPath, false);
                $tables = $testPdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
                $testPdo = null;

                if (!in_array('substances', $tables, true) || !in_array('users', $tables, true)) {
                    @unlink($tempPath);
                    return $this->jsonError('El archivo de base de datos no es válido o no tiene la estructura de LabKeep', 400);
                }
            } catch (\Throwable $dbErr) {
                if (is_file($tempPath)) {
                    @unlink($tempPath);
                }
                return $this->jsonError('Archivo de base de datos corrupto o inválido: ' . $dbErr->getMessage(), 400);
            }

            DatabaseService::closeAllConnections();
            $backupPath = $dbPath . '.bak';
            if (is_file($dbPath)) {
                if (is_file($backupPath)) {
                    @unlink($backupPath);
                }
                @rename($dbPath, $backupPath);
            }
            @rename($tempPath, $dbPath);
            DatabaseService::initDb(true);

            return $this->jsonSuccess(['message' => 'Base de datos importada exitosamente']);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function exportExcel(Request $request): Response
    {
        $invId = strtolower(trim((string) ($request->header('x-inventory-id') ?? $request->query('inventory') ?? 'sistemas')));
        if (!array_key_exists($invId, DatabaseService::INVENTORY_DB_MAP)) {
            $invId = 'sistemas';
        }

        $pdo = DatabaseService::getConnection($invId);

        try {
            if (in_array($invId, ['sistemas', 'oficina'], true)) {
                $sheetTitle = 'Inventario ' . ucfirst($invId);
                $headers = [
                    'ID Sistema', 'ID Original', 'Nombre del Bien / Equipo', 'No. de Inventario',
                    'No. SEP', 'No. de Serie', 'Categoría', 'Ubicación', 'Estado / Condición',
                    'Cantidad', 'Unidad', 'Responsable', 'Observaciones / Características',
                    'Tiene Fotografía', 'Ruta de Fotografía',
                ];

                $rawRows = $pdo->query('SELECT id, original_id, name, inventory_number, no_sep, serial_number,
                    category, location, status, quantity, unit, responsible, observations, image_path
                    FROM chemical_materials ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

                if (empty($rawRows)) {
                    $rawRows = $pdo->query("SELECT id, original_id, nombre as name, no_inventario as inventory_number, no_sep,
                        serie as serial_number, 'Equipo' as category, 'Sistemas' as location,
                        'Buenas Condiciones' as status, 1 as quantity, 'piezas' as unit,
                        'Depto Sistemas' as responsible, caracteristicas_bien as observations, image_path
                        FROM equipos ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
                }

                $rows = [];
                foreach ($rawRows as $r) {
                    $hasImg = !empty($r['image_path']) ? 'Sí' : 'No';
                    $rows[] = [
                        (int) ($r['id'] ?? 0),
                        $r['original_id'] ?? '',
                        $r['name'] ?? '',
                        $r['inventory_number'] ?? '',
                        $r['no_sep'] ?? '',
                        $r['serial_number'] ?? '',
                        $r['category'] ?? 'Equipo',
                        $r['location'] ?? '',
                        $r['status'] ?? 'Operativo',
                        is_numeric($r['quantity'] ?? null) ? (float) $r['quantity'] : 1,
                        $r['unit'] ?? 'pzas',
                        $r['responsible'] ?? '',
                        $r['observations'] ?? '',
                        $hasImg,
                        $r['image_path'] ?? '',
                    ];
                }
            } else {
                $sheetTitle = 'Sustancias Químicas';
                $headers = [
                    'ID', 'Nombre', 'Fórmula', 'CAS', 'Grupo', 'Estado Físico',
                    'Cantidad', 'Unidad', 'Ubicación', 'Vencimiento', 'Responsable',
                    'Observaciones', 'Tiene Foto', 'Ruta Foto',
                ];

                $rawRows = $pdo->query('SELECT * FROM substances ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
                $rows = [];
                foreach ($rawRows as $r) {
                    $hasImg = (!empty($r['image_path']) && trim((string) $r['image_path']) !== '') ? 'SÍ' : 'NO';
                    $rows[] = [
                        (int) ($r['id'] ?? 0),
                        $r['name'] ?? '',
                        $r['chemical_formula'] ?? '',
                        $r['cas_number'] ?? '',
                        $r['substance_group'] ?? '',
                        $r['physical_state'] ?? '',
                        is_numeric($r['quantity'] ?? null) ? (float) $r['quantity'] : 1,
                        $r['unit'] ?? '',
                        $r['location'] ?? '',
                        $r['expiration_date'] ?? '',
                        $r['responsible'] ?? '',
                        $r['observations'] ?? '',
                        $hasImg,
                        $r['image_path'] ?? '',
                    ];
                }
            }

            $xlsxBytes = XlsxWriter::buildXlsxBytes($sheetTitle, $headers, $rows);
            $filename = 'Inventario_' . ucfirst($invId) . '_ITMA2.xlsx';

            return response()->make($xlsxBytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => (string) strlen($xlsxBytes),
            ]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
