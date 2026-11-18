<?php

namespace App\Http\Middleware;

use App\Services\DatabaseService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;

class LabKeepSecurityMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return $this->addSecurityAndCorsHeaders($request, response()->make('', 204));
        }

        $deviceResponse = $this->checkDeviceApproval($request);
        if ($deviceResponse !== null) {
            return $this->addSecurityAndCorsHeaders($request, $deviceResponse);
        }

        $authResponse = $this->checkAuth($request);
        if ($authResponse !== null) {
            return $this->addSecurityAndCorsHeaders($request, $authResponse);
        }

        $path = $request->getPathInfo();
        if (session_status() === PHP_SESSION_ACTIVE) {
            csrf_token();
            if (!str_starts_with($path, '/api/auth/login') && !str_starts_with($path, '/api/auth/logout') && !str_starts_with($path, '/api/auth/status')) {
                @session_write_close();
            }
        }

        $response = $next($request);
        return $this->addSecurityAndCorsHeaders($request, $response);
    }

    private function resolveAppTokenUser(Request $request): ?array
    {
        $clientToken = $request->header('x-app-token');
        if (!$clientToken || !hash_equals(DatabaseService::getMasterAppToken(), (string) $clientToken)) {
            return null;
        }
        $xUser = trim((string) $request->header('x-user', ''));
        if ($xUser === '') {
            return null;
        }
        $userData = DatabaseService::getUserByUsername($xUser);
        if (!$userData || (int) ($userData['active'] ?? 1) !== 1) {
            return null;
        }
        return ['username' => $xUser, 'data' => $userData];
    }

    private function checkDeviceApproval(Request $request): ?Response
    {
        $path = $request->getPathInfo();

        if (str_starts_with($path, '/static/') || str_starts_with($path, '/js/') || str_starts_with($path, '/css/') || str_starts_with($path, '/vendor/') || str_starts_with($path, '/fonts/') || str_starts_with($path, '/img/') || $path === '/styles.css' || $path === '/favicon.ico') {
            return null;
        }

        $clientToken = $request->header('x-app-token');
        if ($clientToken && hash_equals(DatabaseService::getMasterAppToken(), (string) $clientToken)) {
            $tokenUser = $this->resolveAppTokenUser($request);
            if ($tokenUser !== null) {
                $_SESSION['user'] = $tokenUser['username'];
                $_SESSION['user_role'] = $tokenUser['data']['role'] ?? 'responsable';
                $_SESSION['role'] = $_SESSION['user_role'];
            }
            return null;
        }

        $remoteIp = $request->ip();
        if (in_array($remoteIp, ['127.0.0.1', '::1', 'localhost'], true)) {
            return null;
        }

        if (!empty($_SESSION['user'])) {
            return null;
        }

        if ($path === '/api/auth/device-status') {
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

        if (str_starts_with($path, '/api/auth/')) {
            return null;
        }

        $deviceToken = $request->cookie('device_token');
        $pdo = DatabaseService::getUsersConnection();

        if (!$deviceToken) {
            $newToken = bin2hex(random_bytes(16));
            $ua = substr((string) $request->header('user-agent', ''), 0, 50);
            $alias = "Dispositivo en {$remoteIp}" . ($ua !== '' ? " ({$ua})" : '');
            try {
                $pdo->prepare('INSERT INTO device_approvals (device_token, alias, status) VALUES (?, ?, ?)')->execute([$newToken, $alias, 'PENDING']);
            } catch (\Throwable) {
            }
            $resp = view('sala-espera');
            return $resp->cookie('device_token', $newToken, 60 * 24 * 365, '/', null, false, true);
        }

        $row = null;
        try {
            $stmt = $pdo->prepare('SELECT status FROM device_approvals WHERE device_token = ? LIMIT 1');
            $stmt->execute([$deviceToken]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable) {
        }

        if (!$row) {
            $alias = "Dispositivo en {$remoteIp}";
            try {
                $pdo->prepare('INSERT INTO device_approvals (device_token, alias, status) VALUES (?, ?, ?)')->execute([$deviceToken, $alias, 'PENDING']);
            } catch (\Throwable) {
            }
            return view('sala-espera');
        }

        if ($row['status'] === 'APPROVED') {
            return null;
        }
        if ($row['status'] === 'REJECTED') {
            if (str_starts_with($path, '/api/')) {
                return response()->json(['error' => 'Acceso denegado'], 403);
            }
            return response()->make('<h1>Acceso Denegado</h1><p>El administrador ha bloqueado este dispositivo.</p>', 403, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        if (str_starts_with($path, '/api/')) {
            return response()->json(['error' => 'Dispositivo en sala de espera'], 403);
        }
        return view('sala-espera');
    }

    private function checkAuth(Request $request): ?Response
    {
        $path = $request->getPathInfo();

        if (str_starts_with($path, '/api/auth/login') || str_starts_with($path, '/api/auth/logout') || str_starts_with($path, '/api/auth/status')) {
            return null;
        }

        $userData = null;
        $userLoggedIn = false;

        if (!empty($_SESSION['user'])) {
            $userData = DatabaseService::getUserByUsername((string) $_SESSION['user']);
            if ($userData) {
                $userLoggedIn = true;
                $_SESSION['user_role'] = $userData['role'] ?? 'responsable';
                $_SESSION['role'] = $_SESSION['user_role'];
            } else {
                unset($_SESSION['user'], $_SESSION['user_role'], $_SESSION['role']);
            }
        } else {
            $tokenUser = $this->resolveAppTokenUser($request);
            if ($tokenUser !== null) {
                $userData = $tokenUser['data'];
                $userLoggedIn = true;
            }
        }

        $userRole = null;
        $userActive = 1;
        $allowedInventories = [];
        $requestedInventory = DatabaseService::getCurrentInventoryId($request);

        if ($userLoggedIn && $userData !== null) {
            $userRole = strtolower((string) ($userData['role'] ?? 'responsable'));
            $userActive = (int) ($userData['active'] ?? 1);
            $allowedInvStr = $userData['allowed_inventories'] ?? 'inventario,oficina,sistemas';
            if ($allowedInvStr === null || trim((string) $allowedInvStr) === '') {
                $allowedInvStr = 'inventario,oficina,sistemas';
            }
            $allowedInventories = array_map('trim', explode(',', (string) $allowedInvStr));
        }

        if ($userLoggedIn && $userRole !== 'admin') {
            if (!in_array($requestedInventory, $allowedInventories, true)) {
                if (!in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => "No tiene permisos de escritura en el inventario: {$requestedInventory}",
                    ], 403);
                }
            }
        }

        if (!$userLoggedIn) {
            if (str_starts_with($path, '/api/')) {
                $isGet = in_array($request->method(), ['GET', 'HEAD'], true);
                $allowedLoggedOut = str_starts_with($path, '/api/auth/')
                    || ($isGet && (
                        $path === '/api/health' ||
                        str_starts_with($path, '/api/substances') ||
                        str_starts_with($path, '/api/chemical-materials') ||
                        str_starts_with($path, '/api/didactic-materials') ||
                        str_starts_with($path, '/api/equipos') ||
                        str_starts_with($path, '/api/loans') ||
                        str_starts_with($path, '/api/sync/status') ||
                        str_starts_with($path, '/api/inventory-check') ||
                        str_starts_with($path, '/api/consulta') ||
                        str_starts_with($path, '/api/history')
                    ))
                    || ($request->isMethod('POST') && (
                        in_array($path, [
                            '/api/scan-qr',
                            '/api/loans',
                            '/api/inventory-check/scan',
                            '/api/inventory-check/save-session',
                        ], true)
                        || preg_match('#^/api/loans/\d+/request-return$#', $path) === 1
                    ));

                if (!$allowedLoggedOut) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'No autorizado. Inicie sesión para realizar esta acción.',
                    ], 401);
                }
            }
            return null;
        }

        if ($userActive === 0 && !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Su usuario está inactivo.',
            ], 403);
        }

        return null;
    }

    private function addSecurityAndCorsHeaders(Request $request, Response $response): Response
    {
        $allowedOrigins = [
            'http://localhost:5000',
            'http://127.0.0.1:5000',
        ];
        $extra = trim((string) config('app.cors_extra_origins', ''));
        if ($extra !== '') {
            foreach (explode(',', $extra) as $o) {
                $o = trim($o);
                if ($o !== '') {
                    $allowedOrigins[] = $o;
                }
            }
        }

        $origin = (string) $request->header('origin', '');
        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            $response->header('Access-Control-Allow-Origin', $origin);
        }

        $headers = [
            'Access-Control-Allow-Credentials' => 'true',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, X-Inventory-Id, X-User, X-App-Token',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',
            'Content-Security-Policy' => "default-src 'self' https://world.openfoodfacts.org; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https:; font-src 'self' data:; connect-src 'self' https://world.openfoodfacts.org; frame-ancestors 'self';",
        ];

        if (str_starts_with($request->getPathInfo(), '/api/')) {
            $headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
            $headers['Pragma'] = 'no-cache';
        }

        return $response->withHeaders($headers);
    }
}
