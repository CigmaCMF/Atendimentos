<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EntityLookupController;
use App\Http\Controllers\PublicRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']))
    ->name('api.health');

Route::get('/public/availability', [PublicRequestController::class, 'availability'])
    ->name('api.public.availability');
Route::post('/public/requests', [PublicRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('api.public.requests.store');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/entities/search', EntityLookupController::class)
        ->middleware('throttle:30,1')
        ->name('api.entities.search');
    Route::get('/app/bootstrap', [ApplicationController::class, 'bootstrap']);
    Route::get('/app/revision', [ApplicationController::class, 'revision']);
    Route::patch('/app/settings', [ApplicationController::class, 'configure']);
    Route::get('/app/resources/{resource}', [ApplicationController::class, 'resource']);
    Route::post('/app/resources/{resource}', [ApplicationController::class, 'mutate']);
    Route::get('/app/statistics', [ApplicationController::class, 'statistics']);
    Route::get('/app/export', [ApplicationController::class, 'export']);
    Route::post('/app/import', [ApplicationController::class, 'import'])->middleware('throttle:5,1');
    Route::get('/agenda', [AgendaController::class, 'index']);
    Route::post('/agenda/transactions', [AgendaController::class, 'transaction']);
    Route::get('/agenda/{key}', [AgendaController::class, 'show']);
    Route::post('/agenda/{key}/lock', [AgendaController::class, 'lock']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store']);
    Route::get('/documents/{id}', [DocumentController::class, 'show']);
    Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);
});
