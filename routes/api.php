<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\ServiceController;
use App\Http\Middleware\CheckRole;

Route::get('/servicios', [ServiceController::class, 'index']);
Route::get('/trabajadores', [WorkerController::class, 'index']);

Route::middleware(['auth:sanctum'])->group(function () {
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::get('/citas', [AppointmentController::class, 'index']);
    Route::post('/citas', [AppointmentController::class, 'store']);
    Route::delete('/citas/{id}', [AppointmentController::class, 'destroy']);
    Route::get('/citas/ocupadas', [AppointmentController::class, 'horasOcupadas']);
   
});

Route::middleware(['auth:sanctum', CheckRole::class.':admin'])->group(function () {
    
    Route::post('/trabajadores', [WorkerController::class, 'store']);
    Route::delete('/trabajadores/{id}', [WorkerController::class, 'destroy']);
    Route::get('/admin/citas', [AppointmentController::class, 'indexAdmin']);
    Route::put('/citas/{id}', [AppointmentController::class, 'update']); 
    
});

