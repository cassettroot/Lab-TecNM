<?php

namespace App\Http\Controllers\Api\Operaciones;

use App\Http\Controllers\Controller;
use App\Services\ChangeRequestService;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class ConsultaController extends Controller
{
    public const TABLE_MAPPING = [
        'ghs' => 'consulta_ghs',
        'materiales' => 'consulta_lab_materials',
        'ppe' => 'consulta_ppe',
        'senales' => 'consulta_safety_signs',
        'primeros' => 'consulta_first_aid',
        'glosario' => 'consulta_glossary',
        'compatibilidad' => 'consulta_compatibility',
        'nfpa' => 'consulta_nfpa',
    ];

    public function index(string $section): JsonResponse
    {
        $tableName = self::TABLE_MAPPING[$section] ?? null;
        if (!$tableName) {
            return $this->jsonError('Sección no encontrada', 404);
        }

        try {
            $pdo = DatabaseService::getConnection();
            if ($section === 'nfpa') {
                $rows = $pdo->query("SELECT * FROM {$tableName} ORDER BY quad, level")->fetchAll(PDO::FETCH_ASSOC);
            } elseif ($section === 'glosario') {
                $rows = $pdo->query("SELECT * FROM {$tableName} ORDER BY term COLLATE NOCASE")->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $rows = $pdo->query("SELECT * FROM {$tableName} ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            }

            foreach ($rows as &$item) {
                if ($section === 'ghs') {
                    $ex = json_decode((string) ($item['examples'] ?? '[]'), true);
                    $rec = json_decode((string) ($item['recommendations'] ?? '[]'), true);
                    $item['examples'] = is_array($ex) ? $ex : [];
                    $item['recommendations'] = is_array($rec) ? $rec : [];
                } elseif ($section === 'primeros') {
                    $steps = json_decode((string) ($item['steps'] ?? '[]'), true);
                    $item['steps'] = is_array($steps) ? $steps : [];
                }
            }

            return $this->jsonSuccess(['data' => $rows]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function store(Request $request, string $section): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, "consulta_{$section}", 'CREACION')) {
            return $pending;
        }

        $tableName = self::TABLE_MAPPING[$section] ?? null;
        if (!$tableName) {
            return $this->jsonError('Sección no encontrada', 404);
        }

        try {
            $data = $this->getPayload($request);
            if ($section === 'ghs' && empty($data['id'])) {
                return $this->jsonError('ID requerido para pictograma GHS', 400);
            }
            if ($section === 'nfpa' && (empty($data['quad']) || !isset($data['level']))) {
                return $this->jsonError('Cuadrante y nivel requeridos', 400);
            }

            $pdo = DatabaseService::getConnection();
            $newId = self::insertIntoSection($pdo, $section, $data);

            return $this->jsonSuccess(['id' => $newId]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, string $section, string $itemId): JsonResponse
    {
        if ($pending = ChangeRequestService::checkAndQueueRequest($request, "consulta_{$section}", 'EDICION', $itemId)) {
            return $pending;
        }

        $tableName = self::TABLE_MAPPING[$section] ?? null;
        if (!$tableName) {
            return $this->jsonError('Sección no encontrada', 404);
        }

        try {
            $data = $this->getPayload($request);
            if ($section === 'nfpa' && count(explode(':', $itemId)) !== 2) {
                return $this->jsonError('ID compuesto quad:level requerido para NFPA', 400);
            }

            $pdo = DatabaseService::getConnection();
            self::updateSectionItem($pdo, $section, $itemId, $data);

            return $this->jsonSuccess();
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function destroy(string $section, string $itemId): JsonResponse
    {
        $user = $this->getSessionUser();
        $userData = $user ? DatabaseService::getUserByUsername($user) : null;
        if (!$userData || ($userData['role'] ?? '') !== 'admin') {
            return $this->jsonError('Acceso denegado. Solo el administrador puede eliminar elementos de consulta.', 403);
        }

        $tableName = self::TABLE_MAPPING[$section] ?? null;
        if (!$tableName) {
            return $this->jsonError('Sección no encontrada', 404);
        }

        try {
            $pdo = DatabaseService::getConnection();
            if ($section === 'nfpa') {
                $parts = explode(':', $itemId);
                if (count($parts) !== 2) {
                    return $this->jsonError('ID compuesto quad:level requerido para NFPA', 400);
                }
                $pdo->prepare("DELETE FROM {$tableName} WHERE quad = ? AND level = ?")->execute([$parts[0], $parts[1]]);
            } else {
                $pdo->prepare("DELETE FROM {$tableName} WHERE id = ?")->execute([$itemId]);
            }
            return $this->jsonSuccess();
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public static function insertIntoSection(PDO $pdo, string $section, array $data): mixed
    {
        switch ($section) {
            case 'ghs':
                $pdo->prepare('INSERT INTO consulta_ghs (id, title, meaning, examples, recommendations, image_path) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([
                        $data['id'],
                        $data['title'] ?? '',
                        $data['meaning'] ?? '',
                        json_encode($data['examples'] ?? [], JSON_UNESCAPED_UNICODE),
                        json_encode($data['recommendations'] ?? [], JSON_UNESCAPED_UNICODE),
                        $data['image_path'] ?? '',
                    ]);
                return $data['id'];
            case 'materiales':
                $pdo->prepare('INSERT INTO consulta_lab_materials (name, desc, image_path) VALUES (?, ?, ?)')
                    ->execute([$data['name'] ?? '', $data['desc'] ?? '', $data['image_path'] ?? '']);
                return (int) $pdo->lastInsertId();
            case 'ppe':
                $pdo->prepare('INSERT INTO consulta_ppe (title, purpose, when_use, limits, image_path) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$data['title'] ?? '', $data['purpose'] ?? '', $data['when_use'] ?? '', $data['limits'] ?? '', $data['image_path'] ?? '']);
                return (int) $pdo->lastInsertId();
            case 'senales':
                $pdo->prepare('INSERT INTO consulta_safety_signs (label, desc, image_path) VALUES (?, ?, ?)')
                    ->execute([$data['label'] ?? '', $data['desc'] ?? '', $data['image_path'] ?? '']);
                return (int) $pdo->lastInsertId();
            case 'primeros':
                $pdo->prepare('INSERT INTO consulta_first_aid (title, steps, image_path) VALUES (?, ?, ?)')
                    ->execute([$data['title'] ?? '', json_encode($data['steps'] ?? [], JSON_UNESCAPED_UNICODE), $data['image_path'] ?? '']);
                return (int) $pdo->lastInsertId();
            case 'glosario':
                $pdo->prepare('INSERT INTO consulta_glossary (term, def, image_path) VALUES (?, ?, ?)')
                    ->execute([$data['term'] ?? '', $data['def'] ?? '', $data['image_path'] ?? '']);
                return (int) $pdo->lastInsertId();
            case 'compatibilidad':
                $pdo->prepare('INSERT INTO consulta_compatibility (group1, group2, risk, severity) VALUES (?, ?, ?, ?)')
                    ->execute([$data['group1'] ?? '', $data['group2'] ?? '', $data['risk'] ?? '', $data['severity'] ?? 'media']);
                return (int) $pdo->lastInsertId();
            case 'nfpa':
                $pdo->prepare('INSERT INTO consulta_nfpa (quad, level, label, desc) VALUES (?, ?, ?, ?)')
                    ->execute([$data['quad'], (string) $data['level'], $data['label'] ?? '', $data['desc'] ?? '']);
                return $data['quad'] . ':' . $data['level'];
        }
        return null;
    }

    public static function updateSectionItem(PDO $pdo, string $section, string $itemId, array $data): void
    {
        switch ($section) {
            case 'ghs':
                $pdo->prepare('UPDATE consulta_ghs SET title = ?, meaning = ?, examples = ?, recommendations = ?, image_path = ? WHERE id = ?')
                    ->execute([
                        $data['title'] ?? '',
                        $data['meaning'] ?? '',
                        json_encode($data['examples'] ?? [], JSON_UNESCAPED_UNICODE),
                        json_encode($data['recommendations'] ?? [], JSON_UNESCAPED_UNICODE),
                        $data['image_path'] ?? '',
                        $itemId,
                    ]);
                break;
            case 'materiales':
                $pdo->prepare('UPDATE consulta_lab_materials SET name = ?, desc = ?, image_path = ? WHERE id = ?')
                    ->execute([$data['name'] ?? '', $data['desc'] ?? '', $data['image_path'] ?? '', $itemId]);
                break;
            case 'ppe':
                $pdo->prepare('UPDATE consulta_ppe SET title = ?, purpose = ?, when_use = ?, limits = ?, image_path = ? WHERE id = ?')
                    ->execute([$data['title'] ?? '', $data['purpose'] ?? '', $data['when_use'] ?? '', $data['limits'] ?? '', $data['image_path'] ?? '', $itemId]);
                break;
            case 'senales':
                $pdo->prepare('UPDATE consulta_safety_signs SET label = ?, desc = ?, image_path = ? WHERE id = ?')
                    ->execute([$data['label'] ?? '', $data['desc'] ?? '', $data['image_path'] ?? '', $itemId]);
                break;
            case 'primeros':
                $pdo->prepare('UPDATE consulta_first_aid SET title = ?, steps = ?, image_path = ? WHERE id = ?')
                    ->execute([$data['title'] ?? '', json_encode($data['steps'] ?? [], JSON_UNESCAPED_UNICODE), $data['image_path'] ?? '', $itemId]);
                break;
            case 'glosario':
                $pdo->prepare('UPDATE consulta_glossary SET term = ?, def = ?, image_path = ? WHERE id = ?')
                    ->execute([$data['term'] ?? '', $data['def'] ?? '', $data['image_path'] ?? '', $itemId]);
                break;
            case 'compatibilidad':
                $pdo->prepare('UPDATE consulta_compatibility SET group1 = ?, group2 = ?, risk = ?, severity = ? WHERE id = ?')
                    ->execute([$data['group1'] ?? '', $data['group2'] ?? '', $data['risk'] ?? '', $data['severity'] ?? 'media', $itemId]);
                break;
            case 'nfpa':
                $parts = explode(':', $itemId);
                $quad = $parts[0] ?? ($data['quad'] ?? '');
                $level = $parts[1] ?? (string) ($data['level'] ?? '');
                $pdo->prepare('UPDATE consulta_nfpa SET label = ?, desc = ? WHERE quad = ? AND level = ?')
                    ->execute([$data['label'] ?? '', $data['desc'] ?? '', $quad, $level]);
                break;
        }
    }
}
