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

class SustanciaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $physicalState = trim((string) $request->query('physical_state', ''));
        $addedRecent = trim((string) $request->query('added_recent', ''));
        $color = trim((string) $request->query('color', ''));
        $location = trim((string) $request->query('location', ''));
        $similarTo = trim((string) $request->query('similar_to', ''));

        $pdo = DatabaseService::getConnection();

        if ($similarTo !== '') {
            $stmt = $pdo->prepare('SELECT * FROM substances WHERE id = ? LIMIT 1');
            $stmt->execute([$similarTo]);
            $baseItem = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$baseItem) {
                return $this->jsonError('Elemento base para búsqueda de similitud no encontrado', 404);
            }

            $simStmt = $pdo->prepare("SELECT * FROM substances WHERE id != ? AND (
                (physical_state IS NOT NULL AND physical_state != '' AND physical_state = ?) OR
                (location IS NOT NULL AND location != '' AND location = ?)
            )");
            $simStmt->execute([$baseItem['id'], $baseItem['physical_state'], $baseItem['location']]);
            return $this->jsonSuccess(['data' => $simStmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        $query = 'SELECT * FROM substances WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $query .= ' AND (name LIKE ? OR chemical_formula LIKE ? OR cas_number LIKE ? OR location LIKE ? OR responsible LIKE ? OR observations LIKE ?)';
            $like = "%{$search}%";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if ($physicalState !== '') {
            $query .= ' AND physical_state LIKE ?';
            $params[] = "%{$physicalState}%";
        }
        if ($color !== '') {
            $query .= ' AND color LIKE ?';
            $params[] = "%{$color}%";
        }
        if ($location !== '') {
            $query .= ' AND location LIKE ?';
            $params[] = "%{$location}%";
        }
        if ($addedRecent !== '') {
            if ($addedRecent === 'today') {
                $query .= " AND (
                    (created_at IS NOT NULL AND created_at != '' AND (date(created_at) = date('now', 'localtime') OR date(created_at) = date('now'))) OR
                    (entry_date IS NOT NULL AND entry_date != '' AND (date(entry_date) = date('now', 'localtime') OR date(entry_date) = date('now') OR entry_date = strftime('%Y-%m-%d', 'now', 'localtime') OR entry_date = strftime('%Y-%m-%d', 'now')))
                )";
            } elseif (in_array($addedRecent, ['7d', '30d', '90d'], true)) {
                $daysMap = ['7d' => '-7 days', '30d' => '-30 days', '90d' => '-90 days'];
                $interval = $daysMap[$addedRecent];
                $query .= " AND (
                    (created_at IS NOT NULL AND created_at != '' AND date(created_at) >= date('now', '{$interval}', 'localtime')) OR
                    (entry_date IS NOT NULL AND entry_date != '' AND date(entry_date) >= date('now', '{$interval}', 'localtime'))
                )";
            }
        }

        $query .= ' ORDER BY id DESC';
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $this->jsonSuccess(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    public function show(int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM substances WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->jsonError('Sustancia no encontrada', 404);
        }

        if (empty($row['qr_path']) || empty($row['qr_content'])) {
            try {
                [$qrPath, $qrContent] = QrService::generateQr('substances', $id, $row['qr_content'] ?? null);
                $pdo->prepare('UPDATE substances SET qr_path = ?, qr_content = ? WHERE id = ?')->execute([$qrPath, $qrContent, $id]);
                $row['qr_path'] = $qrPath;
                $row['qr_content'] = $qrContent;
            } catch (\Throwable) {
            }
        }

        $relatedPresentations = [];
        $cas = trim((string) ($row['cas_number'] ?? ''));
        $name = trim((string) ($row['name'] ?? ''));
        $parts = [];
        $params = [$id];

        if ($cas !== '' && !in_array(strtoupper($cas), ['N/D', 'N/A', '-'], true)) {
            $parts[] = 'cas_number = ?';
            $params[] = $cas;
        }
        if ($name !== '') {
            $parts[] = 'LOWER(name) = LOWER(?)';
            $params[] = $name;
        }

        if (!empty($parts)) {
            $where = implode(' OR ', $parts);
            $relStmt = $pdo->prepare("SELECT * FROM substances WHERE id != ? AND ({$where}) ORDER BY id DESC");
            $relStmt->execute($params);
            $relatedPresentations = $relStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->jsonSuccess([
            'data' => $row,
            'related_presentations' => $relatedPresentations,
        ]);
    }

    public function siblings(int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id, name, cas_number FROM substances WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $base = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$base) {
            return $this->jsonError('Sustancia no encontrada', 404);
        }

        $baseName = (string) $base['name'];
        $baseCas = trim((string) ($base['cas_number'] ?? ''));

        if ($baseCas !== '') {
            $sStmt = $pdo->prepare('SELECT id, name, cas_number, chemical_formula, location, quantity, unit, observations, qr_content, qr_path, updated_at FROM substances WHERE TRIM(LOWER(name)) = TRIM(LOWER(?)) OR (cas_number IS NOT NULL AND cas_number = ?) ORDER BY id ASC');
            $sStmt->execute([$baseName, $baseCas]);
        } else {
            $sStmt = $pdo->prepare('SELECT id, name, cas_number, chemical_formula, location, quantity, unit, observations, qr_content, qr_path, updated_at FROM substances WHERE TRIM(LOWER(name)) = TRIM(LOWER(?)) ORDER BY id ASC');
            $sStmt->execute([$baseName]);
        }

        $siblings = $sStmt->fetchAll(PDO::FETCH_ASSOC);
        $total = count($siblings);

        return $this->jsonSuccess([
            'current_id' => $id,
            'total' => $total,
            'siblings' => $siblings,
            'status_summary' => ['Registrado' => $total],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'substances', 'CREACION')) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return $this->jsonError('El nombre de la sustancia es obligatorio', 400);
        }

        $quantityRaw = $data['quantity'] ?? ($data['amount'] ?? '0');
        if (!is_numeric($quantityRaw)) {
            return $this->jsonError('La cantidad debe ser un número válido', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::createSubstance($pdo, $data, $userResponsible);
            return $this->jsonSuccess(['data' => $row], 201);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'substances', 'EDICION', $id)) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        if (isset($data['quantity']) && trim((string) $data['quantity']) !== '' && !is_numeric($data['quantity'])) {
            return $this->jsonError('La cantidad debe ser un número válido', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::updateSubstance($pdo, $id, $data, $userResponsible);
            if ($row === null) {
                return $this->jsonError('Sustancia no encontrada', 404);
            }
            return $this->jsonSuccess(['data' => $row]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'substances', 'ELIMINACION', $id)) {
            return $pending;
        }

        $userResponsible = $this->getUserResponsible($request);
        $pdo = DatabaseService::getConnection();

        try {
            $deleted = InventoryRepository::deleteSubstance($pdo, $id, $userResponsible);
            if (!$deleted) {
                return $this->jsonError('Sustancia no encontrada', 404);
            }
            return $this->jsonSuccess(['message' => 'Sustancia eliminada correctamente']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function addPresentationImage(Request $request, int $id): JsonResponse
    {
        $data = $this->getPayload($request);
        $imagePath = trim((string) ($data['image_path'] ?? ''));
        $label = trim((string) ($data['label'] ?? '')) ?: 'Nueva Presentación';

        if ($imagePath === '') {
            return $this->jsonError('Ruta de imagen requerida', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $stmt = $pdo->prepare('SELECT presentation_images, image_path FROM substances WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $this->jsonError('Sustancia no encontrada', 404);
            }

            $currentImgs = json_decode((string) ($row['presentation_images'] ?? '[]'), true);
            if (!is_array($currentImgs)) {
                $currentImgs = [];
            }

            $currentImgs[] = [
                'id' => (int) round(microtime(true) * 1000),
                'image_path' => $imagePath,
                'label' => $label,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            if (empty(trim((string) ($row['image_path'] ?? '')))) {
                $pdo->prepare('UPDATE substances SET image_path = ? WHERE id = ?')->execute([$imagePath, $id]);
            }

            $pdo->prepare('UPDATE substances SET presentation_images = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
                ->execute([json_encode($currentImgs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);

            $updated = $pdo->prepare('SELECT * FROM substances WHERE id = ?');
            $updated->execute([$id]);
            return $this->jsonSuccess([
                'data' => $updated->fetch(PDO::FETCH_ASSOC),
                'message' => 'Imagen de presentación agregada correctamente',
            ]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function deletePresentationImage(int $id, int $imgIdx): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT presentation_images FROM substances WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return $this->jsonError('Sustancia no encontrada', 404);
        }

        $currentImgs = json_decode((string) ($row['presentation_images'] ?? '[]'), true);
        if (!is_array($currentImgs)) {
            $currentImgs = [];
        }

        if ($imgIdx >= 0 && $imgIdx < count($currentImgs)) {
            array_splice($currentImgs, $imgIdx, 1);
        }

        $pdo->prepare('UPDATE substances SET presentation_images = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([json_encode($currentImgs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);

        $updated = $pdo->prepare('SELECT * FROM substances WHERE id = ?');
        $updated->execute([$id]);
        return $this->jsonSuccess([
            'data' => $updated->fetch(PDO::FETCH_ASSOC),
            'message' => 'Imagen de presentación eliminada correctamente',
        ]);
    }
}
