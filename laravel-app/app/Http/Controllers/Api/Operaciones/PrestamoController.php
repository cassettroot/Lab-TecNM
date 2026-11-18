<?php

namespace App\Http\Controllers\Api\Operaciones;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PDO;

class PrestamoController extends Controller
{
    private function calculateTimeElapsed(?string $dateStr, string $status = 'Prestado'): string
    {
        if ($status === 'Pendiente Aprobación Admin') {
            return '⏳ Esperando aprobación del Administrador';
        }
        if ($status === 'Pendiente Verificación Admin') {
            return '📷 Devolución en revisión por el Administrador';
        }
        if ($status === 'Requiere Atención') {
            return '⚠️ Requiere atención por observación';
        }
        if ($status === 'Rechazado') {
            return '✕ Rechazado por Administrador';
        }
        if ($status === 'Devuelto') {
            return 'Concluido el ' . ($dateStr ?? '');
        }
        if (!$dateStr) {
            return 'Fecha de inicio no registrada';
        }

        try {
            $clean = str_replace('T', ' ', $dateStr);
            $loanDt = new \DateTime($clean);
            $now = new \DateTime();
            $diff = $now->diff($loanDt);
            $days = (int) $diff->days;
            $hours = (int) $diff->h;
            $minutes = (int) $diff->i;

            if ($days > 0) {
                return "hace {$days} d {$hours} h {$minutes} m";
            }
            if ($hours > 0) {
                return "hace {$hours} h {$minutes} m";
            }
            if ($minutes > 0) {
                return "hace {$minutes} m";
            }
            return 'hace unos segundos';
        } catch (\Throwable) {
            return (string) $dateStr;
        }
    }

