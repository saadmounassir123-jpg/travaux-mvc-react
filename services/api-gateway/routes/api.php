<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProxyController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/auth/login', [ProxyController::class, 'auth']);
Route::post('/auth/register', [ProxyController::class, 'auth']);
Route::get('/home', [DashboardController::class, 'home']);
Route::get('/trades', [ProxyController::class, 'worker']);
Route::get('/uploads/{filename}', [ProxyController::class, 'reservation']);

// Utilisateur authentifié (tout rôle actif)
Route::middleware('gateway.auth')->group(function (): void {
    Route::post('/auth/logout', [ProxyController::class, 'auth']);
    Route::get('/auth/me', [ProxyController::class, 'auth']);
    Route::put('/profile', [ProxyController::class, 'auth']);
    Route::put('/auth/profile', [ProxyController::class, 'auth']);
});

// Client & Admin : consultation & annulation de réservations
Route::middleware('gateway.auth:client,admin')->group(function (): void {
    Route::get('/reservations', [ProxyController::class, 'reservation']);
    Route::get('/reservations/{id}', [ProxyController::class, 'reservation']);
    Route::post('/reservations/{id}/cancel', [ProxyController::class, 'reservation']);
});

// Client : création & modification de réservations
Route::middleware('gateway.auth:client')->group(function (): void {
    Route::post('/reservations', [ProxyController::class, 'reservation']);
    Route::put('/reservations/{id}', [ProxyController::class, 'reservation']);
});

// Ouvrier : planning, pointage, absences, salaires
Route::middleware('gateway.auth:ouvrier')->group(function (): void {
    Route::get('/worker/planning', [ProxyController::class, 'reservation']);
    Route::post('/assignments/{id}/start', [ProxyController::class, 'reservation']);
    Route::post('/assignments/{id}/finish', [ProxyController::class, 'reservation']);

    Route::get('/worker/absences', [ProxyController::class, 'worker']);
    Route::post('/worker/absences', [ProxyController::class, 'worker']);
    Route::get('/worker/salaries', [ProxyController::class, 'worker']);
});

// Admin : tableau de bord, clients, métiers, ouvriers, réservations, planning, absences, salaires, publicités
Route::middleware('gateway.auth:admin')->group(function (): void {
    Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard']);

    Route::get('/clients', [ProxyController::class, 'auth']);
    Route::put('/clients/{id}/toggle-status', [ProxyController::class, 'auth']);

    Route::post('/trades', [ProxyController::class, 'worker']);
    Route::put('/trades/{id}', [ProxyController::class, 'worker']);
    Route::delete('/trades/{id}', [ProxyController::class, 'worker']);

    Route::get('/workers', [ProxyController::class, 'worker']);
    Route::get('/workers/{id}', [ProxyController::class, 'worker']);
    Route::post('/workers', [ProxyController::class, 'worker']);
    Route::put('/workers/{id}', [ProxyController::class, 'worker']);
    Route::delete('/workers/{id}', [ProxyController::class, 'worker']);

    Route::post('/reservations/{id}/accept', [ProxyController::class, 'reservation']);
    Route::post('/reservations/{id}/refuse', [ProxyController::class, 'reservation']);
    Route::post('/reservations/{id}/payment', [ProxyController::class, 'reservation']);
    Route::post('/reservations/{id}/assign', [ProxyController::class, 'reservation']);

    Route::get('/planning', [ProxyController::class, 'reservation']);

    Route::get('/absences', [ProxyController::class, 'worker']);
    Route::post('/absences/{id}/validate', [ProxyController::class, 'worker']);
    Route::post('/absences/{id}/refuse', [ProxyController::class, 'worker']);
    Route::post('/absences/{id}/replace', [ProxyController::class, 'worker']);

    Route::get('/salaries', [ProxyController::class, 'worker']);
    Route::post('/salaries/generate', [ProxyController::class, 'worker']);
    Route::post('/salaries/{id}/pay', [ProxyController::class, 'worker']);

    Route::get('/ads', [ProxyController::class, 'reservation']);
    Route::post('/ads', [ProxyController::class, 'reservation']);
    Route::put('/ads/{id}/toggle', [ProxyController::class, 'reservation']);
    Route::delete('/ads/{id}', [ProxyController::class, 'reservation']);
});
