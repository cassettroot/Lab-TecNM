<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\ChangeRequestController;
use App\Http\Controllers\Api\ChemicalMaterialController;
use App\Http\Controllers\Api\ConsultaController;
use App\Http\Controllers\Api\DidacticMaterialController;
use App\Http\Controllers\Api\EquipoController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\InventoryCheckController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\SubstanceController;
use App\Http\Controllers\Api\ToolsController;

Route::prefix('/api')->group(function () {
    // Autenticación, Usuarios y Dispositivos
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/status', [AuthController::class, 'status']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    Route::get('/users', [AuthController::class, 'getUsers']);
    Route::post('/users', [AuthController::class, 'createUser']);
    Route::put('/users/{user_id}', [AuthController::class, 'updateUser']);
    Route::delete('/users/{user_id}', [AuthController::class, 'deleteUser']);

    Route::get('/auth/devices', [AuthController::class, 'listDevices']);
    Route::match(['POST', 'DELETE'], '/auth/devices/{device_id}/{action}', [AuthController::class, 'manageDevice']);
    Route::get('/auth/device-status', [AuthController::class, 'deviceStatus']);
    Route::get('/auth/server-info', [AuthController::class, 'getServerInfo']);
    Route::get('/auth/qr-pairing', [AuthController::class, 'getQrPairing']);
    Route::get('/auth/qr-image', [AuthController::class, 'getQrImage']);

    // Sustancias Químicas
    Route::get('/substances', [SubstanceController::class, 'index']);
    Route::post('/substances', [SubstanceController::class, 'store']);
    Route::get('/substances/{id}/siblings', [SubstanceController::class, 'siblings']);
    Route::post('/substances/{id}/presentation-images', [SubstanceController::class, 'addPresentationImage']);
    Route::delete('/substances/{id}/presentation-images/{img_idx}', [SubstanceController::class, 'deletePresentationImage']);
    Route::get('/substances/{id}', [SubstanceController::class, 'show']);
    Route::put('/substances/{id}', [SubstanceController::class, 'update']);
    Route::delete('/substances/{id}', [SubstanceController::class, 'destroy']);

    // Materiales Químicos
    Route::get('/chemical-materials/templates', [ChemicalMaterialController::class, 'templates']);
    Route::get('/chemical-materials/barcode-lookup/{barcode}', [ChemicalMaterialController::class, 'barcodeLookup']);
    Route::get('/chemical-materials/{id}/siblings', [ChemicalMaterialController::class, 'siblings']);
    Route::get('/chemical-materials', [ChemicalMaterialController::class, 'index']);
    Route::post('/chemical-materials', [ChemicalMaterialController::class, 'store']);
    Route::get('/chemical-materials/{id}', [ChemicalMaterialController::class, 'show']);
    Route::put('/chemical-materials/{id}', [ChemicalMaterialController::class, 'update']);
    Route::delete('/chemical-materials/{id}', [ChemicalMaterialController::class, 'destroy']);

    // Materiales Didácticos
    Route::get('/didactic-materials', [DidacticMaterialController::class, 'index']);
    Route::post('/didactic-materials', [DidacticMaterialController::class, 'store']);
    Route::get('/didactic-materials/{id}', [DidacticMaterialController::class, 'show']);
    Route::put('/didactic-materials/{id}', [DidacticMaterialController::class, 'update']);
    Route::delete('/didactic-materials/{id}', [DidacticMaterialController::class, 'destroy']);

    // Equipos y Bienes Muebles
    Route::get('/equipos', [EquipoController::class, 'index']);
    Route::post('/equipos', [EquipoController::class, 'store']);
    Route::get('/equipos/{id}', [EquipoController::class, 'show']);
    Route::put('/equipos/{id}', [EquipoController::class, 'update']);
    Route::delete('/equipos/{id}', [EquipoController::class, 'destroy']);

    // Préstamos y Devoluciones
    Route::get('/loans/registered-users', [LoanController::class, 'registeredUsers']);
    Route::get('/loans/control-mayor-records', [LoanController::class, 'controlMayorRecords']);
    Route::match(['POST', 'DELETE'], '/loans/clear-history', [LoanController::class, 'clearHistory']);
    Route::get('/loans/global', [LoanController::class, 'globalLoans']);
    Route::post('/loans/global/action', [LoanController::class, 'globalAction']);
    Route::get('/loans', [LoanController::class, 'index']);
    Route::post('/loans', [LoanController::class, 'store']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/approve-loan', [LoanController::class, 'approveLoan']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/reject-loan', [LoanController::class, 'rejectLoan']);
    Route::match(['POST', 'PUT'], '/loans/{loan_id}/request-return', [LoanController::class, 'requestReturn']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/reject-return', [LoanController::class, 'rejectReturn']);
    Route::match(['PUT', 'POST'], '/loans/{loan_id}/approve-return', [LoanController::class, 'approveReturn']);
    Route::match(['POST', 'PUT'], '/loans/{loan_id}/control-mayor', [LoanController::class, 'controlMayor']);
    Route::delete('/loans/{loan_id}', [LoanController::class, 'destroy']);

    // Solicitudes de Cambio y Sincronización
    Route::get('/change-requests', [ChangeRequestController::class, 'index']);
    Route::get('/change-requests/{req_id}', [ChangeRequestController::class, 'show']);
    Route::put('/change-requests/{req_id}', [ChangeRequestController::class, 'update']);
    Route::post('/change-requests/{req_id}/approve', [ChangeRequestController::class, 'approve']);
    Route::post('/change-requests/{req_id}/reject', [ChangeRequestController::class, 'reject']);
    Route::get('/sync/status', [ChangeRequestController::class, 'syncStatus']);

    // Centro de Consulta
    Route::get('/consulta/{section}', [ConsultaController::class, 'index']);
    Route::post('/consulta/{section}', [ConsultaController::class, 'store']);
    Route::put('/consulta/{section}/{item_id}', [ConsultaController::class, 'update']);
    Route::delete('/consulta/{section}/{item_id}', [ConsultaController::class, 'destroy']);

    // Historial de Auditoría
    Route::get('/history', [HistoryController::class, 'index']);

    // Chequeo de Inventario
    Route::get('/inventory-check/list', [InventoryCheckController::class, 'list']);
    Route::post('/inventory-check/scan', [InventoryCheckController::class, 'scan']);
    Route::post('/inventory-check/add-stock', [InventoryCheckController::class, 'addStock']);
    Route::post('/inventory-check/save-session', [InventoryCheckController::class, 'saveSession']);

    // Herramientas, Carga de Archivos y Exportaciones
    Route::get('/health', [ToolsController::class, 'health']);
    Route::post('/upload-photo', [ToolsController::class, 'uploadPhoto']);
    Route::post('/upload-pdf', [ToolsController::class, 'uploadPdf']);
    Route::post('/scan-qr', [ToolsController::class, 'scanQr']);
    Route::get('/database/export', [ToolsController::class, 'exportDatabase']);
    Route::post('/database/import', [ToolsController::class, 'importDatabase']);
    Route::get('/inventory/export-excel', [ToolsController::class, 'exportExcel']);

    // Respaldos
    Route::get('/backup/config', [BackupController::class, 'getConfig']);
    Route::post('/backup/config', [BackupController::class, 'updateConfig']);
    Route::post('/backup/create', [BackupController::class, 'create']);
    Route::get('/backup/list', [BackupController::class, 'list']);
    Route::post('/backup/delete', [BackupController::class, 'delete']);
    Route::get('/backup/download/{filename}', [BackupController::class, 'download']);
    Route::post('/backup/restore', [BackupController::class, 'restore']);
    Route::post('/backup/wipe', [BackupController::class, 'wipe']);
});
