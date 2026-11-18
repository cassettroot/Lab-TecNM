<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebController;

Route::get('/', [WebController::class, 'index']);
Route::get('/waiting_room.html', [WebController::class, 'waitingRoom']);
Route::get('/{any}', [WebController::class, 'index']);
