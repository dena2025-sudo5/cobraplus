<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\TutorialController;
use App\Http\Controllers\Admin\MyPlanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'tenant-access'])->prefix('admin')->name('admin.')->group(function () {
    
    // Gestão de Permissões
    Route::get('/permissions', [AdminController::class, 'permissions'])->name('permissions');
    Route::put('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');
    
    // Configurações do Sistema
    Route::get('/configurations', [AdminController::class, 'configurations'])->name('configurations');
    Route::put('/configurations', [AdminController::class, 'updateConfigurations'])
        ->middleware('filter-whatsapp-config')
        ->name('configurations.update');
    
    // Teste de Email
    Route::post('/email/test-connection', [AdminController::class, 'testEmailConnection'])->name('email.test-connection');
    Route::post('/email/send-test', [AdminController::class, 'sendTestEmail'])->name('email.send-test');
    
    // Teste de Mercado Pago
    Route::post('/mercado-pago/test', [AdminController::class, 'testMercadoPagoConnection'])->name('mercado-pago.test');
    
    // Upload de Imagens Globais (SEO - apenas Super Admin)
    Route::post('/configurations/upload-global', [AdminController::class, 'uploadGlobalImage'])->name('configurations.upload-global');
    
    // Limpeza de Cache (apenas Super Admin)
    Route::post('/cache/clear/{type}', [AdminController::class, 'clearCache'])->name('cache.clear');
    
    // Planos e Assinaturas
    Route::get('/plans', [AdminController::class, 'plans'])->name('plans');
    Route::get('/plans/create', [AdminController::class, 'createPlan'])->name('plans.create');
    Route::post('/plans', [AdminController::class, 'storePlan'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [AdminController::class, 'editPlan'])->name('plans.edit');
    Route::put('/plans/{plan}', [AdminController::class, 'updatePlan'])->name('plans.update');
    Route::delete('/plans/{plan}', [AdminController::class, 'destroyPlan'])->name('plans.destroy');
    Route::post('/plans/{plan}/toggle-status', [AdminController::class, 'togglePlanStatus'])->name('plans.toggle-status');
    
    // Gestão de Usuários
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/verify', [AdminController::class, 'verifyUser'])->name('users.verify');
    
    // Gestão de Usuários SaaS (Tenants)
    Route::get('/saas-users', [AdminController::class, 'saasUsers'])->name('saas-users');
    Route::get('/saas-users/{user}', [AdminController::class, 'showSaasUser'])->name('saas-users.show');
    Route::post('/saas-users/{user}/toggle-status', [AdminController::class, 'toggleSaasUserStatus'])->name('saas-users.toggle-status');
    Route::delete('/saas-users/{user}', [AdminController::class, 'deleteSaasUser'])->name('saas-users.delete');
    
    // WhatsApp API - Nova Arquitetura Refatorada (usando RefactoredAdminController)
    Route::get('/whatsapp', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'whatsapp'])->name('whatsapp');
    Route::get('/whatsapp/test', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'whatsapp'])->name('whatsapp.test.get'); // Redireciona para página principal
    Route::post('/whatsapp/test', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'testWhatsAppConnection'])->name('whatsapp.test');
    Route::post('/whatsapp/initialize', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'initializeWhatsApp'])->name('whatsapp.initialize');
    Route::get('/whatsapp/qr', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'whatsapp'])->name('whatsapp.qr.get'); // Redireciona para página principal
    Route::post('/whatsapp/qr', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'generateQRCode'])->name('whatsapp.qr');
    Route::get('/whatsapp/qr-polling', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'getQRCodePolling'])->name('whatsapp.qr-polling');
    Route::post('/whatsapp/disconnect', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'disconnectWhatsApp'])->name('whatsapp.disconnect');
    
    // Endpoint para verificação contínua de status (a cada 30 segundos conforme guia)
    Route::get('/whatsapp/status', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'checkConnectionStatus'])->name('whatsapp.status');
    
    // 🧪 ENDPOINTS DE TESTE DE MENSAGENS WHATSAPP
    Route::post('/whatsapp/test-message', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'sendTestMessage'])->name('whatsapp.test-message');
    Route::post('/whatsapp/test-file', [\App\Http\Controllers\Refactored\RefactoredAdminController::class, 'sendTestFile'])->name('whatsapp.test-file');
    
    // DEBUG: Removido - não necessário na nova arquitetura 10/10
    // Route::get('/whatsapp/debug', [AdminController::class, 'debugWhatsApp'])->name('whatsapp.debug'); // ❌ REMOVIDO
    
    // Gestão de Tutoriais (Admin)
    Route::resource('tutorials', TutorialController::class);
    Route::post('/tutorials/update-order', [TutorialController::class, 'updateOrder'])->name('tutorials.update-order');
    
    // Meu Plano (Para Tenants)
    Route::get('/my-plan', [MyPlanController::class, 'index'])->name('my-plan');
    Route::post('/my-plan/upgrade', [MyPlanController::class, 'requestUpgrade'])->name('my-plan.upgrade');
    Route::post('/my-plan/downgrade', [MyPlanController::class, 'requestDowngrade'])->name('my-plan.downgrade');
    Route::get('/my-plan/history', [MyPlanController::class, 'history'])->name('my-plan.history');
    
    // Debug Logging
    Route::post('/debug/log', [\App\Http\Controllers\DebugLogController::class, 'logFrontend'])->name('debug.log');
    
});