<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class ChequeoInventarioController extends Controller
{
    private const TABLE_SELECT_QR = [
        'substances' => 'SELECT * FROM substances WHERE qr_content = ? LIMIT 1',
        'chemical_materials' => 'SELECT * FROM chemical_materials WHERE qr_content = ? LIMIT 1',
        'didactic_materials' => 'SELECT * FROM didactic_materials WHERE qr_content = ? LIMIT 1',
        'equipos' => 'SELECT * FROM equipos WHERE qr_content = ? LIMIT 1',
    ];

    private const TABLE_SELECT_ID = [
        'substances' => 'SELECT * FROM substances WHERE id = ? LIMIT 1',
        'chemical_materials' => 'SELECT * FROM chemical_materials WHERE id = ? LIMIT 1',
        'didactic_materials' => 'SELECT * FROM didactic_materials WHERE id = ? LIMIT 1',
        'equipos' => 'SELECT * FROM equipos WHERE id = ? LIMIT 1',
    ];

    private function resolveQr(string $qrCode, PDO $pdo): array
    {
        $tables = [
            'substances' => 'substance',
            'chemical_materials' => 'chemical_material',
            'didactic_materials' => 'didactic_material',
            'equipos' => 'equipo',
        ];

        foreach ($tables as $table => $typeName) {
            try {
                $stmt = $pdo->prepare(self::TABLE_SELECT_QR[$table]);
                $stmt->execute([$qrCode]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    return [$table, $typeName, $row];
                }
            } catch (\Throwable) {
            }
        }

        if (preg_match('/^LAB-([A-Z_]+)-(\d+)$/i', $qrCode, $m)) {
            $rawTable = strtolower($m[1]);
            $itemId = (int) $m[2];
            $tableMap = [
                'sub' => 'substances',
                'substances' => 'substances',
                'chemical_materials' => 'chemical_materials',
                'chem' => 'chemical_materials',
                'did' => 'didactic_materials',
                'didactic_materials' => 'didactic_materials',
                'equipo' => 'equipos',
                'equipos' => 'equipos',
            ];
            $table = $tableMap[$rawTable] ?? null;
            if ($table && isset(self::TABLE_SELECT_ID[$table])) {
                try {
                    $stmt = $pdo->prepare(self::TABLE_SELECT_ID[$table]);
                    $stmt->execute([$itemId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        return [$table, $tables[$table], $row];
                    }
                } catch (\Throwable) {
                }
            }
        }

        return [null, null, null];
    }

    public function list(Request $request): JsonResponse
    {
        $category = trim((string) $request->query('category', 'substances'));
        $allowed = ['substances', 'chemical_materials', 'didactic_materials', 'equipos'];
        if (!in_array($category, $allowed, true)) {
            return $this->jsonError('Categoría no válida', 400);
        }

        $queries = [
            'substances' => 'SELECT id, name, stock_units, qr_content, location, image_path, chemical_formula, cas_number, unit, quantity FROM substances ORDER BY name ASC',
            'chemical_materials' => 'SELECT id, name, quantity, qr_content, location, image_path, inventory_number, serial_number, no_sep, category FROM chemical_materials ORDER BY name ASC',
            'didactic_materials' => 'SELECT id, name, quantity, qr_content, location, image_path, category FROM didactic_materials ORDER BY name ASC',
            'equipos' => 'SELECT id, nombre AS name, 1 AS quantity, NULL AS qr_content, NULL AS location, NULL AS image_path, no_inventario AS inventory_number, serie AS serial_number, NULL AS no_sep, NULL AS category FROM equipos ORDER BY nombre ASC',
        ];

        try {
            $pdo = DatabaseService::getConnection();
            $rows = $pdo->query($queries[$category])->fetchAll(PDO::FETCH_ASSOC);
            return $this->jsonSuccess(['category' => $category, 'data' => $rows]);
        } catch (\Throwable) {
            return $this->jsonSuccess([
                'category' => $category,
                'data' => [],
                'warning' => 'No se pudo cargar el inventario de esta categoría.',
            ]);
        }
    }

    public function scan(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $qrCode = trim((string) ($data['qr_code'] ?? ''));
        if ($qrCode === '') {
            return $this->jsonError('Código QR vacío', 400);
        }

        try {
            $pdo = DatabaseService::getConnection();
            [$table, $typeName, $item] = $this->resolveQr($qrCode, $pdo);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }

        if (!$item) {
            return response()->json(['status' => 'not_found', 'message' => 'QR no reconocido en el inventario']);
        }

        return $this->jsonSuccess([
            'table' => $table,
            'type' => $typeName,
            'data' => $item,
        ]);
    }

    public function addStock(Request $request): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }

        $data = $this->getPayload($request);
        $table = trim((string) ($data['table'] ?? ''));
        $itemId = $data['id'] ?? null;
        $increment = (int) ($data['increment'] ?? 1);

        $allowed = ['substances', 'chemical_materials', 'didactic_materials', 'equipos'];
        if (!in_array($table, $allowed, true)) {
            return $this->jsonError('Tabla no válida', 400);
        }
        if (!$itemId) {
            return $this->jsonError('ID requerido', 400);
        }

        $stockSelect = [
            'substances' => 'SELECT stock_units AS qty FROM substances WHERE id = ? LIMIT 1',
            'chemical_materials' => 'SELECT quantity AS qty FROM chemical_materials WHERE id = ? LIMIT 1',
            'didactic_materials' => 'SELECT quantity AS qty FROM didactic_materials WHERE id = ? LIMIT 1',
            'equipos' => 'SELECT 1 AS qty FROM equipos WHERE id = ? LIMIT 1',
        ];
        $stockUpdate = [
            'substances' => 'UPDATE substances SET stock_units = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            'chemical_materials' => 'UPDATE chemical_materials SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            'didactic_materials' => 'UPDATE didactic_materials SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            'equipos' => 'UPDATE equipos SET updated_at = CURRENT_TIMESTAMP WHERE id = ?',
        ];

        try {
            $pdo = DatabaseService::getConnection();
            $stmt = $pdo->prepare($stockSelect[$table]);
            $stmt->execute([$itemId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $this->jsonError('Elemento no encontrado', 404);
            }

            if ($table === 'equipos') {
                $pdo->prepare($stockUpdate['equipos'])->execute([$itemId]);
            } else {
                $newQty = (float) ($row['qty'] ?: 1) + $increment;
                $pdo->prepare($stockUpdate[$table])->execute([$newQty, $itemId]);
            }

            $fullStmt = $pdo->prepare(self::TABLE_SELECT_ID[$table]);
            $fullStmt->execute([$itemId]);
            return $this->jsonSuccess(['data' => $fullStmt->fetch(PDO::FETCH_ASSOC)]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function saveSession(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $category = (string) ($data['category'] ?? 'unknown');
        $total = (int) ($data['total'] ?? 0);
        $checked = (int) ($data['checked'] ?? 0);
        $missingIds = $data['missing_ids'] ?? [];
        $responsible = $this->getSessionUser() ?? 'Sistema Local';

        try {
            $pdo = DatabaseService::getConnection();
            $detail = "Chequeo de inventario — {$category} | Presentes: {$checked}/{$total} | IDs faltantes: " . json_encode($missingIds);
            $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, new_value, timestamp) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)')
                ->execute([$responsible, 'CHEQUEO', $category, 0, $detail]);

            return $this->jsonSuccess(['message' => 'Sesión de chequeo guardada']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
