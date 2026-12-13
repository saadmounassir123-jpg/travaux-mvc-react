<?php

use App\Http\Controllers\Api\AdController;
use App\Http\Controllers\Api\InternalReservationController;
use App\Http\Controllers\Api\PlanningController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

// Fichiers publicités uploadés
Route::get('/uploads/{filename}', [AdController::class, 'serveUpload']);

// Réservations (client & admin)
Route::middleware('gateway.user:client,admin')->group(function (): void {
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show']);
    Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
});

Route::middleware('gateway.user:client')->group(function (): void {
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::put('/reservations/{id}', [ReservationController::class, 'update']);
});

Route::middleware('gateway.user:admin')->group(function (): void {
    Route::post('/reservations/{id}/accept', [ReservationController::class, 'accept']);
    Route::post('/reservations/{id}/refuse', [ReservationController::class, 'refuse']);
    Route::post('/reservations/{id}/payment', [ReservationController::class, 'payment']);
    Route::post('/reservations/{id}/assign', [ReservationController::class, 'assign']);

    Route::get('/planning', [PlanningController::class, 'adminIndex']);

    Route::get('/ads', [AdController::class, 'index']);
    Route::post('/ads', [AdController::class, 'store']);
    Route::put('/ads/{id}/toggle', [AdController::class, 'toggle']);
    Route::delete('/ads/{id}', [AdController::class, 'destroy']);
});

// Planning & missions ouvrier
Route::middleware('gateway.user:ouvrier')->group(function (): void {
    Route::get('/worker/planning', [PlanningController::class, 'workerIndex']);
    Route::post('/assignments/{id}/start', [PlanningController::class, 'startMission']);
    Route::post('/assignments/{id}/finish', [PlanningController::class, 'finishMission']);
});

// Routes internes inter-services
Route::prefix('internal')->middleware('internal')->group(function (): void {
    Route::get('/workers/{id}/has-active-assignments', [InternalReservationController::class, 'hasActiveAssignments']);
    Route::get('/trades/{id}/has-reservations', [InternalReservationController::class, 'hasReservationsForTrade']);
    Route::get('/assignments/busy-workers', [InternalReservationController::class, 'busyWorkers']);
    Route::post('/assignments/mark-for-absence', [InternalReservationController::class, 'markForAbsence']);
    Route::post('/assignments/statuses', [InternalReservationController::class, 'assignmentsStatuses']);
    Route::post('/assignments/{id}/replace', [InternalReservationController::class, 'replaceAssignment']);
    Route::get('/stats/home', [InternalReservationController::class, 'homeStats']);
    Route::get('/stats/admin', [InternalReservationController::class, 'adminStats']);
});
