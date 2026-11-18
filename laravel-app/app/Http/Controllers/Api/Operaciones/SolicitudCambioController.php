<?php

namespace App\Http\Controllers\Api\Operaciones;

use App\Http\Controllers\Controller;
use App\Services\ChangeRequestService;
use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class SolicitudCambioController extends Controller
{
    public function index(): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }
        $userData = $this->getCurrentUserData();
        if (!$userData) {
            return $this->jsonError('Usuario no encontrado', 404);
        }

        $pdo = DatabaseService::getConnection();
        if (($userData['role'] ?? '') === 'admin') {
            $rows = $pdo->query('SELECT * FROM change_requests ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM change_requests WHERE requester_username = ? ORDER BY id DESC');
            $stmt->execute([$this->getSessionUser()]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $this->jsonSuccess(['data' => $rows]);
    }

    public function show(int $reqId): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }

        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM change_requests WHERE id = ? LIMIT 1');
        $stmt->execute([$reqId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->jsonError('Solicitud no encontrada', 404);
        }

        $userData = $this->getCurrentUserData();
        if ($userData && ($userData['role'] ?? '') !== 'admin' && $row['requester_username'] !== $this->getSessionUser()) {
            return $this->jsonError('Acceso denegado.', 403);
        }

        return $this->jsonSuccess(['data' => $row]);
    }

    public function approve(int $reqId): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }
        $userData = $this->getCurrentUserData();
        if (!$userData || ($userData['role'] ?? '') !== 'admin' || (int) ($userData['active'] ?? 0) !== 1) {
            return $this->jsonError('Acceso denegado. Permisos de administrador activo requeridos.', 403);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM change_requests WHERE id = ? LIMIT 1');
            $stmt->execute([$reqId]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                $pdo->rollBack();
                return $this->jsonError('Solicitud no encontrada.', 404);
            }
            if ($req['status'] !== 'PENDIENTE') {
                $pdo->rollBack();
                return $this->jsonError('Esta solicitud ya ha sido procesada.', 400);
            }

            $appliedId = ChangeRequestService::applyRequestToDb($pdo, $req);
            $adminUsername = $this->getSessionUser() ?? 'admin';

            $pdo->prepare("UPDATE change_requests SET status = 'APROBADO', approved_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$adminUsername, $reqId]);

            $pdo->commit();
            return $this->jsonSuccess([
                'message' => "Solicitud aprobada por {$adminUsername} y cambios aplicados exitosamente.",
                'target_id' => $appliedId,
            ]);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }

    public function reject(Request $request, int $reqId): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }
        $userData = $this->getCurrentUserData();
        if (!$userData || ($userData['role'] ?? '') !== 'admin' || (int) ($userData['active'] ?? 0) !== 1) {
            return $this->jsonError('Acceso denegado. Permisos de administrador activo requeridos.', 403);
        }

        $data = $this->getPayload($request);
        $feedback = trim((string) ($data['feedback'] ?? ''));
        if ($feedback === '') {
            return $this->jsonError('El mensaje de retroalimentación es requerido para pedir corrección.', 400);
        }

        $pdo = DatabaseService::getConnection();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM change_requests WHERE id = ? LIMIT 1');
            $stmt->execute([$reqId]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                $pdo->rollBack();
                return $this->jsonError('Solicitud no encontrada.', 404);
            }
            if ($req['status'] !== 'PENDIENTE') {
                $pdo->rollBack();
                return $this->jsonError('Esta solicitud ya ha sido procesada.', 400);
            }

            $adminUsername = $this->getSessionUser() ?? 'admin';
            $pdo->prepare("UPDATE change_requests SET status = 'CORRECCION', feedback = ?, approved_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$feedback, $adminUsername, $reqId]);
            $pdo->commit();

            return $this->jsonSuccess(['message' => 'Solicitud devuelta para corrección.']);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }

    public function update(Request $request, int $reqId): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }
        $data = $this->getPayload($request);
        $pdo = DatabaseService::getConnection();

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM change_requests WHERE id = ? LIMIT 1');
            $stmt->execute([$reqId]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                $pdo->rollBack();
                return $this->jsonError('Solicitud no encontrada', 404);
            }
            if ($req['requester_username'] !== $this->getSessionUser()) {
                $pdo->rollBack();
                return $this->jsonError('Acceso denegado. No eres el creador de esta solicitud.', 403);
            }

            $pdo->prepare("UPDATE change_requests SET data = ?, status = 'PENDIENTE', feedback = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $reqId]);
            $pdo->commit();

            return $this->jsonSuccess(['message' => 'Solicitud modificada y re-enviada al administrador.']);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return $this->safeDbError($e);
        }
    }

    public function syncStatus(Request $request): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        try {
            $pendingRow = $pdo->query("SELECT COUNT(*), MAX(id) FROM change_requests WHERE status = 'PENDIENTE'")->fetch(PDO::FETCH_NUM);
            $pendingCount = $pendingRow ? (int) $pendingRow[0] : 0;
            $lastPendingId = ($pendingRow && $pendingRow[1]) ? (int) $pendingRow[1] : 0;

            $totalMaxId = (int) ($pdo->query('SELECT MAX(id) FROM change_requests')->fetchColumn() ?: 0);

            $loanRow = $pdo->query("SELECT COUNT(*), MAX(id) FROM loans WHERE status IN ('Pendiente Aprobación Admin', 'Pendiente Verificación Admin', 'Requiere Atención')")->fetch(PDO::FETCH_NUM);
            $loansPendingCount = $loanRow ? (int) $loanRow[0] : 0;
            $lastLoanId = ($loanRow && $loanRow[1]) ? (int) $loanRow[1] : 0;

            $latestLoanRow = $pdo->query("SELECT id, item_name, borrower_name, status, verification_status,
                COALESCE(return_date, rejection_date, verified_at, loan_date, created_at) as last_activity
                FROM loans ORDER BY COALESCE(return_date, rejection_date, verified_at, loan_date, created_at, id) DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

            $latestLoanInfo = null;
            if ($latestLoanRow) {
                $latestLoanInfo = [
                    'id' => (int) $latestLoanRow['id'],
                    'item_name' => $latestLoanRow['item_name'],
                    'borrower_name' => $latestLoanRow['borrower_name'],
                    'status' => $latestLoanRow['status'],
                    'verification_status' => $latestLoanRow['verification_status'],
                    'last_activity' => (string) ($latestLoanRow['last_activity'] ?? ''),
                ];
            }

            $userRole = strtolower((string) ($_SESSION['user_role'] ?? $_SESSION['role'] ?? $request->header('x-user-role') ?? ''));
            if ($userRole === '' && $this->getSessionUser()) {
                $ud = $this->getCurrentUserData();
                if ($ud && !empty($ud['role'])) {
                    $userRole = strtolower((string) $ud['role']);
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['role'] = $ud['role'];
                        $_SESSION['user_role'] = $ud['role'];
                    }
                }
            }

            $globalLoansPendingCount = $loansPendingCount;
            $globalLatestLoanInfo = $latestLoanInfo;
            $devicesPendingCount = 0;
            $countsByLab = [
                'inventario' => ['pending' => 0, 'name' => 'Química'],
                'sistemas' => ['pending' => 0, 'name' => 'Sistemas'],
                'oficina' => ['pending' => 0, 'name' => 'Oficina'],
            ];

            if ($userRole === 'admin') {
                $labNames = ['inventario' => 'Química', 'sistemas' => 'Sistemas', 'oficina' => 'Oficina'];
                $gPending = 0;
                $gLatestDt = null;
                $baseDir = DatabaseService::getBaseDir();

                foreach (DatabaseService::INVENTORY_DB_MAP as $invId => $dbFile) {
                    $dbPath = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
                    if (!is_file($dbPath)) {
                        continue;
                    }
                    try {
                        $cConn = DatabaseService::openSqlite($dbPath);
                        $labPending = (int) $cConn->query("SELECT COUNT(*) FROM loans WHERE status IN ('Pendiente Aprobación Admin', 'Pendiente Verificación Admin', 'Requiere Atención')")->fetchColumn();
                        $gPending += $labPending;
                        if (isset($countsByLab[$invId])) {
                            $countsByLab[$invId]['pending'] = $labPending;
                        }

                        $topRow = $cConn->query("SELECT id, item_name, borrower_name, status, verification_status,
                            COALESCE(return_date, rejection_date, verified_at, loan_date, created_at) as last_activity
                            FROM loans ORDER BY COALESCE(return_date, rejection_date, verified_at, loan_date, created_at, id) DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

                        if ($topRow) {
                            $actStr = (string) ($topRow['last_activity'] ?? '');
                            if ($gLatestDt === null || strcmp($actStr, $gLatestDt) > 0) {
                                $gLatestDt = $actStr;
                                $globalLatestLoanInfo = [
                                    'id' => (int) $topRow['id'],
                                    'inventory_id' => $invId,
                                    'inventory_name' => $labNames[$invId] ?? ucfirst($invId),
                                    'item_name' => $topRow['item_name'],
                                    'borrower_name' => $topRow['borrower_name'],
                                    'status' => $topRow['status'],
                                    'verification_status' => $topRow['verification_status'],
                                    'last_activity' => $actStr,
                                ];
                            }
                        }
                    } catch (\Throwable) {
                    }
                }

                try {
                    $uConn = DatabaseService::getUsersConnection();
                    $devicesPendingCount = (int) $uConn->query("SELECT COUNT(*) FROM device_approvals WHERE status IN ('PENDING', 'PENDIENTE')")->fetchColumn();
                } catch (\Throwable) {
                }

                $globalLoansPendingCount = $gPending;
                $loansPendingCount = $gPending;
            }

            $totalNotificationsCount = $pendingCount + $globalLoansPendingCount + $devicesPendingCount;

            return $this->jsonSuccess([
                'pending_count' => $pendingCount,
                'last_pending_id' => $lastPendingId,
                'total_max_id' => $totalMaxId,
                'loans_pending_count' => $loansPendingCount,
                'global_loans_pending_count' => $globalLoansPendingCount,
                'devices_pending_count' => $devicesPendingCount,
                'total_notifications_count' => $totalNotificationsCount,
                'counts_by_lab' => $countsByLab,
                'last_loan_id' => $lastLoanId,
                'latest_loan_info' => $latestLoanInfo,
                'global_latest_loan_info' => $globalLatestLoanInfo,
                'timestamp' => time(),
            ]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
