<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\CampaignReportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TutorialViewController;
use App\Http\Controllers\SubscriptionPaymentController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\CookieConsentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\AccountsPayableController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\SeoController;

// SEO Routes (públicas)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Incluir rotas administrativas
require __DIR__.'/admin.php';

// Incluir rotas de marketing
require __DIR__.'/marketing.php';

// Rota para webhooks da Evolution API (sem middleware de auth)
Route::post('/webhooks/evolution-api/{instance}', [WebhookController::class, 'evolutionApi'])
    ->name('webhooks.evolution-api');

// Webhook do Mercado Pago (sem middleware de auth, mas com throttling específico)
Route::post('/payment/webhook', [PaymentWebhookController::class, 'handle'])
    ->middleware(['throttle:150,1']) // 150 requests por minuto
    ->withoutMiddleware(['web', 'auth'])
    ->name('payment.webhook');

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

// ========================================
// ROTAS DE VERIFICAÇÃO DE CONTA (WhatsApp + Email)
// ========================================
Route::middleware(['auth'])->prefix('verification')->name('verification.')->group(function () {
    // WhatsApp verification
    Route::get('/whatsapp', [App\Http\Controllers\Auth\VerificationController::class, 'showWhatsApp'])
        ->name('whatsapp.show');
    Route::post('/whatsapp/confirm', [App\Http\Controllers\Auth\VerificationController::class, 'confirmWhatsApp'])
        ->middleware('throttle:10,5') // 10 tentativas de código por 5 minutos
        ->name('whatsapp.confirm');
    Route::post('/whatsapp/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resendWhatsApp'])
        ->name('whatsapp.resend');
    
    // Email verification  
    Route::get('/email', [App\Http\Controllers\Auth\VerificationController::class, 'showEmail'])
        ->name('email.show');
    Route::post('/email/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resendEmail'])
        ->middleware('throttle:3,10') // 3 reenvios email por 10 minutos
        ->name('email.resend');
    
    // Status endpoint for polling
    Route::get('/status', [App\Http\Controllers\Auth\VerificationController::class, 'status'])
        ->middleware('throttle:60,1') // 60 requests de polling por minuto
        ->name('status');
});

// API routes that need session authentication (moved from api.php)
Route::middleware(['auth'])->prefix('api')->group(function () {
    // Email verification status endpoint for frontend polling
    Route::get('/email/verification-status', [VerificationController::class, 'emailVerificationStatus'])
        ->middleware('throttle:60,1') // 60 requests de polling por minuto
        ->name('api.email.verification-status');
});

// Rotas públicas para Termos e Política
Route::get('/terms-of-service', function () {
    return Inertia::render('TermsOfService');
})->name('terms.show');

Route::get('/privacy-policy', function () {
    return Inertia::render('PrivacyPolicy');
})->name('policy.show');

// Rota para aceite de cookie consent (pública)
Route::post('/cookie-consent/accept', [CookieConsentController::class, 'accept'])
    ->middleware(['web', 'throttle:20,1']) // Throttling para evitar spam
    ->name('cookie-consent.accept');



