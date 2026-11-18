<?php

namespace App\Services;

use App\Http\Controllers\Api\Operaciones\ConsultaController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class ChangeRequestService
{
    public static function checkAndQueueRequest(Request $request, string $reqType, string $reqAction, mixed $targetId = null, ?string $targetName = null): ?JsonResponse
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            return null;
        }

        $userData = DatabaseService::getUserByUsername((string) $user);
        if (!$userData || ($userData['role'] ?? '') !== 'responsable') {
            return null;
        }

        $dataPayload = $request->json();
        if (!is_array($dataPayload) || empty($dataPayload)) {
            $dataPayload = $request->all();
        }

        $tName = $targetName;
        if (!$tName) {
            if (in_array($reqAction, ['ELIMINACION', 'EDICION'], true) && $targetId !== null) {
                $pdo = DatabaseService::getConnection();
                $dbTable = $reqType;
                if (str_starts_with($reqType, 'consulta_')) {
                    $sec = substr($reqType, strlen('consulta_'));
                    $dbTable = ConsultaController::TABLE_MAPPING[$sec] ?? null;
                }
                if ($dbTable && in_array($dbTable, array_merge(['substances', 'chemical_materials', 'didactic_materials', 'equipos'], array_values(ConsultaController::TABLE_MAPPING)), true)) {
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM {$dbTable} WHERE id = ? LIMIT 1");
                        $stmt->execute([$targetId]);
                        $row = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($row) {
                            $tName = $row['name'] ?? $row['title'] ?? $row['label'] ?? $row['term'] ?? $row['nombre'] ?? null;
                        }
                    } catch (\Throwable) {
                    }
                }
            } else {
                $tName = $dataPayload['name'] ?? $dataPayload['title'] ?? $dataPayload['label'] ?? $dataPayload['term'] ?? $dataPayload['nombre'] ?? null;
            }
        }

        $targetIdStr = $targetId !== null ? (string) $targetId : null;
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO change_requests (requester_username, type, action, target_id, target_name, data, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user,
            $reqType,
            $reqAction,
            $targetIdStr,
            $tName,
            json_encode($dataPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'PENDIENTE',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Solicitud de cambio enviada al administrador para su aprobación.',
            'pending' => true,
        ]);
    }

    public static function applyRequestToDb(PDO $pdo, array $req): mixed
    {
        $reqType = (string) ($req['type'] ?? '');
        $reqAction = (string) ($req['action'] ?? '');
        $targetId = $req['target_id'] ?? null;
        $requester = (string) ($req['requester_username'] ?? 'Sistema Local');
        $data = !empty($req['data']) ? (json_decode((string) $req['data'], true) ?: []) : [];

        if ($reqType === 'substances') {
            if ($reqAction === 'CREACION') {
                $row = InventoryRepository::createSubstance($pdo, $data, $requester);
                return $row['id'] ?? null;
            }
            if ($reqAction === 'EDICION' && $targetId !== null) {
                InventoryRepository::updateSubstance($pdo, (int) $targetId, $data, $requester);
                return $targetId;
            }
            if ($reqAction === 'ELIMINACION' && $targetId !== null) {
                InventoryRepository::deleteSubstance($pdo, (int) $targetId, $requester);
                return $targetId;
            }
        } elseif ($reqType === 'chemical_materials') {
            if ($reqAction === 'CREACION') {
                $row = InventoryRepository::createChemicalMaterial($pdo, $data, $requester);
                return $row['id'] ?? null;
            }
            if ($reqAction === 'EDICION' && $targetId !== null) {
                InventoryRepository::updateChemicalMaterial($pdo, (int) $targetId, $data, $requester);
                return $targetId;
            }
            if ($reqAction === 'ELIMINACION' && $targetId !== null) {
                InventoryRepository::deleteChemicalMaterial($pdo, (int) $targetId, $requester);
                return $targetId;
            }
        } elseif ($reqType === 'didactic_materials') {
            if ($reqAction === 'CREACION') {
                $row = InventoryRepository::createDidacticMaterial($pdo, $data, $requester);
                return $row['id'] ?? null;
            }
            if ($reqAction === 'EDICION' && $targetId !== null) {
                InventoryRepository::updateDidacticMaterial($pdo, (int) $targetId, $data, $requester);
                return $targetId;
            }
            if ($reqAction === 'ELIMINACION' && $targetId !== null) {
                InventoryRepository::deleteDidacticMaterial($pdo, (int) $targetId, $requester);
                return $targetId;
            }
        } elseif (str_starts_with($reqType, 'consulta_')) {
            $section = substr($reqType, strlen('consulta_'));
            $tableName = ConsultaController::TABLE_MAPPING[$section] ?? null;
            if ($tableName) {
                if ($reqAction === 'CREACION') {
                    return ConsultaController::insertIntoSection($pdo, $section, $data);
                }
                if ($reqAction === 'EDICION') {
                    ConsultaController::updateSectionItem($pdo, $section, (string) $targetId, $data);
                    return $targetId;
                }
            }
        }

        return null;
    }
}
