<?php

use App\Http\Controllers\Refactored\RefactoredAdminController;
use App\Http\Controllers\Refactored\SecureWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas da Arquitetura Refatorada (10/10)
|--------------------------------------------------------------------------
|
| Rotas para a nova arquitetura refatorada que resolve todos os problemas
| identificados na análise inicial.
|
*/

// Grupo de rotas administrativas refatoradas
Route::middleware(['auth', 'verified', 'tenant-access'])->prefix('admin/refactored')->group(function () {
    
    // WhatsApp Management (Nova Arquitetura)
    Route::prefix('whatsapp')->name('admin.refactored.whatsapp.')->group(function () {
        
        // Página principal
        Route::get('/', [RefactoredAdminController::class, 'whatsapp'])
            ->name('index');
        
        // Inicialização da instância
        Route::post('/initialize', [RefactoredAdminController::class, 'initializeWhatsApp'])
            ->name('initialize');
        
        // Geração de QR Code
        Route::post('/qr-code', [RefactoredAdminController::class, 'generateQRCode'])
            ->name('qr-code');
        
        // Polling para QR Code (AJAX)
        Route::get('/qr-code/polling', [RefactoredAdminController::class, 'getQRCodePolling'])
            ->name('qr-code.polling');
        
        // Verificação de status (AJAX)
        Route::get('/status', [RefactoredAdminController::class, 'checkConnectionStatus'])
            ->name('status');
        
        // Desconexão
        Route::post('/disconnect', [RefactoredAdminController::class, 'disconnectWhatsApp'])
            ->name('disconnect');
        
        // Envio de mensagem de teste
        Route::post('/test-message', [RefactoredAdminController::class, 'sendTestMessage'])
            ->name('test-message');
        
        // Limpeza de cache
        Route::post('/clear-cache', [RefactoredAdminController::class, 'clearCache'])
            ->name('clear-cache');
    });
});

// Webhooks seguros (sem autenticação, mas com validação rigorosa)
Route::prefix('webhooks/refactored')->name('webhooks.refactored.')->group(function () {
    
    // Webhook da Evolution API (com validação de segurança)
    Route::post('/evolution-api/{instance}', [SecureWebhookController::class, 'evolutionApi'])
        ->middleware('throttle:100,1') // Rate limiting: 100 requests por minuto
        ->name('evolution-api');
    
    // Health check para webhooks
    Route::get('/health', [SecureWebhookController::class, 'healthCheck'])
        ->name('health');
});

// Rotas de migração e manutenção (apenas em desenvolvimento)
if (app()->environment(['local', 'development'])) {
    Route::middleware(['auth', 'verified'])->prefix('admin/refactored/maintenance')->group(function () {
        
        // Executar migration de refatoração
        Route::post('/migrate', function () {
            try {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--path' => 'database/migrations/2025_01_08_120000_remove_whatsapp_instance_name_violating_guide.php'
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Migration executada com sucesso!',
                    'output' => \Illuminate\Support\Facades\Artisan::output()
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao executar migration: ' . $e->getMessage()
                ]);
            }
        })->name('admin.refactored.maintenance.migrate');
        
        // Limpar cache completo
        Route::post('/clear-all-cache', function () {
            try {
                \Illuminate\Support\Facades\Artisan::call('cache:clear');
                \Illuminate\Support\Facades\Artisan::call('config:clear');
                \Illuminate\Support\Facades\Artisan::call('route:clear');
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                
                return response()->json([
                    'success' => true,
                    'message' => 'Todo cache limpo com sucesso!'
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao limpar cache: ' . $e->getMessage()
                ]);
            }
        })->name('admin.refactored.maintenance.clear-cache');
        
        // Testar nova arquitetura
        Route::get('/test-architecture', function () {
            try {
                $team = auth()->user()->currentTeam;
                
                // Testa ConfigurationManager
                $configManager = app(\App\Services\Refactored\ConfigurationManager::class);
                $instanceName = $configManager->getInstanceName($team);
                
                // Testa EvolutionApiClient
                $apiClient = app(\App\Services\Refactored\Contracts\ApiClientInterface::class);
                $connectionTest = $apiClient->testConnection();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Arquitetura refatorada funcionando!',
                    'tests' => [
                        'config_manager' => 'OK',
                        'instance_name' => $instanceName,
                        'api_client' => 'OK',
                        'connection_test' => $connectionTest ? 'CONNECTED' : 'DISCONNECTED',
                        'team_id' => $team->id,
                        'team_name' => $team->name
                    ]
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro na arquitetura: ' . $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        })->name('admin.refactored.maintenance.test');
    });
}