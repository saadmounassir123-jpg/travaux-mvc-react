<?php

use App\Http\Controllers\Api\AbsenceController;
use App\Http\Controllers\Api\InternalWorkerController;
use App\Http\Controllers\Api\SalaryController;
use App\Http\Controllers\Api\TradeController;
use App\Http\Controllers\Api\WorkerController;
use Illuminate\Support\Facades\Route;

// Public : liste des métiers
Route::get('/trades', [TradeController::class, 'index']);

// Admin : métiers, ouvriers, absences, salaires
Route::middleware('gateway.user:admin')->group(function (): void {
    Route::post('/trades', [TradeController::class, 'store']);
    Route::put('/trades/{id}', [TradeController::class, 'update']);
    Route::delete('/trades/{id}', [TradeController::class, 'destroy']);

    Route::get('/workers', [WorkerController::class, 'index']);
    Route::get('/workers/{id}', [WorkerController::class, 'show']);
    Route::post('/workers', [WorkerController::class, 'store']);
    Route::put('/workers/{id}', [WorkerController::class, 'update']);
    Route::delete('/workers/{id}', [WorkerController::class, 'destroy']);

    Route::get('/absences', [AbsenceController::class, 'adminIndex']);
    Route::post('/absences/{id}/validate', [AbsenceController::class, 'validateAbsence']);
    Route::post('/absences/{id}/refuse', [AbsenceController::class, 'refuseAbsence']);
    Route::post('/absences/{id}/replace', [AbsenceController::class, 'replace']);

    Route::get('/salaries', [SalaryController::class, 'adminIndex']);
    Route::post('/salaries/generate', [SalaryController::class, 'generate']);
    Route::post('/salaries/{id}/pay', [SalaryController::class, 'markPaid']);
});

// Ouvrier : absences et salaires personnels
Route::middleware('gateway.user:ouvrier')->prefix('worker')->group(function (): void {
    Route::get('/absences', [AbsenceController::class, 'workerIndex']);
    Route::post('/absences', [AbsenceController::class, 'workerStore']);
    Route::get('/salaries', [SalaryController::class, 'workerIndex']);
});

// Routes internes inter-services
Route::prefix('internal')->middleware('internal')->group(function (): void {
    Route::get('/trades/{id}', [InternalWorkerController::class, 'showTrade']);
    Route::post('/trades/batch', [InternalWorkerController::class, 'tradesBatch']);
    Route::get('/workers/available', [InternalWorkerController::class, 'available']);
    Route::get('/workers/by-user/{userId}', [InternalWorkerController::class, 'byUser']);
    Route::get('/workers/{id}', [InternalWorkerController::class, 'showWorker']);
    Route::post('/workers/batch', [InternalWorkerController::class, 'workersBatch']);
    Route::get('/absences/check', [InternalWorkerController::class, 'checkAbsence']);
    Route::get('/stats/home', [InternalWorkerController::class, 'homeStats']);
    Route::get('/stats/admin', [InternalWorkerController::class, 'adminStats']);
});