// Rota personalizada para verificação de email com login automático
Route::get('/verify-email/auto/{id}/{hash}', [App\Http\Controllers\EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.auto');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'tenant-access',
    \App\Http\Middleware\EnsureAccountVerified::class, // Middleware de verificação
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Rotas de Clientes
    Route::resource('customers', CustomerController::class)->middleware('check.plan.limit:customers')->only(['store']);
    Route::resource('customers', CustomerController::class)->except(['store']);
    Route::post('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])
        ->name('customers.toggle-status');
    
    // Rotas de Categorias
    Route::resource('categories', CategoryController::class);
    
    // Rotas de Produtos
    Route::resource('products', ProductController::class)->middleware('check.plan.limit:products')->only(['store']);
    Route::resource('products', ProductController::class)->except(['store']);
    
    // Rotas de Fornecedores
    Route::resource('suppliers', SupplierController::class);
    Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])
        ->name('suppliers.toggle-status');
    
    // Redirecionamentos para Contas a Pagar (integradas no módulo financeiro)
    Route::get('accounts-payable', function() {
        return redirect('/financial?type=payable');
    })->name('accounts-payable.index');
    
    Route::get('accounts-payable/create', [FinancialController::class, 'create'])
        ->defaults('type', 'payable')
        ->name('accounts-payable.create');
    
    Route::get('accounts-payable/{id}', function($id) {
        return redirect("/financial/{$id}");
    })->name('accounts-payable.show');
    
    Route::get('accounts-payable/{id}/edit', function($id) {
        return redirect("/financial/{$id}/edit");
    })->name('accounts-payable.edit');
    
    Route::patch('accounts-payable/{financial}/mark-as-paid', [FinancialController::class, 'markAsPaid'])
        ->name('accounts-payable.mark-as-paid');
    Route::patch('accounts-payable/{financial}/cancel', [FinancialController::class, 'cancel'])
        ->name('accounts-payable.cancel');
    
    // Rotas Financeiras (rotas específicas ANTES do resource)
    Route::get('financial/receivables-by-customer', [FinancialController::class, 'receivablesByCustomer'])
        ->name('financial.receivables-by-customer');
    Route::get('financial/customers/{customer}/transactions', [FinancialController::class, 'getCustomerTransactions'])
        ->name('financial.customer.transactions');
    Route::post('financial/{financial}/mark-paid', [FinancialController::class, 'markAsPaid'])
        ->name('financial.mark-paid');
    
    // 📱 ROTAS WHATSAPP PARA MÓDULO FINANCEIRO
    Route::prefix('financial/{financialTransaction}/whatsapp')->group(function () {
            Route::post('/send-message', [\App\Http\Controllers\FinancialWhatsAppController::class, 'sendMessage'])
            ->middleware('check.plan.limit:whatsapp')
            ->name('financial.whatsapp.send-message');
        Route::post('/send-pdf', [\App\Http\Controllers\FinancialWhatsAppController::class, 'sendPDF'])
            ->middleware('check.plan.limit:whatsapp')
            ->name('financial.whatsapp.send-pdf');
        Route::post('/send-image', [\App\Http\Controllers\FinancialWhatsAppController::class, 'sendImage'])
            ->middleware('check.plan.limit:whatsapp')
            ->name('financial.whatsapp.send-image');
    });

    // Rota para templates de mensagem
    Route::get('/financial/whatsapp/templates', [\App\Http\Controllers\FinancialWhatsAppController::class, 'getMessageTemplates'])
        ->name('financial.whatsapp.templates');

    // Rota para envio automático (para usar via cron ou manualmente)
    Route::post('/financial/whatsapp/automatic-reminders', [\App\Http\Controllers\FinancialWhatsAppController::class, 'sendAutomaticReminders'])
        ->middleware('check.plan.limit:whatsapp')
        ->name('financial.whatsapp.automatic-reminders');
    
    // Rota para excluir todas as transações de um cliente
    Route::delete('/financial/customer/{customer}/delete-all', [FinancialController::class, 'deleteAllCustomerTransactions'])
        ->name('financial.customer.delete-all');
    
    // Rota para gerar e baixar PDF de comprovante
    Route::get('financial/{financial}/pdf', [FinancialController::class, 'downloadPdf'])
        ->name('financial.pdf');
    
    Route::resource('financial', FinancialController::class)->middleware('check.plan.limit:transactions')->only(['store']);
    Route::resource('financial', FinancialController::class)->except(['store']);
    Route::patch('financial/{financial}/cancel', [FinancialController::class, 'cancel'])
        ->name('financial.cancel');

    // Rotas de Vendas
    Route::patch('sales/{sale}/complete', [SaleController::class, 'complete'])
        ->name('sales.complete');
    Route::patch('sales/{sale}/cancel', [SaleController::class, 'cancel'])
        ->name('sales.cancel');
    Route::resource('sales', SaleController::class);

    // Rotas de Relatórios
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/financial', [ReportController::class, 'financial'])->name('financial');
        Route::get('/products', [ReportController::class, 'products'])->name('products');
        Route::get('/customers', [ReportController::class, 'customers'])->name('customers');
        
        // Rotas de Exportação
        Route::post('/export/overview', [ReportController::class, 'exportOverview'])->name('export.overview');
        Route::post('/export/sales', [ReportController::class, 'exportSales'])->name('export.sales');
        Route::post('/export/financial', [ReportController::class, 'exportFinancial'])->name('export.financial');
        Route::post('/export/products', [ReportController::class, 'exportProducts'])->name('export.products');
        Route::post('/export/customers', [ReportController::class, 'exportCustomers'])->name('export.customers');
    });

    // Campanhas em massa - DEVE VIR ANTES do resource
    Route::get('campaigns/bulk', [CampaignController::class, 'createBulk'])->name('campaigns.bulk');
    Route::get('campaigns/bulk/create', [CampaignController::class, 'createBulk'])->name('campaigns.bulk.create');
    Route::get('campaigns/customers/search', [CampaignController::class, 'getCustomersForCampaign'])->name('campaigns.customers.search');
    Route::post('campaigns/bulk/execute', [CampaignController::class, 'executeBulkCampaign'])
        ->middleware('check.plan.limit:whatsapp')
        ->name('campaigns.bulk.execute');
    // 🔁 Reenviar campanha: cria nova execução a partir de uma existente
    Route::post('campaigns/executions/{execution}/resend', [CampaignController::class, 'resendExecution'])
        ->name('campaigns.execution.resend');
    Route::get('campaigns/executions/{execution}/status', [CampaignController::class, 'getExecutionStatus'])->name('campaigns.execution.status');
    Route::get('campaigns/executions/{executionId}/status-api', [CampaignController::class, 'getExecutionStatusApi'])->name('campaigns.execution.status-api');
    
    // 🗑️ ROTAS PARA APAGAR EXECUÇÕES (NOVIDADE)
    Route::delete('campaigns/executions/{executionId}', [CampaignController::class, 'deleteExecution'])->name('campaigns.execution.delete');
    Route::delete('campaigns/executions', [CampaignController::class, 'deleteAllExecutions'])->name('campaigns.executions.deleteAll');
    
    // 🗑️ ROTAS PARA APAGAR CAMPANHAS AUTOMATIZADAS (NOVIDADE)
    Route::delete('campaigns/all-campaigns', [CampaignController::class, 'deleteAllCampaigns'])->name('campaigns.deleteAll');
    
    // Rotas de ativação/desativação de campanhas
    Route::post('campaigns/{campaign}/activate', [CampaignController::class, 'activate'])->name('campaigns.activate');
    Route::post('campaigns/{campaign}/deactivate', [CampaignController::class, 'deactivate'])->name('campaigns.deactivate');
    
    // Rotas de Campanhas WhatsApp
    Route::resource('campaigns', CampaignController::class);
    
    // Rotas de Templates
    Route::resource('templates', TemplateController::class);
    Route::post('/templates/{template}/duplicate', [TemplateController::class, 'duplicate'])->name('templates.duplicate');
    Route::post('/templates/preview', [TemplateController::class, 'preview'])->name('templates.preview');
    
    // Rotas de Relatórios de Campanhas
    Route::get('/campaign-reports', [CampaignReportController::class, 'index'])->name('campaign-reports.index');
    Route::get('/campaign-reports/performance', [CampaignReportController::class, 'performance'])->name('campaign-reports.performance');
    Route::get('/campaign-reports/delivery', [CampaignReportController::class, 'delivery'])->name('campaign-reports.delivery');
    Route::get('/campaign-reports/analytics', [CampaignReportController::class, 'analytics'])->name('campaign-reports.analytics');
    
    // Notificações Automáticas
    // ⚠️ IMPORTANTE: Rotas específicas ANTES do Route::resource para evitar conflitos
    Route::get('notifications/reports', [NotificationController::class, 'reports'])->name('notifications.reports');
    Route::post('notifications/{notification}/toggle', [NotificationController::class, 'toggle'])->name('notifications.toggle');
    Route::get('customers/{customer}/notification-history', [NotificationController::class, 'history'])->name('notifications.history');
    Route::post('notifications/execute-rules', [NotificationController::class, 'executeRules'])->name('notifications.execute');
    Route::delete('notifications/{notification}/clear-history', [NotificationController::class, 'clearHistory'])->name('notifications.clearHistory');
    Route::resource('notifications', NotificationController::class);
    
    // 🔔 ROTAS PARA NOTIFICAÇÕES DO USUÁRIO (SININHO)
    Route::get('my-notifications', [NotificationController::class, 'userNotifications'])->name('notifications.user');
    Route::delete('my-notifications/{id}', [NotificationController::class, 'deleteUserNotification'])->name('notifications.user.delete');
    Route::delete('my-notifications', [NotificationController::class, 'deleteAllUserNotifications'])->name('notifications.user.deleteAll');
    
    // 🗑️ ROTAS PARA APAGAR REGRAS DE NOTIFICAÇÃO (NOVIDADE)
    Route::delete('notifications/rules/{ruleId}', [NotificationController::class, 'deleteRule'])->name('notifications.rule.delete');
    Route::delete('notifications/rules', [NotificationController::class, 'deleteAllRules'])->name('notifications.rules.deleteAll');

    // Tutoriais (Usuários)
    Route::prefix('tutorials')->name('tutorials.')->group(function () {
        Route::get('/', [TutorialViewController::class, 'index'])->name('index');
        Route::get('/{tutorial}', [TutorialViewController::class, 'show'])->name('show');
        Route::post('/{tutorial}/progress', [TutorialViewController::class, 'updateProgress'])->name('progress');
        Route::post('/{tutorial}/reaction', [TutorialViewController::class, 'addReaction'])->name('reaction');
        Route::post('/{tutorial}/comment', [TutorialViewController::class, 'addComment'])->name('comment');
    });

    // Rota para Meu Perfil (redireciona para a página de perfil do Jetstream)
    Route::get('/profile', function () {
        return redirect(route('profile.show'));
    })->name('profile');

    // Rotas de Subscription (checkout também precisa de account.verified)
    Route::prefix('subscription')->name('subscription.')->group(function () {
        Route::get('/checkout/{plan}', [SubscriptionPaymentController::class, 'checkout'])
            ->middleware('account.verified')
            ->name('checkout');
        
        // Rotas de pagamento que precisam do middleware web para CSRF
        Route::post('/payment/check-existing-pix', [SubscriptionPaymentController::class, 'checkExistingPix'])
            ->middleware(['account.verified', 'throttle:10,1'])
            ->name('payment.check-existing-pix');
    });

});

