<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookNotificationController;

/*
|--------------------------------------------------------------------------
| API Routes - Acesso via Token Desabilitado
|--------------------------------------------------------------------------
| 
| As rotas de API com autenticação via Sanctum foram desabilitadas.
| Apenas webhooks públicos e endpoints específicos permanecem ativos.
|
*/

// Webhook routes (sem middleware de auth para permitir chamadas externas)
Route::prefix('webhooks')->group(function () {
    // Health check
    Route::get('health', [WebhookNotificationController::class, 'healthCheck']);
    
    // Processar notificações via webhook
    Route::post('process-notifications', [WebhookNotificationController::class, 'processNotifications']);
    
    // Status da Evolution API
    Route::post('evolution-api/status', [WebhookNotificationController::class, 'evolutionApiStatus']);
});

// Payment status routes (authenticated)
Route::middleware('auth:sanctum')->prefix('payments')->group(function () {
    Route::get('status', [App\Http\Controllers\Api\PaymentStatusController::class, 'getPaymentStatus']);
    Route::get('expired-pix', [App\Http\Controllers\Api\PaymentStatusController::class, 'getExpiredPixPayments']);
});

// Checkout tracking routes (public for sendBeacon compatibility)
Route::prefix('checkout')->group(function () {
    Route::post('track', [App\Http\Controllers\CheckoutTrackingController::class, 'track'])
        ->middleware(['throttle:100,1']); // 100 requests per minute
    Route::get('analytics', [App\Http\Controllers\CheckoutTrackingController::class, 'analytics'])
        ->middleware(['auth:sanctum']);
});

// API pública para Planos (sem autenticação)
Route::prefix('public')->name('api.public.')->group(function () {
    Route::get('plans', [App\Http\Controllers\Api\PublicPlanController::class, 'index'])->name('plans');
});

// API para Planos - desabilitada temporariamente
// Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('plans')->name('api.plans.')->group(function () {
//     Route::get('/', [PlanController::class, 'index'])->name('index');
//     Route::post('/', [PlanController::class, 'store'])->name('store');
//     Route::get('/{plan}', [PlanController::class, 'show'])->name('show');
//     Route::put('/{plan}', [PlanController::class, 'update'])->name('update');
//     Route::delete('/{plan}', [PlanController::class, 'destroy'])->name('destroy');
// });