    public function registeredUsers(): JsonResponse
    {
        $pdo = DatabaseService::getUsersConnection();
        $rows = $pdo->query("SELECT id, username, role FROM users WHERE active = 1 AND role IN ('responsable', 'admin') ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        $users = [];
        foreach ($rows as $r) {
            $users[] = [
                'id' => (int) $r['id'],
                'username' => DatabaseService::decryptUsername((string) $r['username']),
                'role' => $r['role'],
            ];
        }

        return $this->jsonSuccess(['data' => $users]);
    }

    public function index(Request $request): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $rows = $pdo->query('SELECT * FROM loans ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

        $userRole = $this->getCurrentUserRole($request);
        $result = [];
        $pendingCount = 0;
        $attentionCount = 0;

        foreach ($rows as $item) {
            if (!empty($item['items_json'])) {
                $decoded = json_decode((string) $item['items_json'], true);
                $item['items_list'] = is_array($decoded) ? $decoded : [];
            }
            $st = (string) ($item['status'] ?? 'Prestado');
            $item['elapsed_time'] = $this->calculateTimeElapsed($item['loan_date'] ?? null, $st);

            if (in_array($st, ['Pendiente Aprobación Admin', 'Pendiente Verificación Admin'], true)) {
                $pendingCount++;
            }
            if ($st === 'Requiere Atención') {
                $attentionCount++;
            }
            $result[] = $item;
        }

        return $this->jsonSuccess([
            'data' => $result,
            'user_role' => $userRole,
            'pending_count' => $pendingCount,
            'attention_count' => $attentionCount,
            'total_badges' => $pendingCount + $attentionCount,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $itemsList = $data['items_list'] ?? [];
        $borrowerName = trim((string) ($data['borrower_name'] ?? ''));
        $borrowerUserId = $data['borrower_user_id'] ?? null;
        $borrowerType = 'Responsable';
        $notes = trim((string) ($data['notes'] ?? ''));

        if (!is_array($itemsList) || count($itemsList) === 0) {
            return $this->jsonError('Debe incluir al menos un elemento para el préstamo.', 400);
        }
        if ($borrowerName === '') {
            return $this->jsonError('Debe seleccionar un responsable registrado en el sistema.', 400);
        }

        $pdo = DatabaseService::getConnection();

        foreach ($itemsList as $item) {
            $itemId = $item['id'] ?? null;
            $reqQty = (float) ($item['quantity'] ?? 1.0);
            $itemType = (string) ($item['type'] ?? 'substance');
            if ($itemType === 'substance' && $itemId) {
                $stmt = $pdo->prepare('SELECT name, stock_units, quantity FROM substances WHERE id = ? LIMIT 1');
                $stmt->execute([$itemId]);
                $sub = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($sub) {
                    $available = ($sub['stock_units'] !== null && (float) $sub['stock_units'] > 0)
                        ? (float) $sub['stock_units']
                        : (float) $sub['quantity'];
                    if ($reqQty > $available) {
                        return $this->jsonError("La cantidad solicitada ({$reqQty} unidades) de '{$sub['name']}' excede el stock disponible ({$available} unidades).", 400);
                    }
                }
            }
        }

        $names = [];
        foreach ($itemsList as $i) {
            $names[] = ($i['name'] ?? 'Elemento') . ' (' . ($i['quantity'] ?? 1) . ' unidades)';
        }
        $itemNamesSummary = implode(', ', $names);
        $itemsJson = json_encode($itemsList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $nowStr = date('Y-m-d H:i:s');
        $requestedBy = $this->getSessionUser() ?? $borrowerName;

        $stmt = $pdo->prepare("INSERT INTO loans (
            item_type, item_id, item_name, items_json, borrower_name,
            borrower_user_id, borrower_type, quantity_borrowed, loan_date,
            status, verification_status, approved_by, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente Aprobación Admin', 'Pendiente Aprobación Admin', ?, ?)");
        $stmt->execute([
            $itemsList[0]['type'] ?? 'substance',
            $itemsList[0]['id'] ?? 0,
            $itemNamesSummary,
            $itemsJson,
            $borrowerName,
            $borrowerUserId ?: 0,
            $borrowerType,
            count($itemsList),
            $nowStr,
            $requestedBy,
            $notes,
        ]);

        $loanId = (int) $pdo->lastInsertId();

        return $this->jsonSuccess([
            'message' => 'Solicitud de préstamo enviada exitosamente. El tiempo iniciará en cuanto el Administrador la apruebe.',
            'loan_id' => $loanId,
        ], 201);
    }

    public function approveLoan(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede aprobar solicitudes de préstamo.', 403);
        }

        $nowStr = date('Y-m-d H:i:s');
        $adminUser = $this->getSessionUser() ?? 'Admin';
        $pdo = DatabaseService::getConnection();

        $stmt = $pdo->prepare('SELECT id FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        if (!$stmt->fetch()) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $pdo->prepare("UPDATE loans SET status = 'Prestado', verification_status = 'En Préstamo Activo', loan_date = ?, approved_by = ? WHERE id = ?")
            ->execute([$nowStr, $adminUser, $loanId]);

        return $this->jsonSuccess([
            'message' => "Préstamo #PR-{$loanId} aprobado por {$adminUser}. El tiempo transcurrido ha comenzado.",
        ]);
    }

    public function rejectLoan(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede rechazar solicitudes de préstamo.', 403);
        }

        $data = $this->getPayload($request);
        $reason = trim((string) ($data['reason'] ?? ($data['justification'] ?? '')));
        if ($reason === '') {
            return $this->jsonError('Debe especificar la razón o justificación del rechazo.', 400);
        }

        $nowStr = date('Y-m-d H:i:s');
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        if (!$stmt->fetch()) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $pdo->prepare("UPDATE loans SET status = 'Rechazado', verification_status = 'Rechazado por Admin', rejection_reason = ?, rejection_date = ? WHERE id = ?")
            ->execute([$reason, $nowStr, $loanId]);

        return $this->jsonSuccess([
            'message' => "Solicitud #PR-{$loanId} rechazada. Se registró la justificación.",
        ]);
    }

    public function requestReturn(Request $request, int $loanId): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id, borrower_name, approved_by FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $currentUser = $this->getSessionUser();
        $userRole = $this->getCurrentUserRole($request);
        if ($currentUser && $userRole !== 'admin') {
            $borrower = strtolower(trim((string) ($loan['borrower_name'] ?? '')));
            $approvedBy = strtolower(trim((string) ($loan['approved_by'] ?? '')));
            $currLower = strtolower(trim($currentUser));
            if ($currLower !== $borrower && $currLower !== $approvedBy) {
                return $this->jsonError("Solo la persona que solicitó este material ({$loan['borrower_name']}) puede realizar la entrega.", 403);
            }
        }

        $returnNotes = trim((string) ($request->post('notes') ?? $request->post('return_notes') ?? $request->input('notes', '') ?? ''));
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if ($file !== null && $file->getClientOriginalName() !== '') {
                try {
                    $photoPath = FileUploadService::storePhotoFromUploadedFile($file, 'return_proof_' . $loanId);
                } catch (\InvalidArgumentException $e) {
                    return $this->jsonError($e->getMessage(), 400);
                }
            }
        }

        $pdo->prepare("UPDATE loans SET status = 'Pendiente Verificación Admin', verification_status = 'Pendiente de Verificación Admin', return_notes = ?, return_photo_path = COALESCE(?, return_photo_path) WHERE id = ?")
            ->execute([$returnNotes, $photoPath, $loanId]);

        return $this->jsonSuccess([
            'message' => 'Evidencia de entrega y descripción enviadas. Pendiente de verificación por el Administrador.',
        ]);
    }

    public function rejectReturn(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede objetar devoluciones.', 403);
        }

        $data = $this->getPayload($request);
        $reason = trim((string) ($data['reason'] ?? ($data['justification'] ?? '')));
        if ($reason === '') {
            return $this->jsonError('Debe especificar la razón u observación para marcar el requerimiento de atención.', 400);
        }

        $nowStr = date('Y-m-d H:i:s');
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        if (!$stmt->fetch()) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $pdo->prepare("UPDATE loans SET status = 'Requiere Atención', verification_status = 'Devolución Con Observaciones', rejection_reason = ?, rejection_date = ? WHERE id = ?")
            ->execute([$reason, $nowStr, $loanId]);

        return $this->jsonSuccess([
            'message' => "Devolución del préstamo #PR-{$loanId} marcada como 'Requiere Atención' con la justificación ingresada.",
        ]);
    }

    public function approveReturn(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede aprobar la devolución final.', 403);
        }

        $nowStr = date('Y-m-d H:i:s');
        $adminUser = $this->getSessionUser() ?? 'Admin';
        $pdo = DatabaseService::getConnection();

        $stmt = $pdo->prepare('SELECT id, item_name, borrower_name, return_photo_path, return_notes FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$loan) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $pdo->prepare("UPDATE loans SET status = 'Devuelto', verification_status = 'Aprobado y Concluido', return_date = ?, verified_by_admin = ?, verified_at = ? WHERE id = ?")
            ->execute([$nowStr, $adminUser, $nowStr, $loanId]);

        try {
            $notesDesc = $loan['return_notes'] ?: 'Devolución de material verificado en estante';
            $photoInfo = $loan['return_photo_path'] ?: '';
            $pdo->prepare("INSERT INTO change_history (user_responsible, action, table_name, record_id, field_name, old_value, new_value) VALUES (?, 'DEVOLUCION_PRESTAMO', 'loans', ?, 'return_photo_path', ?, ?)")
                ->execute([$adminUser, $loanId, $notesDesc, $photoInfo]);
        } catch (\Throwable) {
        }

        return $this->jsonSuccess([
            'message' => 'Devolución verificada y aprobada. Tiempo de préstamo concluido y guardado en historial.',
        ]);
    }

    public function destroy(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo los administradores pueden eliminar registros de préstamos.', 403);
        }

        $pdo = DatabaseService::getConnection();
        $pdo->prepare('DELETE FROM loans WHERE id = ?')->execute([$loanId]);
        return $this->jsonSuccess(['message' => 'Registro de préstamo eliminado.']);
    }