// Rotas de Pagamento (fora do tenant-access para evitar CSRF 419)
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified', 'account.verified'])->group(function () {
    Route::prefix('subscription')->name('subscription.')->group(function () {
        Route::post('/payment/credit-card', [SubscriptionPaymentController::class, 'processCardPayment'])
            ->middleware('throttle:5,1')
            ->name('payment.credit-card');
        Route::post('/payment/pix', [SubscriptionPaymentController::class, 'processPixPayment'])
            ->middleware('throttle:3,1')
            ->name('payment.pix');
        Route::get('/payment/{paymentId}/status', [SubscriptionPaymentController::class, 'checkPaymentStatus'])
            ->middleware('throttle:60,1')
            ->name('payment.status');
    });
    
    // Rotas de resultado de pagamento
    Route::get('/payment/success/{payment}', [SubscriptionPaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/error', [SubscriptionPaymentController::class, 'error'])->name('payment.error');
});

// Notification API routes for SPA authentication
Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session')])->prefix('api/notifications')->group(function () {
    Route::get('recent', [NotificationController::class, 'getRecentNotifications']);
    Route::post('{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::get('hourly-activity', [NotificationController::class, 'getHourlyActivity']);
    Route::get('alerts', [NotificationController::class, 'getAlerts']);
    Route::get('system-status', [NotificationController::class, 'getSystemStatus']);
    Route::get('metrics', [NotificationController::class, 'getMetrics']);
});

// Support Ticket Routes (Tenant)
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified', 'account.verified'])->prefix('support')->name('support.')->group(function () {
    Route::get('/', [App\Http\Controllers\SupportTicketController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\SupportTicketController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\SupportTicketController::class, 'store'])->name('store');
    Route::get('/{supportTicket}', [App\Http\Controllers\SupportTicketController::class, 'show'])->name('show');
    Route::patch('/{supportTicket}', [App\Http\Controllers\SupportTicketController::class, 'update'])->name('update');
    Route::post('/{supportTicket}/messages', [App\Http\Controllers\SupportTicketController::class, 'addMessage'])->name('messages.store');
    Route::post('/{supportTicket}/close', [App\Http\Controllers\SupportTicketController::class, 'close'])->name('close');
    Route::post('/{supportTicket}/reopen', [App\Http\Controllers\SupportTicketController::class, 'reopen'])->name('reopen');
});

