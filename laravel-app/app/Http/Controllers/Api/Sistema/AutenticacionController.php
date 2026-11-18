<?php

namespace App\Http\Controllers\Api\Sistema;

use App\Http\Controllers\Controller;
use App\Services\DatabaseService;
use App\Services\QrEncoder;
use App\Services\RateLimiterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;

class AutenticacionController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->jsonError('Usuario y contraseña son obligatorios', 400);
        }

        $encUsername = DatabaseService::encryptUsername($username);
        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$encUsername]);
            if ($stmt->fetch()) {
                return $this->jsonError('El nombre de usuario ya está registrado', 400);
            }
            $hashed = DatabaseService::hashPassword($password);
            $ins = $pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
            $ins->execute([$encUsername, $hashed]);
            return $this->jsonSuccess(['message' => 'Usuario registrado exitosamente']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $data = $this->getPayload($request);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->jsonError('Usuario y contraseña son requeridos', 400);
        }

        $rateKey = 'login:' . $request->ip() . ':' . strtolower($username);
        if (RateLimiterService::tooManyAttempts($rateKey, 8, 300)) {
            $seconds = max(1, RateLimiterService::availableIn($rateKey));
            return $this->jsonError(
                "Demasiados intentos fallidos. Por seguridad, espere {$seconds} segundos antes de volver a intentar.",
                429
            );
        }

        $encUsername = DatabaseService::encryptUsername($username);
        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$encUsername]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }

        if ($user && DatabaseService::checkPassword($password, (string) $user['password'])) {
            if ((int) ($user['active'] ?? 1) !== 1) {
                return $this->jsonError('Esta cuenta se encuentra desactivada. Contacte al administrador.', 403);
            }

            RateLimiterService::clear($rateKey);
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_regenerate_id(true);
            }

            $_SESSION['user'] = $username;
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['role'] = $user['role'];

            return $this->jsonSuccess([
                'message' => 'Sesión iniciada correctamente',
                'user' => $username,
                'role' => $user['role'],
            ]);
        }

        RateLimiterService::hit($rateKey, 300);
        return $this->jsonError('Usuario o contraseña incorrectos', 401);
    }

    public function logout(): JsonResponse
    {
        unset($_SESSION['user'], $_SESSION['user_role'], $_SESSION['role']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }
        return $this->jsonSuccess(['message' => 'Sesión cerrada correctamente']);
    }

    public function status(): JsonResponse
    {
        $sessionUser = $this->getSessionUser();
        if ($sessionUser !== null) {
            $userData = DatabaseService::getUserByUsername($sessionUser);
            if ($userData && (int) ($userData['active'] ?? 1) === 1) {
                $assignedLabs = !empty($userData['assigned_labs']) ? $userData['assigned_labs'] : 'all';
                return $this->jsonSuccess([
                    'logged_in' => true,
                    'user' => $sessionUser,
                    'email' => $userData['email'] ?? '',
                    'role' => $userData['role'],
                    'active' => (int) ($userData['active'] ?? 1),
                    'assigned_labs' => $assignedLabs,
                ]);
            }
            unset($_SESSION['user'], $_SESSION['user_role'], $_SESSION['role']);
        }

        return $this->jsonSuccess([
            'logged_in' => false,
            'user' => null,
            'email' => null,
            'role' => null,
            'active' => 0,
            'assigned_labs' => 'all',
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }

        $data = $this->getPayload($request);
        $oldPassword = (string) ($data['old_password'] ?? '');
        $newPassword = (string) ($data['new_password'] ?? '');

        if ($oldPassword === '' || $newPassword === '') {
            return $this->jsonError('Ambas contraseñas son requeridas.', 400);
        }
        if (strlen($newPassword) < 6) {
            return $this->jsonError('La nueva contraseña debe tener al menos 6 caracteres.', 400);
        }

        $encUsername = DatabaseService::encryptUsername((string) $this->getSessionUser());
        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$encUsername]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !DatabaseService::checkPassword($oldPassword, (string) $user['password'])) {
                return $this->jsonError('Contraseña actual incorrecta.', 400);
            }

            $hashed = DatabaseService::hashPassword($newPassword);
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hashed, $user['id']]);

            return $this->jsonSuccess(['message' => 'Contraseña actualizada exitosamente.']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function getUsers(Request $request): JsonResponse
    {
        if ($err = $this->requireLogin()) {
            return $err;
        }

        $currUser = $this->getCurrentUserData();
        if (!$currUser) {
            return $this->jsonError('Sesión inválida.', 401);
        }

        $currRole = (string) ($currUser['role'] ?? 'responsable');
        $currLabs = (string) ($currUser['assigned_labs'] ?: 'all');

        if ($currRole === 'responsable') {
            return $this->jsonSuccess(['data' => []]);
        }

        try {
            $pdo = DatabaseService::getUsersConnection();
            $rows = $pdo->query('SELECT id, username, email, role, active, assigned_labs, created_at FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }

        $users = [];
        foreach ($rows as $r) {
            $uLabs = !empty($r['assigned_labs']) ? (string) $r['assigned_labs'] : 'all';
            $uRole = (string) $r['role'];

            if ($currRole === 'jefe') {
                if ($uRole === 'admin') {
                    continue;
                }
                $effectiveJefeLab = $currLabs === 'all' ? DatabaseService::getCurrentInventoryId($request) : $currLabs;
                if ($uLabs === 'all') {
                    continue;
                }
                $jefeLabsArr = array_map('trim', explode(',', $effectiveJefeLab));
                $uLabsArr = array_map('trim', explode(',', $uLabs));
                if (count(array_intersect($uLabsArr, $jefeLabsArr)) === 0) {
                    continue;
                }
            }

            $users[] = [
                'id' => (int) $r['id'],
                'username' => DatabaseService::decryptUsername((string) $r['username']),
                'email' => (string) ($r['email'] ?? ''),
                'role' => $uRole,
                'active' => (int) ($r['active'] ?? 1),
                'assigned_labs' => $uLabs,
                'created_at' => (string) ($r['created_at'] ?? ''),
            ];
        }

        return $this->jsonSuccess(['data' => $users]);
    }

    public function createUser(Request $request): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }

        $currUser = $this->getCurrentUserData();
        $data = $this->getPayload($request);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $email = trim((string) ($data['email'] ?? ''));
        $role = trim((string) ($data['role'] ?? 'responsable'));
        $active = (int) ($data['active'] ?? 1);
        $assignedLabs = trim((string) ($data['assigned_labs'] ?? 'all'));

        if ($currUser && $currUser['role'] === 'jefe') {
            if ($role === 'admin') {
                return $this->jsonError('Los Jefes de Área no pueden crear Administradores Generales.', 403);
            }
            $jefeLab = (string) ($currUser['assigned_labs'] ?? '');
            if ($jefeLab === '' || $jefeLab === 'all') {
                $jefeLab = DatabaseService::getCurrentInventoryId($request);
            }
            $assignedLabs = $jefeLab;
        }

        if ($username === '' || $password === '') {
            return $this->jsonError('Usuario y contraseña son requeridos.', 400);
        }

        $encUsername = DatabaseService::encryptUsername($username);
        try {
            $pdo = DatabaseService::getUsersConnection();
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $chk->execute([$encUsername]);
            if ($chk->fetch()) {
                return $this->jsonError('El nombre de usuario ya existe.', 400);
            }
            $hashed = DatabaseService::hashPassword($password);
            $pdo->prepare(
                'INSERT INTO users (username, password, email, role, active, assigned_labs, allowed_inventories) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$encUsername, $hashed, $email, $role, $active, $assignedLabs, $assignedLabs === 'all' ? 'inventario,oficina,sistemas' : $assignedLabs]);

            return $this->jsonSuccess(['message' => 'Usuario creado exitosamente en tu área.']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function updateUser(Request $request, int $userId): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }

        $currUser = $this->getCurrentUserData();
        $data = $this->getPayload($request);
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $email = trim((string) ($data['email'] ?? ''));
        $role = trim((string) ($data['role'] ?? 'responsable'));
        $active = (int) ($data['active'] ?? 1);
        $assignedLabs = trim((string) ($data['assigned_labs'] ?? 'all'));

        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$targetUser) {
                return $this->jsonError('Usuario no encontrado.', 404);
            }

            if ($currUser && $currUser['role'] === 'jefe') {
                if ($targetUser['role'] === 'admin') {
                    return $this->jsonError('Los Jefes de Área no pueden modificar perfiles de Administradores Generales.', 403);
                }
                if ($role === 'admin') {
                    return $this->jsonError('Los Jefes de Área no pueden asignar el rol de Administrador General.', 403);
                }
                $jefeLab = (string) ($currUser['assigned_labs'] ?? '');
                if ($jefeLab === '' || $jefeLab === 'all') {
                    $jefeLab = DatabaseService::getCurrentInventoryId($request);
                }
                $assignedLabs = $jefeLab;
            }

            if ($username === '') {
                return $this->jsonError('El nombre de usuario es requerido.', 400);
            }

            $encUsername = DatabaseService::encryptUsername($username);
            $dup = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
            $dup->execute([$encUsername, $userId]);
            if ($dup->fetch()) {
                return $this->jsonError('El nombre de usuario ya está en uso.', 400);
            }

            $allowedInv = $assignedLabs === 'all' ? 'inventario,oficina,sistemas' : $assignedLabs;

            if ($password !== '') {
                $hashed = DatabaseService::hashPassword($password);
                $pdo->prepare(
                    'UPDATE users SET username = ?, password = ?, email = ?, role = ?, active = ?, assigned_labs = ?, allowed_inventories = ? WHERE id = ?'
                )->execute([$encUsername, $hashed, $email, $role, $active, $assignedLabs, $allowedInv, $userId]);
            } else {
                $pdo->prepare(
                    'UPDATE users SET username = ?, email = ?, role = ?, active = ?, assigned_labs = ?, allowed_inventories = ? WHERE id = ?'
                )->execute([$encUsername, $email, $role, $active, $assignedLabs, $allowedInv, $userId]);
            }

            return $this->jsonSuccess(['message' => 'Usuario actualizado exitosamente.']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function deleteUser(int $userId): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }

        $currUser = $this->getCurrentUserData();
        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT username, role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$userRow) {
                return $this->jsonError('Usuario no encontrado.', 404);
            }

            $decUsername = DatabaseService::decryptUsername((string) $userRow['username']);
            if ($decUsername === $this->getSessionUser()) {
                return $this->jsonError('No puedes eliminar tu propio usuario activo.', 400);
            }
            if ($currUser && $currUser['role'] === 'jefe' && $userRow['role'] === 'admin') {
                return $this->jsonError('Los Jefes de Área no pueden eliminar Administradores Generales.', 403);
            }

            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            return $this->jsonSuccess(['message' => 'Usuario eliminado exitosamente.']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function listDevices(): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }
        try {
            $pdo = DatabaseService::getUsersConnection();
            $rows = $pdo->query('SELECT id, alias, status, created_at FROM device_approvals ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
            return $this->jsonSuccess(['data' => $rows]);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function manageDevice(int $deviceId, string $action): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }
        if (!in_array($action, ['approve', 'reject', 'delete'], true)) {
            return $this->jsonError('Acción inválida', 400);
        }

        try {
            $pdo = DatabaseService::getUsersConnection();
            if ($action === 'delete') {
                $pdo->prepare('DELETE FROM device_approvals WHERE id = ?')->execute([$deviceId]);
                return $this->jsonSuccess(['message' => 'Dispositivo eliminado exitosamente.']);
            }
            $newStatus = $action === 'approve' ? 'APPROVED' : 'REJECTED';
            $pdo->prepare('UPDATE device_approvals SET status = ? WHERE id = ?')->execute([$newStatus, $deviceId]);
            return $this->jsonSuccess(['message' => 'Dispositivo ' . strtolower($newStatus) . ' exitosamente.']);
        } catch (\Throwable $e) {
            return $this->safeDbError($e);
        }
    }

    public function deviceStatus(Request $request): JsonResponse
    {
        $deviceToken = $request->cookie('device_token');
        if (!$deviceToken) {
            return response()->json(['status' => 'PENDING']);
        }
        try {
            $pdo = DatabaseService::getUsersConnection();
            $stmt = $pdo->prepare('SELECT status FROM device_approvals WHERE device_token = ? LIMIT 1');
            $stmt->execute([$deviceToken]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                if ($row['status'] === 'REJECTED') {
                    return response()->json(['status' => 'REJECTED'], 403);
                }
                return response()->json(['status' => $row['status']]);
            }
        } catch (\Throwable) {
        }
        return response()->json(['status' => 'PENDING']);
    }

    public function getServerInfo(Request $request): JsonResponse
    {
        $localIp = DatabaseService::getLanIp();
        $httpHost = $request->getHttpHost();
        $hostParts = explode(':', $httpHost);
        $reqHost = $hostParts[0] ?? '';
        $port = $hostParts[1] ?? '5000';

        $effectiveIp = ($reqHost !== '' && !in_array($reqHost, ['127.0.0.1', 'localhost', '::1'], true) && !str_starts_with($reqHost, '127.'))
            ? $reqHost
            : $localIp;

        return $this->jsonSuccess([
            'data' => [
                'local_ip' => $effectiveIp,
                'port' => $port,
                'server_url' => "http://{$effectiveIp}:{$port}",
            ],
        ]);
    }

    public function getQrPairing(Request $request): JsonResponse
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }

        $localIp = DatabaseService::getLanIp();
        $port = (string) $request->getPort();
        $serverUrl = "http://{$localIp}:{$port}";
        $appToken = DatabaseService::getMasterAppToken();

        $payload = json_encode([
            'type' => 'server_pairing',
            'url' => $serverUrl,
            'token' => $appToken,
        ], JSON_UNESCAPED_SLASHES);

        $qrDataUrl = null;
        $png = QrEncoder::renderPngBytes((string) $payload, 10, 4);
        if ($png !== null) {
            $qrDataUrl = 'data:image/png;base64,' . base64_encode($png);
        }

        return $this->jsonSuccess([
            'data' => [
                'url' => $serverUrl,
                'token' => $appToken,
                'qr_data_url' => $qrDataUrl,
            ],
        ]);
    }

    public function getQrImage(Request $request): Response
    {
        if ($err = $this->requireRole('admin', 'jefe')) {
            return $err;
        }

        $localIp = DatabaseService::getLanIp();
        $port = (string) $request->getPort();
        $serverUrl = "http://{$localIp}:{$port}";
        $appToken = DatabaseService::getMasterAppToken();

        $payload = json_encode([
            'type' => 'server_pairing',
            'url' => $serverUrl,
            'token' => $appToken,
        ], JSON_UNESCAPED_SLASHES);

        $png = QrEncoder::renderPngBytes((string) $payload, 10, 4) ?? '';
        return response()->make($png, 200, ['Content-Type' => 'image/png']);
    }
}