    public function controlMayor(Request $request, int $loanId): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede registrar cierres por Control Mayor.', 403);
        }

        $adminUser = $this->getSessionUser() ?? 'Admin';
        $data = $this->getPayload($request);
        $notes = trim((string) ($data['notes'] ?? ($data['control_mayor_notes'] ?? '')));

        if ($notes === '') {
            return $this->jsonError('Debe especificar la razón o nota explicativa para el registro de Control Mayor.', 400);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if ($file !== null && $file->getClientOriginalName() !== '') {
                try {
                    $photoPath = FileUploadService::storePhotoFromUploadedFile($file, 'control_mayor_' . $loanId);
                } catch (\InvalidArgumentException $e) {
                    return $this->jsonError($e->getMessage(), 400);
                }
            }
        }

        $nowStr = date('Y-m-d H:i:s');
        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare('SELECT id, item_name, borrower_name FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$loan) {
            return $this->jsonError('Préstamo no encontrado', 404);
        }

        $pdo->prepare("UPDATE loans SET status = 'Control Mayor', verification_status = 'Concluido con Control Mayor', control_mayor_notes = ?, control_mayor_photo = COALESCE(?, control_mayor_photo), return_date = ?, verified_by_admin = ?, verified_at = ? WHERE id = ?")
            ->execute([$notes, $photoPath, $nowStr, $adminUser, $nowStr, $loanId]);

        $pdo->prepare('INSERT INTO control_mayor_records (loan_id, item_name, borrower_name, registered_by_admin, notes, photo_path) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$loanId, $loan['item_name'], $loan['borrower_name'], $adminUser, $notes, $photoPath]);

        try {
            $pdo->prepare("INSERT INTO change_history (user_responsible, action, table_name, record_id, field_name, old_value, new_value) VALUES (?, 'CIERRE_CONTROL_MAYOR', 'loans', ?, 'control_mayor_notes', ?, ?)")
                ->execute([$adminUser, $loanId, $loan['item_name'], $notes]);
        } catch (\Throwable) {
        }

        return $this->jsonSuccess([
            'message' => "Registro #PR-{$loanId} concluido bajo la etiqueta 'Control Mayor'. La solicitud se muestra como entregada bajo resguardo especial.",
        ]);
    }

    public function controlMayorRecords(): JsonResponse
    {
        $pdo = DatabaseService::getConnection();
        $rows = $pdo->query('SELECT * FROM control_mayor_records ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        return $this->jsonSuccess(['data' => $rows]);
    }

    public function clearHistory(Request $request): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede borrar historiales.', 403);
        }

        $pdo = DatabaseService::getConnection();
        $stmt = $pdo->prepare("DELETE FROM loans WHERE status IN ('Devuelto', 'Rechazado')");
        $stmt->execute();
        $count = $stmt->rowCount();

        return $this->jsonSuccess([
            'message' => "Se limpiaron {$count} registros del historial de préstamos devueltos/rechazados.",
        ]);
    }

    public function globalLoans(Request $request): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Acceso restringido únicamente a perfiles de Administrador.', 403);
        }

        $labMeta = [
            'inventario' => [
                'name' => 'Laboratorio de Química',
                'short_name' => 'Química',
                'icon' => 'flask',
                'color' => '#0d9488',
                'bg_color' => 'rgba(13, 148, 136, 0.12)',
            ],
            'sistemas' => [
                'name' => 'Laboratorio de Sistemas',
                'short_name' => 'Sistemas',
                'icon' => 'laptop',
                'color' => '#0284c7',
                'bg_color' => 'rgba(2, 132, 199, 0.12)',
            ],
            'oficina' => [
                'name' => 'Oficina y Mobiliario',
                'short_name' => 'Oficina',
                'icon' => 'business',
                'color' => '#2563eb',
                'bg_color' => 'rgba(37, 99, 235, 0.12)',
            ],
        ];

        $allLoans = [];
        $pendingAdminCount = 0;
        $attentionCount = 0;
        $activeLoansCount = 0;
        $returnedLoansCount = 0;

        $countsByLab = [
            'inventario' => ['total' => 0, 'pending' => 0, 'active' => 0, 'returned' => 0],
            'sistemas' => ['total' => 0, 'pending' => 0, 'active' => 0, 'returned' => 0],
            'oficina' => ['total' => 0, 'pending' => 0, 'active' => 0, 'returned' => 0],
        ];

        $baseDir = DatabaseService::getBaseDir();
        foreach (DatabaseService::INVENTORY_DB_MAP as $invId => $dbFile) {
            $dbPath = $baseDir . DIRECTORY_SEPARATOR . $dbFile;
            if (!is_file($dbPath)) {
                continue;
            }
            try {
                $pdo = DatabaseService::openSqlite($dbPath);
                $rows = $pdo->query('SELECT * FROM loans ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
                $meta = $labMeta[$invId];

                foreach ($rows as $item) {
                    if (!empty($item['items_json'])) {
                        $decoded = json_decode((string) $item['items_json'], true);
                        $item['items_list'] = is_array($decoded) ? $decoded : [];
                    }
                    $st = (string) ($item['status'] ?? 'Prestado');
                    $item['elapsed_time'] = $this->calculateTimeElapsed($item['loan_date'] ?? null, $st);
                    $item['inventory_id'] = $invId;
                    $item['inventory_name'] = $meta['name'];
                    $item['inventory_short_name'] = $meta['short_name'];
                    $item['inventory_icon'] = $meta['icon'];
                    $item['inventory_color'] = $meta['color'];
                    $item['inventory_bg_color'] = $meta['bg_color'];

                    $countsByLab[$invId]['total']++;
                    if (in_array($st, ['Pendiente Aprobación Admin', 'Pendiente Verificación Admin'], true)) {
                        $pendingAdminCount++;
                        $countsByLab[$invId]['pending']++;
                    } elseif ($st === 'Requiere Atención') {
                        $attentionCount++;
                        $countsByLab[$invId]['pending']++;
                    } elseif ($st === 'Prestado') {
                        $activeLoansCount++;
                        $countsByLab[$invId]['active']++;
                    } elseif ($st === 'Devuelto') {
                        $returnedLoansCount++;
                        $countsByLab[$invId]['returned']++;
                    }
                    $allLoans[] = $item;
                }
            } catch (\Throwable) {
            }
        }

        usort($allLoans, function (array $a, array $b) {
            $ka = (string) ($a['loan_date'] ?? $a['created_at'] ?? '');
            $kb = (string) ($b['loan_date'] ?? $b['created_at'] ?? '');
            return strcmp($kb, $ka);
        });

        return $this->jsonSuccess([
            'data' => $allLoans,
            'metrics' => [
                'total_loans' => count($allLoans),
                'pending_admin_count' => $pendingAdminCount,
                'attention_count' => $attentionCount,
                'total_notifications' => $pendingAdminCount + $attentionCount,
                'active_loans_count' => $activeLoansCount,
                'returned_loans_count' => $returnedLoansCount,
                'counts_by_lab' => $countsByLab,
            ],
        ]);
    }

    public function globalAction(Request $request): JsonResponse
    {
        if ($this->getCurrentUserRole($request) !== 'admin') {
            return $this->jsonError('Solo el administrador puede realizar acciones sobre préstamos.', 403);
        }

        $data = $this->getPayload($request);
        $invId = (string) ($data['inventory_id'] ?? 'inventario');
        $loanId = $data['loan_id'] ?? null;
        $action = (string) ($data['action'] ?? '');
        $reason = trim((string) ($data['reason'] ?? ''));
        $nowStr = date('Y-m-d H:i:s');
        $adminUser = $this->getSessionUser() ?? 'Admin';

        if (!array_key_exists($invId, DatabaseService::INVENTORY_DB_MAP)) {
            return $this->jsonError("Laboratorio '{$invId}' no válido.", 400);
        }

        $pdo = DatabaseService::getConnection($invId);
        $stmt = $pdo->prepare('SELECT * FROM loans WHERE id = ? LIMIT 1');
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$loan) {
            return $this->jsonError('Préstamo no encontrado en el laboratorio indicado.', 404);
        }

        try {
            if ($action === 'approve_loan') {
                $pdo->prepare("UPDATE loans SET status = 'Prestado', verification_status = 'En Préstamo Activo', loan_date = ?, approved_by = ? WHERE id = ?")
                    ->execute([$nowStr, $adminUser, $loanId]);
                return $this->jsonSuccess(['message' => "Préstamo #PR-{$loanId} aprobado exitosamente en {$invId}."]);
            }

            if ($action === 'reject_loan') {
                if ($reason === '') {
                    return $this->jsonError('Debe especificar el motivo del rechazo.', 400);
                }
                $pdo->prepare("UPDATE loans SET status = 'Rechazado', verification_status = 'Rechazado por Admin', rejection_reason = ?, rejection_date = ? WHERE id = ?")
                    ->execute([$reason, $nowStr, $loanId]);
                return $this->jsonSuccess(['message' => "Préstamo #PR-{$loanId} rechazado en {$invId}."]);
            }

            if ($action === 'approve_return') {
                $pdo->prepare("UPDATE loans SET status = 'Devuelto', verification_status = 'Aprobado y Concluido', return_date = ?, verified_by_admin = ?, verified_at = ? WHERE id = ?")
                    ->execute([$nowStr, $adminUser, $nowStr, $loanId]);
                return $this->jsonSuccess(['message' => "Devolución del préstamo #PR-{$loanId} verificada y concluida en {$invId}."]);
            }

            if ($action === 'reject_return') {
                if ($reason === '') {
                    return $this->jsonError('Debe especificar la observación o requerimiento.', 400);
                }
                $pdo->prepare("UPDATE loans SET status = 'Requiere Atención', verification_status = 'Devolución Con Observaciones', rejection_reason = ?, rejection_date = ? WHERE id = ?")
                    ->execute([$reason, $nowStr, $loanId]);
                return $this->jsonSuccess(['message' => "Préstamo #PR-{$loanId} marcado como 'Requiere Atención' en {$invId}."]);
            }

            return $this->jsonError("Acción '{$action}' no reconocida.", 400);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }
}
