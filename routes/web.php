<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ManagementPageController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', ManagementPageController::class)->name('management.create');
    Route::get('/pedidos', ManagementPageController::class)->name('management.requests');
    Route::get('/agenda', ManagementPageController::class)->name('management.agenda');
    Route::get('/estatisticas', ManagementPageController::class)->name('management.statistics');
    Route::get('/precos-regras', ManagementPageController::class)->name('management.information');
    Route::get('/configuracao', ManagementPageController::class)->name('management.settings');
    Route::get('/registos/{key}', ManagementPageController::class)->where('key', '[A-Za-z0-9_-]+')->name('management.record');
});

Route::get('/pedido', function () {
    return view('public-request');
})->name('public.request.form');
