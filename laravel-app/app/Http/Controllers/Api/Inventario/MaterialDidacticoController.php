<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Services\ChangeRequestService;
use App\Services\DatabaseService;
use App\Services\InventoryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class MaterialDidacticoController extends Controller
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
            $stmt = $pdo->prepare('SELECT * FROM didactic_materials WHERE id = ? LIMIT 1');
            $stmt->execute([$similarTo]);
            $baseItem = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$baseItem) {
                return $this->jsonError('Material didáctico base no encontrado', 404);
            }

            $simStmt = $pdo->prepare("SELECT * FROM didactic_materials WHERE id != ? AND (
                (category IS NOT NULL AND category != '' AND category = ?) OR
                (status IS NOT NULL AND status != '' AND status = ?) OR
                (location IS NOT NULL AND location != '' AND location = ?)
            )");
            $simStmt->execute([$baseItem['id'], $baseItem['category'], $baseItem['status'], $baseItem['location']]);
            return $this->jsonSuccess(['data' => $simStmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        $query = 'SELECT * FROM didactic_materials WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $query .= ' AND (name LIKE ? OR category LIKE ? OR location LIKE ? OR status LIKE ? OR responsible LIKE ? OR observations LIKE ?)';
            $like = "%{$search}%";
            array_push($params, $like, $like, $like, $like, $like, $like);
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
        $stmt = $pdo->prepare('SELECT * FROM didactic_materials WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->jsonError('Material didáctico no encontrado', 404);
        }

        return $this->jsonSuccess(['data' => $row]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'didactic_materials', 'CREACION')) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return $this->jsonError('El nombre del material didáctico es obligatorio', 400);
        }

        $qtyRaw = $data['quantity'] ?? '0';
        if (!is_numeric($qtyRaw)) {
            return $this->jsonError('La cantidad debe ser un número entero válido', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::createDidacticMaterial($pdo, $data, $userResponsible);
            return $this->jsonSuccess(['data' => $row], 201);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'didactic_materials', 'EDICION', $id)) {
            return $pending;
        }

        $data = $this->getPayload($request);
        $userResponsible = $this->getUserResponsible($request);

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return $this->jsonError('El nombre del material didáctico es obligatorio', 400);
        }

        $qtyRaw = $data['quantity'] ?? '0';
        if (!is_numeric($qtyRaw)) {
            return $this->jsonError('La cantidad debe ser un número entero', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $row = InventoryRepository::updateDidacticMaterial($pdo, $id, $data, $userResponsible);
            if ($row === null) {
                return $this->jsonError('Material didáctico no encontrado', 404);
            }
            return $this->jsonSuccess(['data' => $row]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, 'didactic_materials', 'ELIMINACION', $id)) {
            return $pending;
        }

        $userResponsible = $this->getUserResponsible($request);
        $pdo = DatabaseService::getConnection();

        try {
            if (!InventoryRepository::deleteDidacticMaterial($pdo, $id, $userResponsible)) {
                return $this->jsonError('Material didáctico no encontrado', 404);
            }
            return $this->jsonSuccess(['message' => 'Material didáctico eliminado correctamente']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
