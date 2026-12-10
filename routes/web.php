<?php

use App\Http\Controllers\AtendGuiaController;
use App\Http\Controllers\AudienciasController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\GuiaoCidadaoController;
use App\Http\Controllers\ManagementPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* Entrada do portal https://atendimento.funchal.pt/ : acesso às áreas Remoções a Pedido, Audiências, ATEND.guia e Guião (página pública, só com ligações) */
Route::view('/', 'portal')->name('portal');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::get('/audiencias/login', [LoginController::class, 'createAudiencias'])->name('audiencias.login');
Route::get('/atend-guia/login', [LoginController::class, 'createAtendGuia'])->name('atend.guia.login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    /* Remoções a Pedido: https://atendimento.funchal.pt/remocao-pedido */
    Route::prefix('remocao-pedido')->group(function () {
        Route::get('/', ManagementPageController::class)->name('management.create');
        Route::get('/pedidos', ManagementPageController::class)->name('management.requests');
        Route::get('/agenda', ManagementPageController::class)->name('management.agenda');
        Route::get('/estatisticas', ManagementPageController::class)->name('management.statistics');
        Route::get('/precos-regras', ManagementPageController::class)->name('management.information');
        Route::get('/configuracao', ManagementPageController::class)->name('management.settings');
        Route::get('/campanhas', ManagementPageController::class)->name('management.campaigns');
        Route::get('/registos/{key}', ManagementPageController::class)->where('key', '[A-Za-z0-9_-]+')->name('management.record');
    });

    /* Gestão de Audiências / Reunião Pública: página e pasta de dados da equipa no servidor (substitui a pasta partilhada da rede) */
    Route::get('/audiencias', [AudienciasController::class, 'show'])->name('audiencias');
    Route::get('/audiencias/fs', [AudienciasController::class, 'index']);
    Route::get('/audiencias/fs/stat', [AudienciasController::class, 'stat']);
    Route::get('/audiencias/fs/file', [AudienciasController::class, 'read']);
    Route::put('/audiencias/fs/file', [AudienciasController::class, 'write'])->middleware('throttle:600,1');
    Route::post('/audiencias/fs/dir', [AudienciasController::class, 'makeDirectory']);
    Route::delete('/audiencias/fs', [AudienciasController::class, 'destroy'])->middleware('throttle:300,1');
    Route::post('/audiencias/email', [AudienciasController::class, 'sendEmail'])->middleware('throttle:20,1');

    /* ATEND.guia (guia de apoio ao atendimento): página e dados no servidor (substitui a pasta partilhada da rede) */
    Route::get('/atend-guia', [AtendGuiaController::class, 'show'])->name('atend.guia');
    Route::get('/atend-guia/fs', [AtendGuiaController::class, 'index']);
    Route::get('/atend-guia/fs/stat', [AtendGuiaController::class, 'stat']);
    Route::get('/atend-guia/fs/file', [AtendGuiaController::class, 'read']);
    Route::put('/atend-guia/fs/file', [AtendGuiaController::class, 'write'])->middleware('throttle:600,1');
    Route::post('/atend-guia/fs/dir', [AtendGuiaController::class, 'makeDirectory']);
    Route::delete('/atend-guia/fs', [AtendGuiaController::class, 'destroy'])->middleware('throttle:300,1');
    Route::get('/atend-guia/perfis', [AtendGuiaController::class, 'profiles']);
    Route::put('/atend-guia/perfis', [AtendGuiaController::class, 'updateProfiles'])->middleware('throttle:30,1');
});

/* endereços antigos das Remoções a Pedido (favoritos e ligações já guardadas) passam para /remocao-pedido */
Route::get('/{pagina}', function (Request $request, string $pagina) {
    $query = $request->getQueryString();

    return redirect('/remocao-pedido/'.$pagina.($query ? '?'.$query : ''), 301);
})->where('pagina', 'pedidos|agenda|estatisticas|precos-regras|configuracao|campanhas|registos/[A-Za-z0-9_-]+');

Route::get('/pedido', function () {
    return view('public-request');
})->name('public.request.form');

/* Guião de Apoio ao Cidadão (espaço digital da Loja do Munícipe): página HTML autónoma, aberta sem sessão iniciada.
   As alterações feitas no próprio guião (botão Editar) são gravadas no servidor e ficam para todos. */
Route::get('/guiao-cidadao', [GuiaoCidadaoController::class, 'show'])->name('guiao.cidadao');
