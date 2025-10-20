<?php

use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Super Admin Routes - Versão Simplificada
|--------------------------------------------------------------------------
|
| Rotas exclusivas para Diego como Super Administrador
| Foco em gerenciamento de tenants e áreas restritas essenciais
|
*/

Route::middleware(['auth', 'super-admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    
    // Dashboard Master - Visão geral do sistema
    Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    
    // Gerenciamento de Tenants - Funcionalidade principal
    Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants.index');
    Route::get('/tenants/create', [SuperAdminController::class, 'createTenant'])->name('tenants.create');
    Route::post('/tenants', [SuperAdminController::class, 'storeTenant'])->name('tenants.store');
    Route::get('/tenants/{user}', [SuperAdminController::class, 'showTenant'])->name('tenants.show');
    Route::patch('/tenants/{user}/toggle-status', [SuperAdminController::class, 'toggleTenantStatus'])->name('tenants.toggle-status');
    Route::patch('/tenants/{user}/change-password', [SuperAdminController::class, 'changePassword'])->name('tenants.change-password');
    Route::post('/tenants/{user}/add-plan', [SuperAdminController::class, 'addPlan'])->name('tenants.add-plan');
    Route::delete('/tenants/{user}', [SuperAdminController::class, 'destroyTenant'])->name('tenants.destroy');
    
    // Usuários Globais - Ver todos os usuários do sistema
    Route::get('/users', [SuperAdminController::class, 'users'])->name('users.index');
    
    // Acesso a Equipes - Impersonation simples
    Route::post('/teams/{team}/access', [SuperAdminController::class, 'accessTeam'])->name('teams.access');
    Route::post('/teams/return', [SuperAdminController::class, 'returnToOriginalTeam'])->name('teams.return');
    
    // Configurações do Sistema - Área restrita
    Route::get('/settings', [SuperAdminController::class, 'systemSettings'])->name('settings.index');
    
    // Relatórios Globais - Área restrita
    Route::get('/reports', [SuperAdminController::class, 'reports'])->name('reports.index');
    
    // Support Tickets Management
    Route::prefix('support')->name('support.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\SuperAdminSupportController::class, 'dashboard'])->name('dashboard');
        Route::get('/tickets', [\App\Http\Controllers\SuperAdminSupportController::class, 'index'])->name('index');
        Route::get('/tickets/{supportTicket}', [\App\Http\Controllers\SuperAdminSupportController::class, 'show'])->name('show');
        Route::post('/tickets/{supportTicket}/assign', [\App\Http\Controllers\SuperAdminSupportController::class, 'assign'])->name('assign');
        Route::post('/tickets/{supportTicket}/status', [\App\Http\Controllers\SuperAdminSupportController::class, 'changeStatus'])->name('status');
        Route::post('/tickets/{supportTicket}/priority', [\App\Http\Controllers\SuperAdminSupportController::class, 'changePriority'])->name('priority');
        Route::post('/tickets/{supportTicket}/messages', [\App\Http\Controllers\SuperAdminSupportController::class, 'addMessage'])->name('messages.store');
        Route::get('/categories', [\App\Http\Controllers\SuperAdminSupportController::class, 'categories'])->name('categories');
    });
    
});