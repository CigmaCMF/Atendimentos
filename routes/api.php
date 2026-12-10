<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ApiDocumentationController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\ClientSessionController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmailPresentationController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\EntityLookupController;
use App\Http\Controllers\GuiaoCidadaoController;
use App\Http\Controllers\McpArtisanController;
use App\Http\Controllers\PublicRequestController;
use App\Http\Controllers\RequestNotificationController;
use App\Http\Controllers\RequestSearchController;
use App\Http\Controllers\SmsSubscriptionController;
use App\Http\Controllers\SmsTemplateController;
use App\Http\Controllers\SmsWebhookController;
use App\Http\Middleware\AuthenticateMcpArtisan;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']))
    ->name('api.health');

Route::post('/mcp/artisan', McpArtisanController::class)->middleware(AuthenticateMcpArtisan::class)->name('api.mcp.artisan');
Route::post('/auth/token', [ClientSessionController::class, 'store'])->middleware('throttle:10,1');
Route::get('/docs', [ApiDocumentationController::class, 'show'])->name('api.docs');
Route::middleware(['auth:sanctum', 'active', 'api.ability:app:access'])->group(function () {
    Route::get('/auth/session', [ClientSessionController::class, 'show']);
    Route::delete('/auth/session', [ClientSessionController::class, 'destroy']);
});
Route::middleware(['auth:sanctum', 'active', 'api.ability:inspection:read', 'throttle:60,1'])->prefix('inspection')->group(function () {
    Route::get('/agenda', [AgendaController::class, 'index']);
    Route::get('/statistics', [ApplicationController::class, 'statistics']);
    Route::get('/schema', [ApiDocumentationController::class, 'schema']);
});

Route::post('/webhooks/sms', SmsWebhookController::class)->middleware('throttle:120,1')->name('api.sms.webhook');

/* Guião de Apoio ao Cidadão: versão atual e gravação (validada com a palavra-passe de edição do guião) */
Route::get('/guiao-cidadao/versao', [GuiaoCidadaoController::class, 'version'])->middleware('throttle:60,1');
Route::post('/guiao-cidadao', [GuiaoCidadaoController::class, 'store'])->middleware('throttle:10,1');

Route::get('/public/availability', [PublicRequestController::class, 'availability'])
    ->name('api.public.availability');
Route::post('/public/requests', [PublicRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('api.public.requests.store');

Route::middleware(['auth:sanctum', 'active', 'api.ability:app:access'])->group(function () {
    Route::post('/entities/search', EntityLookupController::class)
        ->middleware('throttle:30,1')
        ->name('api.entities.search');
    Route::post('/pedidos/search', [RequestSearchController::class, 'search']);
    Route::get('/agenda/{key}/notifications/preview', [RequestNotificationController::class, 'preview']);
    Route::get('/agenda/{key}/notifications', [RequestNotificationController::class, 'index']);
    Route::post('/agenda/{key}/notifications', [RequestNotificationController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/app/sms-templates', [SmsTemplateController::class, 'index']);
    Route::post('/app/sms-templates', [SmsTemplateController::class, 'store'])->middleware('throttle:20,1');
    Route::patch('/app/sms-templates/{template}', [SmsTemplateController::class, 'update'])->middleware('throttle:20,1');
    Route::delete('/app/sms-templates/{template}', [SmsTemplateController::class, 'destroy'])->middleware('throttle:20,1');
    Route::get('/app/email-presentation', [EmailPresentationController::class, 'index']);
    Route::patch('/app/email-presentation', [EmailPresentationController::class, 'update'])->middleware('throttle:20,1');
    Route::post('/app/email-presentation/preview', [EmailPresentationController::class, 'preview'])->middleware('throttle:30,1');
    Route::post('/app/email-presentation/test', [EmailPresentationController::class, 'testSend'])->middleware('throttle:5,1');
    Route::post('/app/email-signatures', [EmailPresentationController::class, 'saveSignature'])->middleware('throttle:20,1');
    Route::patch('/app/email-signatures/{signature}', [EmailPresentationController::class, 'saveSignature'])->middleware('throttle:20,1');
    Route::delete('/app/email-signatures/{signature}', [EmailPresentationController::class, 'destroySignature'])->middleware('throttle:20,1');
    Route::post('/app/email-templates', [EmailTemplateController::class, 'store'])->middleware('throttle:20,1');
    Route::delete('/app/email-templates/{template}', [EmailTemplateController::class, 'destroy'])->middleware('throttle:20,1');
    Route::get('/app/email-templates', [EmailTemplateController::class, 'index']);
    Route::post('/app/email-templates/preview', [EmailTemplateController::class, 'templatePreview'])->middleware('throttle:30,1');
    Route::post('/app/email-templates/{template}/test', [EmailTemplateController::class, 'testSend'])->middleware('throttle:5,1');
    Route::patch('/app/email-templates/{template}', [EmailTemplateController::class, 'update'])->middleware('throttle:20,1');
    Route::post('/agenda/{key}/notifications/email-preview', [EmailTemplateController::class, 'preview'])->middleware('throttle:30,1');
    Route::get('/app/sms/subscription', [SmsSubscriptionController::class, 'show']);
    Route::post('/app/sms/subscription', [SmsSubscriptionController::class, 'update'])->middleware('throttle:5,1');
    Route::get('/app/bootstrap', [ApplicationController::class, 'bootstrap']);
    Route::get('/app/campaigns', [CampaignController::class, 'index']);
    Route::post('/app/campaigns', [CampaignController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/app/campaigns/{id}', [CampaignController::class, 'update'])->middleware('throttle:20,1');
    Route::delete('/app/campaigns/{id}', [CampaignController::class, 'destroy'])->middleware('throttle:20,1');
    Route::get('/app/campaigns/{id}/image', [CampaignController::class, 'image']);
    Route::get('/app/revision', [ApplicationController::class, 'revision']);
    Route::patch('/app/settings', [ApplicationController::class, 'configure']);
    Route::post('/app/waste-types', [ApplicationController::class, 'wasteType']);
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
