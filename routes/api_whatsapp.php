<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for WhatsApp - AJAX Only
|--------------------------------------------------------------------------
|
| Estas rotas são para requisições AJAX reais (fetch/axios)
| que esperam JSON como resposta
|
*/

Route::middleware(['auth:sanctum'])->group(function () {
    // Rotas AJAX para WhatsApp que retornam JSON
    Route::post('/admin/whatsapp/test-ajax', [AdminController::class, 'testWhatsAppConnectionAjax']);
    Route::post('/admin/whatsapp/qr-ajax', [AdminController::class, 'generateQRCodeAjax']);
    Route::post('/admin/whatsapp/disconnect-ajax', [AdminController::class, 'disconnectWhatsAppAjax']);
});