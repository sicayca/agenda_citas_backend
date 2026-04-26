<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppointmentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/citas', [AppointmentController::class, 'store']);
Route::get('/citas', [AppointmentController::class, 'index']);
Route::delete('/citas/{id}', [AppointmentController::class, 'destroy']);

Route::get('/services', [ServiceController::class, 'index']);

Route::get('/workers', [WorkerController::class, 'index']);