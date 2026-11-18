<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function jsonSuccess(array $payload = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge(['status' => 'success'], $payload), $status);
    }

    protected function jsonError(string $message, int $status = 400): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $status);
    }

    protected function safeDbError(\Throwable $e, string $publicMessage = 'Error al acceder a la base de datos. Intente de nuevo.'): JsonResponse
    {
        $logDir = storage_path('logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'laravel.log', $line, FILE_APPEND);

        return $this->jsonError($publicMessage, 500);
    }

    protected function getSessionUser(): ?string
    {
        $u = $_SESSION['user'] ?? null;
        return ($u !== null && $u !== '') ? (string) $u : null;
    }

    protected function getCurrentUserData(): ?array
    {
        $username = $this->getSessionUser();
        if (!$username) {
            return null;
        }
        return DatabaseService::getUserByUsername($username);
    }

    protected function getCurrentUserRole(Request $request): string
    {
        $username = $this->getSessionUser();
        if (!$username) {
            $appToken = $request->header('x-app-token');
            $xUser = trim((string) $request->header('x-user', ''));
            if ($appToken && $xUser !== '' && hash_equals(DatabaseService::getMasterAppToken(), (string) $appToken)) {
                $username = $xUser;
            }
        }
        if ($username) {
            $u = DatabaseService::getUserByUsername((string) $username);
            if ($u && (int) ($u['active'] ?? 1) === 1 && !empty($u['role'])) {
                return strtolower((string) $u['role']);
            }
        }
        return 'guest';
    }

    protected function requireLogin(): ?JsonResponse
    {
        $username = $this->getSessionUser();
        if (!$username) {
            return $this->jsonError('No autorizado. Inicie sesión.', 401);
        }
        $user = DatabaseService::getUserByUsername($username);
        if (!$user || (int) ($user['active'] ?? 1) !== 1) {
            unset($_SESSION['user'], $_SESSION['user_role'], $_SESSION['role']);
            return $this->jsonError('Sesión inválida o usuario inactivo.', 401);
        }
        return null;
    }

    protected function requireRole(string ...$roles): ?JsonResponse
    {
        $username = $this->getSessionUser();
        if (!$username) {
            return $this->jsonError('No autorizado. Inicie sesión.', 401);
        }
        $user = DatabaseService::getUserByUsername($username);
        if (!$user || (int) ($user['active'] ?? 1) !== 1) {
            unset($_SESSION['user'], $_SESSION['user_role'], $_SESSION['role']);
            return $this->jsonError('Sesión inválida o usuario inactivo.', 401);
        }
        if (!in_array(strtolower((string) $user['role']), $roles, true)) {
            return $this->jsonError('No tiene permisos para esta acción.', 403);
        }
        return null;
    }

    protected function getUserResponsible(Request $request, string $fallbackHeader = 'x-user-responsible'): string
    {
        $sessionUser = $this->getSessionUser();
        if ($sessionUser !== null) {
            return $sessionUser;
        }
        $appToken = $request->header('x-app-token');
        if ($appToken && hash_equals(DatabaseService::getMasterAppToken(), (string) $appToken)) {
            $hdr = trim((string) $request->header($fallbackHeader, ''));
            if ($hdr !== '') {
                return $hdr;
            }
        }
        return 'Sistema Local';
    }

    protected function getPayload(Request $request): array
    {
        $json = $request->json();
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        return $request->all();
    }
}
