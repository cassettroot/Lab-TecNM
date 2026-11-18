<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Inventario\ChequeoInventarioController;
use App\Http\Controllers\Api\Inventario\EquipoController;
use App\Http\Controllers\Api\Inventario\MaterialDidacticoController;
use App\Http\Controllers\Api\Inventario\MaterialQuimicoController;
use App\Http\Controllers\Api\Inventario\SustanciaController;
use App\Http\Controllers\Api\Operaciones\ConsultaController;
use App\Http\Controllers\Api\Operaciones\HistorialController;
use App\Http\Controllers\Api\Operaciones\PrestamoController;
use App\Http\Controllers\Api\Operaciones\SolicitudCambioController;
use App\Http\Controllers\Api\Sistema\AutenticacionController;
use App\Http\Controllers\Api\Sistema\HerramientasController;
use App\Http\Controllers\Api\Sistema\RespaldoController;

Route::prefix('/api')->group(function () {
    // Autenticación, Usuarios y Dispositivos
    Route::post('/auth/register', [AutenticacionController::class, 'register']);
    Route::post('/auth/login', [AutenticacionController::class, 'login']);
    Route::post('/auth/logout', [AutenticacionController::class, 'logout']);
    Route::get('/auth/status', [AutenticacionController::class, 'status']);
    Route::post('/auth/change-password', [AutenticacionController::class, 'changePassword']);

    Route::get('/users', [AutenticacionController::class, 'getUsers']);
    Route::post('/users', [AutenticacionController::class, 'createUser']);
    Route::put('/users/{user_id}', [AutenticacionController::class, 'updateUser']);
    Route::delete('/users/{user_id}', [AutenticacionController::class, 'deleteUser']);

    Route::get('/auth/devices', [AutenticacionController::class, 'listDevices']);
    Route::match(['POST', 'DELETE'], '/auth/devices/{device_id}/{action}', [AutenticacionController::class, 'manageDevice']);
    Route::get('/auth/device-status', [AutenticacionController::class, 'deviceStatus']);
    Route::get('/auth/server-info', [AutenticacionController::class, 'getServerInfo']);
    Route::get('/auth/qr-pairing', [AutenticacionController::class, 'getQrPairing']);
    Route::get('/auth/qr-image', [AutenticacionController::class, 'getQrImage']);

    // Sustancias Químicas
    Route::get('/substances', [SustanciaController::class, 'index']);
    Route::post('/substances', [SustanciaController::class, 'store']);
    Route::get('/substances/{id}/siblings', [SustanciaController::class, 'siblings']);
    Route::post('/substances/{id}/presentation-images', [SustanciaController::class, 'addPresentationImage']);
    Route::delete('/substances/{id}/presentation-images/{img_idx}', [SustanciaController::class, 'deletePresentationImage']);
    Route::get('/substances/{id}', [SustanciaController::class, 'show']);
    Route::put('/substances/{id}', [SustanciaController::class, 'update']);
    Route::delete('/substances/{id}', [SustanciaController::class, 'destroy']);

    // Materiales Químicos
    Route::get('/chemical-materials/templates', [MaterialQuimicoController::class, 'templates']);
    Route::get('/chemical-materials/barcode-lookup/{barcode}', [MaterialQuimicoController::class, 'barcodeLookup']);
    Route::get('/chemical-materials/{id}/siblings', [MaterialQuimicoController::class, 'siblings']);
    Route::get('/chemical-materials', [MaterialQuimicoController::class, 'index']);
    Route::post('/chemical-materials', [MaterialQuimicoController::class, 'store']);
    Route::get('/chemical-materials/{id}', [MaterialQuimicoController::class, 'show']);
    Route::put('/chemical-materials/{id}', [MaterialQuimicoController::class, 'update']);
    Route::delete('/chemical-materials/{id}', [MaterialQuimicoController::class, 'destroy']);

    // Materiales Didácticos
    Route::get('/didactic-materials', [MaterialDidacticoController::class, 'index']);
    Route::post('/didactic-materials', [MaterialDidacticoController::class, 'store']);
    Route::get('/didactic-materials/{id}', [MaterialDidacticoController::class, 'show']);
    Route::put('/didactic-materials/{id}', [MaterialDidacticoController::class, 'update']);
    Route::delete('/didactic-materials/{id}', [MaterialDidacticoController::class, 'destroy']);

    // Equipos y Bienes Muebles
    Route::get('/equipos', [EquipoController::class, 'index']);
    Route::post('/equipos', [EquipoController::class, 'store']);
    Route::get('/equipos/{id}', [EquipoController::class, 'show']);
    Route::put('/equipos/{id}', [EquipoController::class, 'update']);
    Route::delete('/equipos/{id}', [EquipoController::class, 'destroy']);

    // Préstamos y Devoluciones
    Route::get('/loans/registered-users', [PrestamoController::class, 'registeredUsers']);
    Route::get('/loans/control-mayor-records', [PrestamoController::class, 'controlMayorRecords']);
    Route::match(['POST', 'DELETE'], '/loans/clear-history', [PrestamoController::class, 'clearHistory']);
    Route::get('/loans/global', [PrestamoController::class, 'globalLoans']);
    Route::post('/loans/global/action', [PrestamoController::class, 'globalAction']);
    Route::get('/loans', [PrestamoController::class, 'index']);
    Route::post('/loans', [PrestamoController::class, 'store']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/approve-loan', [PrestamoController::class, 'approveLoan']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/reject-loan', [PrestamoController::class, 'rejectLoan']);
    Route::match(['POST', 'PUT'], '/loans/{loan_id}/request-return', [PrestamoController::class, 'requestReturn']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/reject-return', [PrestamoController::class, 'rejectReturn']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/approve-return', [PrestamoController::class, 'approveReturn']);
    Route::match(['POST', 'PUT'], '/loans/{loan_id}/control-mayor', [PrestamoController::class, 'controlMayor']);
    Route::delete('/loans/{loan_id}', [PrestamoController::class, 'destroy']);

    // Solicitudes de Cambio y Sincronización
    Route::get('/change-requests', [SolicitudCambioController::class, 'index']);
    Route::get('/change-requests/{req_id}', [SolicitudCambioController::class, 'show']);
    Route::put('/change-requests/{req_id}', [SolicitudCambioController::class, 'update']);
    Route::post('/change-requests/{req_id}/approve', [SolicitudCambioController::class, 'approve']);
    Route::post('/change-requests/{req_id}/reject', [SolicitudCambioController::class, 'reject']);
    Route::get('/sync/status', [SolicitudCambioController::class, 'syncStatus']);

    // Centro de Consulta
    Route::get('/consulta/{section}', [ConsultaController::class, 'index']);
    Route::post('/consulta/{section}', [ConsultaController::class, 'store']);
    Route::put('/consulta/{section}/{item_id}', [ConsultaController::class, 'update']);
    Route::delete('/consulta/{section}/{item_id}', [ConsultaController::class, 'destroy']);

    // Historial de Auditoría
    Route::get('/history', [HistorialController::class, 'index']);

    // Chequeo de Inventario
    Route::get('/inventory-check/list', [ChequeoInventarioController::class, 'list']);
    Route::post('/inventory-check/scan', [ChequeoInventarioController::class, 'scan']);
    Route::post('/inventory-check/add-stock', [ChequeoInventarioController::class, 'addStock']);
    Route::post('/inventory-check/save-session', [ChequeoInventarioController::class, 'saveSession']);

    // Herramientas, Carga de Archivos y Exportaciones
    Route::get('/health', [HerramientasController::class, 'health']);
    Route::post('/upload-photo', [HerramientasController::class, 'uploadPhoto']);
    Route::post('/upload-pdf', [HerramientasController::class, 'uploadPdf']);
    Route::post('/scan-qr', [HerramientasController::class, 'scanQr']);
    Route::get('/database/export', [HerramientasController::class, 'exportDatabase']);
    Route::post('/database/import', [HerramientasController::class, 'importDatabase']);
    Route::get('/inventory/export-excel', [HerramientasController::class, 'exportExcel']);

    // Respaldos
    Route::get('/backup/config', [RespaldoController::class, 'getConfig']);
    Route::post('/backup/config', [RespaldoController::class, 'updateConfig']);
    Route::post('/backup/create', [RespaldoController::class, 'create']);
    Route::get('/backup/list', [RespaldoController::class, 'list']);
    Route::post('/backup/delete', [RespaldoController::class, 'delete']);
    Route::get('/backup/download/{filename}', [RespaldoController::class, 'download']);
    Route::post('/backup/restore', [RespaldoController::class, 'restore']);
    Route::post('/backup/wipe', [RespaldoController::class, 'wipe']);
});
