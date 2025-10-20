<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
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
                 ->withoutOverlapping()
                 ->runInBackground();

        // ⏰ VERIFICAR EXPIRAÇÃO DE ASSINATURAS - Diariamente às 9h
        $schedule->job(new \App\Jobs\CheckSubscriptionExpiry)
                 ->dailyAt('09:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // 🧹 LIMPEZA AUTOMÁTICA DE NOTIFICAÇÕES ANTIGAS - Semanalmente aos domingos às 3h
        $schedule->command('notifications:cleanup-old --days=90')
                 ->weeklyOn(0, '03:00')
                 ->withoutOverlapping()
                 ->runInBackground()
                 ->appendOutputTo(storage_path('logs/notifications-cleanup.log'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}