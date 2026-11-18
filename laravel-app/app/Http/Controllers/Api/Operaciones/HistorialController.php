<?php

namespace App\Http\Controllers\Api\Operaciones;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class HistorialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tableName = trim((string) $request->query('table_name', ''));
        $recordId = trim((string) $request->query('record_id', ''));
        $action = trim((string) $request->query('action', ''));
        $userResponsible = trim((string) $request->query('user_responsible', ''));
        $limit = (int) $request->query('limit', '0');

        $pdo = DatabaseService::getConnection();
        $query = 'SELECT * FROM change_history WHERE 1=1';
        $params = [];

        if ($tableName !== '') {
            $query .= ' AND table_name = ?';
            $params[] = $tableName;
        }
        if ($recordId !== '' && ctype_digit($recordId)) {
            $query .= ' AND record_id = ?';
            $params[] = (int) $recordId;
        }
        if ($action !== '') {
            $query .= ' AND action = ?';
            $params[] = $action;
        }
        if ($userResponsible !== '') {
            $query .= ' AND user_responsible LIKE ?';
            $params[] = "%{$userResponsible}%";
        }

        $query .= ' ORDER BY timestamp DESC, id DESC';
        if ($limit > 0) {
            $query .= ' LIMIT ' . min($limit, 5000);
        }
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        return $this->jsonSuccess(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
}
