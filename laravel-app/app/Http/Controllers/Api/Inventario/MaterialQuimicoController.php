<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Services\ChangeRequestService;
use App\Services\DatabaseService;
use App\Services\InventoryRepository;
use App\Services\QrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class MaterialQuimicoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $location = trim((string) $request->query('location', ''));
        $status = trim((string) $request->query('status', ''));
        $similarTo = trim((string) $request->query('similar_to', ''));

        $pdo = DatabaseService::getConnection();

        if ($similarTo !== '') {
            $stmt = $pdo->prepare('SELECT * FROM chemical_materials WHERE id = ? LIMIT 1');
            $stmt->execute([$similarTo]);
            $baseItem = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$baseItem) {
                return $this->jsonError('Material base no encontrado', 404);
            }

            $simStmt = $pdo->prepare("SELECT * FROM chemical_materials WHERE id != ? AND (
                (category IS NOT NULL AND category != '' AND category = ?) OR
                (status IS NOT NULL AND status != '' AND status = ?) OR
                (location IS NOT NULL AND location != '' AND location = ?)
            )");
            $simStmt->execute([$baseItem['id'], $baseItem['category'], $baseItem['status'], $baseItem['location']]);
            return $this->jsonSuccess(['data' => $simStmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        $query = 'SELECT * FROM chemical_materials WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $query .= ' AND (
                CAST(id AS TEXT) LIKE ? OR
                original_id LIKE ? OR
                barcode LIKE ? OR
                name LIKE ? OR
                category LIKE ? OR
                location LIKE ? OR
                status LIKE ? OR
                responsible LIKE ? OR
                observations LIKE ? OR
                inventory_number LIKE ? OR
                serial_number LIKE ? OR
                no_sep LIKE ?
            )';
            $like = "%{$search}%";
            for ($i = 0; $i < 12; $i++) {
                $params[] = $like;
            }
        }
        if ($category !== '') {
            $query .= ' AND category LIKE ?';
            $params[] = "%{$category}%";
        }
        if ($location !== '') {
            $query .= ' AND location LIKE ?';
            $params[] = "%{$location}%";
        }
        if ($status !== '') {
            $query .= ' AND status LIKE ?';
            $params[] = "%{$status}%";
        }

        $query .= ' ORDER BY id DESC';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $this->jsonSuccess(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    public function show(int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM chemical_materials WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->jsonError('Material no encontrado', 404);
        }

        if (empty($row['qr_path']) || empty($row['qr_content'])) {
            try {
                [$qrPath, $qrContent] = QrService::generateQr('chemical_materials', $id, $row['qr_content'] ?? null);
                $pdo->prepare('UPDATE chemical_materials SET qr_path = ?, qr_content = ? WHERE id = ?')->execute([$qrPath, $qrContent, $id]);
                $row['qr_path'] = $qrPath;
                $row['qr_content'] = $qrContent;
            } catch (\Throwable) {
            }
        }

        return $this->jsonSuccess(['data' => $row]);
    }

    public function siblings(int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id, name FROM chemical_materials WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $base = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$base) {
            return $this->jsonError('Material no encontrado', 404);
        }

        $sStmt = $pdo->prepare('SELECT id, name, inventory_number, serial_number, no_sep, status, location, quantity, unit, observations, qr_content, updated_at
            FROM chemical_materials WHERE TRIM(LOWER(name)) = TRIM(LOWER(?)) ORDER BY inventory_number ASC, id ASC');
        $sStmt->execute([$base['name']]);
        $siblings = $sStmt->fetchAll(PDO::FETCH_ASSOC);

        $statusSummary = [];
        foreach ($siblings as $s) {
            $st = $s['status'] ?: 'Sin estado';
            $statusSummary[$st] = ($statusSummary[$st] ?? 0) + 1;
        }

        return $this->jsonSuccess([
            'current_id' => $id,
            'total' => count($siblings),
            'status_summary' => $statusSummary,
            'data' => $siblings,
        ]);
    }

    public function templates(): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $rows = $pdo->query('SELECT id, name, category, location, status, observations, image_path, COUNT(*) as unit_count
            FROM chemical_materials GROUP BY LOWER(TRIM(name)) ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
        return $this->jsonSuccess(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'chemical_materials', 'CREACION')) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return $this->jsonError('El nombre del material es obligatorio', 400);
        }

        $qtyRaw = $data['quantity'] ?? '1';
        if ($qtyRaw === '' || $qtyRaw === null) {
            $qtyRaw = '1';
        }
        if (!is_numeric($qtyRaw)) {
            return $this->jsonError('La cantidad debe ser un número válido', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::createChemicalMaterial($pdo, $data, $userResponsible);
            return $this->jsonSuccess(['data' => $row], 201);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'chemical_materials', 'EDICION', $id)) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        if (array_key_exists('name', $data) && $data['name'] !== null && trim((string) $data['name']) === '') {
            return $this->jsonError('El nombre del material es obligatorio', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::updateChemicalMaterial($pdo, $id, $data, $userResponsible);
            if ($row === null) {
                return $this->jsonError('Material no encontrado', 404);
            }
            return $this->jsonSuccess(['data' => $row]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function barcodeLookup(string $barcode): JsonResponse
    {
        $clean = trim($barcode);
        if ($clean === '') {
            return $this->jsonError('Código de barras no proporcionado', 400);
        }

        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM chemical_materials WHERE barcode = ? OR inventory_number = ? OR serial_number = ? LIMIT 1');
        $stmt->execute([$clean, $clean, $clean]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            return $this->jsonSuccess([
                'source' => 'local',
                'message' => 'Producto encontrado en inventario local',
                'data' => $existing,
            ]);
        }

        try {
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'header' => "User-Agent: LabKeep/1.0 (Laboratorio ITMA II)\r\n",
                ],
            ]);
            $raw = @file_get_contents("https://world.openfoodfacts.org/api/v0/product/" . urlencode($clean) . ".json", false, $ctx);
            if ($raw !== false) {
                $extData = json_decode($raw, true);
                if (is_array($extData) && ($extData['status'] ?? 0) === 1 && !empty($extData['product'])) {
                    $prod = $extData['product'];
                    $prodName = $prod['product_name_es'] ?? $prod['product_name'] ?? $prod['brands'] ?? "Producto EAN {$clean}";
                    $brand = (string) ($prod['brands'] ?? '');
                    $qty = (string) ($prod['quantity'] ?? '');
                    $cats = (string) ($prod['categories'] ?? '');
                    $imgUrl = $prod['image_front_url'] ?? ($prod['image_url'] ?? '');

                    return $this->jsonSuccess([
                        'source' => 'external',
                        'message' => 'Información del producto extraída exitosamente',
                        'data' => [
                            'barcode' => $clean,
                            'name' => trim("{$prodName} {$brand}"),
                            'category' => $cats !== '' ? trim(explode(',', $cats)[0]) : 'Material Químico / Producto',
                            'unit' => 'piezas',
                            'observations' => trim("Producto detectado por EAN-13/UPC ({$clean}). Marca: {$brand}. Contenido: {$qty}"),
                            'image_path' => $imgUrl ?: '',
                        ],
                    ]);
                }
            }
        } catch (\Throwable) {
        }

        return $this->jsonSuccess([
            'source' => 'new',
            'message' => 'Código de barras capturado',
            'data' => [
                'barcode' => $clean,
                'name' => "Material Químico ({$clean})",
                'category' => 'Material Químico',
                'unit' => 'piezas',
            ],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'chemical_materials', 'ELIMINACION', $id)) {
            return $pending;
        }

        $userResponsible = $this->getUserResponsible($request);
        $pdo = DatabaseService::getConnection();

        try {
            if (!InventoryRepository::deleteChemicalMaterial($pdo, $id, $userResponsible)) {
                return $this->jsonError('Material no encontrado', 404);
            }
            return $this->jsonSuccess(['message' => 'Material químico eliminado correctamente']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
