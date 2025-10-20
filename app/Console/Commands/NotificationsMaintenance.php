<?php

namespace App\Console\Commands;

use App\Models\NotificationHistory;
use App\Models\NotificationRule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class NotificationsMaintenance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:maintenance 
                            {--cleanup-days=30 : Remove logs older than X days}
                            {--update-stats : Update notification statistics}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Realizar manutenção do sistema de notificações (limpeza de logs antigos, estatísticas)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔧 Iniciando manutenção do sistema de notificações...');
        
        $cleanupDays = (int) $this->option('cleanup-days');
        $updateStats = $this->option('update-stats');

        try {
            $actions = 0;

            // Limpeza de histórico antigo
            if ($cleanupDays > 0) {
                $actions++;
                $this->cleanupOldHistory($cleanupDays);
            }

            // Atualização de estatísticas
            if ($updateStats) {
                $actions++;
                $this->updateStatistics();
            }

            if ($actions === 0) {
                $this->info('ℹ️  Nenhuma ação especificada. Use --cleanup-days ou --update-stats');
                return 0;
            }

            $this->info('✅ Manutenção concluída com sucesso!');

            Log::info('Comando notifications:maintenance executado', [
                'cleanup_days' => $cleanupDays,
                'update_stats' => $updateStats,
                'executed_at' => now()->toDateTimeString()
            ]);

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Erro na manutenção: {$e->getMessage()}");
            
            Log::error('Erro no comando notifications:maintenance', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'executed_at' => now()->toDateTimeString()
            ]);

            return 1;
        }
    }

    /**
     * Clean up old notification history
     */
    private function cleanupOldHistory(int $days): void
    {
        $this->info("🧹 Limpando histórico de notificações com mais de {$days} dias...");
        
        $cutoffDate = now()->subDays($days);
        
        $deleted = NotificationHistory::where('sent_at', '<', $cutoffDate)->delete();
        
        $this->info("🗑️  Removidos {$deleted} registros antigos");
        
        Log::info('Limpeza de histórico de notificações', [
            'cutoff_date' => $cutoffDate->toDateString(),
            'deleted_records' => $deleted
        ]);
    }

    /**
     * Update notification statistics
     */
    private function updateStatistics(): void
    {
        $this->info('📊 Atualizando estatísticas de notificações...');
        
        // Estatísticas gerais
        $totalRules = NotificationRule::count();
        $activeRules = NotificationRule::where('is_active', true)->count();
        $totalSent = NotificationHistory::count();
        $sentToday = NotificationHistory::whereDate('sent_at', now())->count();
        $failedToday = NotificationHistory::whereDate('sent_at', now())
            ->where('status', 'failed')->count();

        // Estatísticas por equipe
        $teamStats = NotificationHistory::selectRaw("
                team_id,
                COUNT(*) as total_sent,
                COUNT(CASE WHEN status = 'sent' OR status = 'delivered' THEN 1 END) as successful,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed
            ")
            ->whereDate('sent_at', now())
            ->groupBy('team_id')
            ->get();

        $this->info('📈 ESTATÍSTICAS ATUALIZADAS:');
        $this->info("   Total de regras: {$totalRules}");
        $this->info("   Regras ativas: {$activeRules}");
        $this->info("   Total de mensagens enviadas: {$totalSent}");
        $this->info("   Mensagens hoje: {$sentToday}");
        $this->info("   Falhas hoje: {$failedToday}");

        if ($teamStats->isNotEmpty()) {
            $this->info('📊 ESTATÍSTICAS POR EQUIPE (HOJE):');
            foreach ($teamStats as $stat) {
                $successRate = $stat->total_sent > 0 
                    ? round(($stat->successful / $stat->total_sent) * 100, 1) 
                    : 0;
                
                $this->info("   Team {$stat->team_id}: {$stat->total_sent} enviadas, {$successRate}% sucesso");
            }
        }

        Log::info('Estatísticas de notificações atualizadas', [
            'total_rules' => $totalRules,
            'active_rules' => $activeRules,
            'total_sent' => $totalSent,
            'sent_today' => $sentToday,
            'failed_today' => $failedToday,
            'team_stats' => $teamStats->toArray()
        ]);
    }
}