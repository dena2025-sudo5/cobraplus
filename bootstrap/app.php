<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;

// Configurar sessão PHP para compatibilidade com Laravel (8 horas)
if (!str_contains(php_sapi_name(), 'cli')) {
    @ini_set('session.gc_maxlifetime', '28800');
    @ini_set('session.gc_probability', '1');
    @ini_set('session.gc_divisor', '1000');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/super-admin.php'));
            
            Route::middleware('web')
                ->group(base_path('routes/refactored.php'));
        },
    )
    ->withSchedule(function (Schedule $schedule): void {
        // 📩 NOTIFICAÇÕES WHATSAPP AUTOMÁTICAS - Executar a cada 5 minutos
        // Se NOTIFICATION_QUEUE_ENABLED=true, usa modo fila (async)
        // Caso contrário, usa modo síncrono (compatibilidade)
        $queueMode = env('NOTIFICATION_QUEUE_ENABLED', false);
        
        $command = $queueMode 
            ? 'notifications:process-rules --queue' 
            : 'notifications:process-rules';
            
        $schedule->command($command)
                 ->everyFiveMinutes()
                 ->withoutOverlapping()
                 ->runInBackground()
                 ->appendOutputTo(storage_path('logs/notifications.log'));

        // 📢 CAMPANHAS AUTOMÁTICAS - Executar a cada hora
        $schedule->command('campaigns:process')
                 ->hourly()
                 ->withoutOverlapping()
                 ->runInBackground()
                 ->appendOutputTo(storage_path('logs/campaigns.log'));

        // 📊 VERIFICAR LIMITES DE USO - A cada hora
        $schedule->job(new \App\Jobs\CheckUsageLimits)
                 ->hourly()
                 ->withoutOverlapping();

        // ⏰ VERIFICAR EXPIRAÇÃO DE ASSINATURAS - Diariamente às 9h
        $schedule->job(new \App\Jobs\CheckSubscriptionExpiry)
                 ->dailyAt('09:00')
                 ->withoutOverlapping();
    })
    ->withProviders([
        \App\Providers\RefactoredServicesProvider::class,
        \App\Providers\EventServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // Adicionar TrustProxies no início para lidar com proxies do Replit
        $middleware->web(prepend: [
            \App\Http\Middleware\TrustProxies::class,
            \App\Http\Middleware\SetTenantContext::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\CookieConsentMiddleware::class,
            \App\Http\Middleware\ExtendSessionLifetime::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\HandleInertiaPageMeta::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(append: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->alias([
            'super-admin' => \App\Http\Middleware\SuperAdminMiddleware::class,
            'tenant-access' => \App\Http\Middleware\TenantAccessMiddleware::class,
            'filter-whatsapp-config' => \App\Http\Middleware\FilterWhatsAppConfigMiddleware::class,
            'check.plan.limit' => \App\Http\Middleware\CheckPlanLimits::class,
            'account.verified' => \App\Http\Middleware\EnsureAccountVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
