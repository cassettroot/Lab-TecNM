<?php

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\LabKeepSecurityMiddleware;
use App\Services\DatabaseService;
use App\Services\BackupService;

class LabKeepApplication
{
    private bool $booted = false;

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        $tz = config('app.timezone', 'America/Mexico_City');
        if ($tz) {
            @date_default_timezone_set($tz);
        }

        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && !headers_sent()) {
            $lifetimeSec = ((int) config('app.session_lifetime_minutes', 480)) * 60;
            @ini_set('session.gc_maxlifetime', (string) $lifetimeSec);
            @session_set_cookie_params([
                'lifetime' => $lifetimeSec,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            @session_start();
        }

        DatabaseService::initDb();

        if (PHP_SAPI !== 'cli') {
            BackupService::checkAndRunAutoBackupOncePerProcess();
        }

        require base_path('routes/api.php');
        require base_path('routes/web.php');
    }

    public function handle(Request $request): Response
    {
        $this->boot();

        $middleware = new LabKeepSecurityMiddleware();
        return $middleware->handle($request, function (Request $req): Response {
            $response = Route::dispatch($req);
            if ($response !== null) {
                return $response;
            }

            if (str_starts_with($req->getPathInfo(), '/api/')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Recurso no encontrado',
                ], 404);
            }

            return view('layouts.app');
        });
    }
}

return new LabKeepApplication();
