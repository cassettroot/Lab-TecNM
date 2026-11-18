<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class EquipoController extends Controller
{
    public function index(): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $rows = $pdo->query('SELECT * FROM equipos ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        return $this->jsonSuccess(['data' => $rows]);
    }

    public function show(int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM equipos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return $this->jsonError('Bien o equipo no encontrado', 404);
        }

        if (isset($item['nombre']) && !isset($item['name'])) {
            $item['name'] = $item['nombre'];
        }
        if (isset($item['no_inventario']) && !isset($item['inventory_number'])) {
            $item['inventory_number'] = $item['no_inventario'];
        }
        if (isset($item['serie']) && !isset($item['serial_number'])) {
            $item['serial_number'] = $item['serie'];
        }
        if (isset($item['caracteristicas_bien']) && !isset($item['observations'])) {
            $item['observations'] = $item['caracteristicas_bien'];
        }

        return $this->jsonSuccess(['data' => $item]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $pdo = DatabaseService::getConnection();

        try {
            $pdo->beginTransaction();
            $nombre = $data['nombre'] ?? ($data['name'] ?? '');
            $pdo->prepare('INSERT INTO equipos (nombre, caracteristicas_bien, no_inventario, marca, modelo, serie, valor)
                VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([
                $nombre,
                $data['caracteristicas_bien'] ?? ($data['observations'] ?? null),
                $data['no_inventario'] ?? ($data['inventory_number'] ?? null),
                $data['marca'] ?? null,
                $data['modelo'] ?? null,
                $data['serie'] ?? ($data['serial_number'] ?? null),
                $data['valor'] ?? null,
            ]);

            $itemId = (int) $pdo->lastInsertId();
            $username = $this->getUserResponsible($request, 'x-user-name');
            $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, new_value) VALUES (?, ?, ?, ?, ?)')
                ->execute([$username, 'CREAR', 'equipos', $itemId, "Registró bien/equipo: {$nombre}"]);

            $pdo->commit();
            return $this->jsonSuccess(['message' => 'Elemento registrado exitosamente.']);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $this->getPayload($request);
        $pdo = DatabaseService::getConnection();

        try {
            $pdo->beginTransaction();
            $cols = DatabaseService::tableColumns($pdo, 'equipos');
            $hasOrig = in_array('original_id', $cols, true);
            $hasImg = in_array('image_path', $cols, true);

            $nombre = $data['nombre'] ?? ($data['name'] ?? null);
            $caract = $data['caracteristicas_bien'] ?? ($data['observations'] ?? null);
            $noInv = $data['no_inventario'] ?? ($data['inventory_number'] ?? null);
            $marca = $data['marca'] ?? null;
            $modelo = $data['modelo'] ?? null;
            $serie = $data['serie'] ?? ($data['serial_number'] ?? null);
            $valor = $data['valor'] ?? null;

            if ($hasOrig && $hasImg) {
                $pdo->prepare('UPDATE equipos SET
                    nombre = COALESCE(?, nombre),
                    caracteristicas_bien = COALESCE(?, caracteristicas_bien),
                    no_inventario = COALESCE(?, no_inventario),
                    marca = COALESCE(?, marca),
                    modelo = COALESCE(?, modelo),
                    serie = COALESCE(?, serie),
                    valor = COALESCE(?, valor),
                    original_id = COALESCE(?, original_id),
                    image_path = COALESCE(?, image_path),
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?')->execute([
                    $nombre, $caract, $noInv, $marca, $modelo, $serie, $valor,
                    $data['original_id'] ?? null, $data['image_path'] ?? null, $id,
                ]);
            } else {
                $pdo->prepare('UPDATE equipos SET
                    nombre = COALESCE(?, nombre),
                    caracteristicas_bien = COALESCE(?, caracteristicas_bien),
                    no_inventario = COALESCE(?, no_inventario),
                    marca = COALESCE(?, marca),
                    modelo = COALESCE(?, modelo),
                    serie = COALESCE(?, serie),
                    valor = COALESCE(?, valor),
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?')->execute([
                    $nombre, $caract, $noInv, $marca, $modelo, $serie, $valor, $id,
                ]);
            }

            $username = $this->getUserResponsible($request, 'x-user-name');
            $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, new_value) VALUES (?, ?, ?, ?, ?)')
                ->execute([$username, 'EDITAR', 'equipos', $id, 'Actualizó bien/equipo: ' . ($nombre ?? '')]);

            $pdo->commit();
            return $this->jsonSuccess(['message' => 'Elemento actualizado exitosamente.']);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM equipos WHERE id = ?')->execute([$id]);
            $username = $this->getUserResponsible($request, 'x-user-name');
            $pdo->prepare('INSERT INTO change_history (user_responsible, action, table_name, record_id, new_value) VALUES (?, ?, ?, ?, ?)')
                ->execute([$username, 'ELIMINAR', 'equipos', $id, 'Eliminó un bien/equipo']);
            $pdo->commit();
            return $this->jsonSuccess(['message' => 'Elemento eliminado exitosamente.']);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }
}
