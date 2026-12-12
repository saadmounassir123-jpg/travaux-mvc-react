<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\InternalUserController;
use Illuminate\Support\Facades\Route;

// Authentification publique
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Routes protégées par jeton Sanctum + compte actif
Route::middleware(['auth:sanctum', 'active.role'])->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
});

// Administration des clients
Route::middleware(['auth:sanctum', 'active.role:admin'])->group(function (): void {
    Route::get('/clients', [ClientController::class, 'index']);
    Route::put('/clients/{id}/toggle-status', [ClientController::class, 'toggleStatus']);
});

// Endpoints internes inter-services
Route::prefix('internal')->middleware('internal')->group(function (): void {
    Route::get('/users/{id}', [InternalUserController::class, 'show']);
    Route::post('/users/batch', [InternalUserController::class, 'batch']);
    Route::post('/users/worker', [InternalUserController::class, 'storeWorker']);
    Route::put('/users/{id}/worker', [InternalUserController::class, 'updateWorker']);
    Route::delete('/users/{id}', [InternalUserController::class, 'destroyWorker']);
    Route::get('/stats/clients', [InternalUserController::class, 'clientStats']);
});
