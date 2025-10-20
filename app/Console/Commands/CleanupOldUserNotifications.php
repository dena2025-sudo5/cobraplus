<?php

namespace App\Console\Commands;

use App\Models\UserNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupOldUserNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:cleanup-old
                            {--days=90 : Número de dias para considerar notificação antiga}
                            {--dismissed-days=30 : Número de dias para deletar notificações dispensadas}
                            {--dry-run : Executar sem deletar (apenas mostrar o que seria deletado)}
                            {--team-id= : Limpar apenas notificações de uma equipe específica}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpar notificações antigas e dispensadas do sistema para manter performance';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dismissedDays = (int) $this->option('dismissed-days');
        $dryRun = $this->option('dry-run');
        $teamId = $this->option('team-id');
        
        $this->info("🧹 Iniciando limpeza de notificações antigas e dispensadas");
        $this->info("📅 Critério 1: Notificações antigas com mais de {$days} dias");
        $this->info("📅 Critério 2: Notificações dispensadas com mais de {$dismissedDays} dias");
        
        if ($dryRun) {
            $this->warn("⚠️  Modo DRY-RUN ativado - nenhuma exclusão será realizada");
        }
        
        try {
            $totalDeleted = 0;
            
            // 1️⃣ LIMPEZA DE NOTIFICAÇÕES ANTIGAS (created_at)
            $this->info("\n1️⃣  Limpando notificações antigas (created_at > {$days} dias)...");
            $cutoffDate = now()->subDays($days);
            
            // Construir query base (sem Global Scope para processar todas as teams)
            $query = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                ->where('created_at', '<', $cutoffDate);
            
            if ($teamId) {
                $query->where('team_id', $teamId);
                $this->info("🎯 Filtrando por Team ID: {$teamId}");
            }
            
            // Contar total de notificações a serem deletadas
            $totalToDelete = $query->count();
            
            if ($totalToDelete === 0) {
                $this->info("✅ Nenhuma notificação antiga encontrada");
            } else {
                // Mostrar estatísticas por team
                $statsByTeam = $query->select('team_id', DB::raw('count(*) as count'))
                    ->groupBy('team_id')
                    ->get();
                
                $this->info("\n📊 Notificações antigas encontradas:");
                $this->table(
                    ['Team ID', 'Quantidade'],
                    $statsByTeam->map(fn($stat) => [$stat->team_id, $stat->count])
                );
                
                $this->info("\n📋 Total a deletar: {$totalToDelete} notificações");
            }
            
            // 2️⃣ VERIFICAR NOTIFICAÇÕES DISPENSADAS (dismissed_at)
            $this->info("\n2️⃣  Verificando notificações dispensadas (dismissed_at > {$dismissedDays} dias)...");
            $dismissedCutoffDate = now()->subDays($dismissedDays);
            
            $dismissedQuery = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                ->whereNotNull('dismissed_at')
                ->where('dismissed_at', '<', $dismissedCutoffDate);
            
            if ($teamId) {
                $dismissedQuery->where('team_id', $teamId);
            }
            
            $totalDismissedToDelete = $dismissedQuery->count();
            
            if ($totalDismissedToDelete > 0) {
                $this->info("📊 Notificações dispensadas antigas encontradas: {$totalDismissedToDelete}");
            } else {
                $this->info("✅ Nenhuma notificação dispensada antiga encontrada");
            }
            
            // Confirmação de exclusão (se não for dry-run e houver itens)
            $totalWouldDelete = $totalToDelete + $totalDismissedToDelete;
            
            if (!$dryRun && $totalWouldDelete > 0) {
                if (!$this->confirm("Deseja realmente deletar {$totalWouldDelete} notificações?", true)) {
                    $this->warn("❌ Operação cancelada pelo usuário");
                    return 0;
                }
            }
            
            // Executar exclusão em transação
            DB::beginTransaction();
            
            try {
                $startTime = microtime(true);
                
                // Deletar em lotes para melhor performance
                $batchSize = 1000;
                $deleted = 0;
                
                // 1️⃣ DELETAR NOTIFICAÇÕES ANTIGAS
                if ($totalToDelete > 0 && !$dryRun) {
                    $this->info("\n🗑️  Deletando notificações antigas...");
                    $progressBar = $this->output->createProgressBar($totalToDelete);
                    
                    while (true) {
                        $batch = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                            ->where('created_at', '<', $cutoffDate);
                        
                        if ($teamId) {
                            $batch->where('team_id', $teamId);
                        }
                        
                        $batchIds = $batch->limit($batchSize)->pluck('id');
                        
                        if ($batchIds->isEmpty()) {
                            break;
                        }
                        
                        $batchDeleted = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                            ->whereIn('id', $batchIds)
                            ->delete();
                        
                        $deleted += $batchDeleted;
                        $progressBar->advance($batchDeleted);
                    }
                    
                    $progressBar->finish();
                    $this->newLine(2);
                    
                    $totalDeleted += $deleted;
                    
                    $this->info("✅ Limpeza 1 concluída: {$deleted} notificações antigas deletadas");
                }
                
                // 2️⃣ DELETAR NOTIFICAÇÕES DISPENSADAS
                if ($totalDismissedToDelete > 0 && !$dryRun) {
                    $this->info("\n🗑️  Deletando notificações dispensadas...");
                    $dismissedProgressBar = $this->output->createProgressBar($totalDismissedToDelete);
                    
                    $deletedDismissed = 0;
                    while (true) {
                        $batch = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                            ->whereNotNull('dismissed_at')
                            ->where('dismissed_at', '<', $dismissedCutoffDate);
                        
                        if ($teamId) {
                            $batch->where('team_id', $teamId);
                        }
                        
                        $batchIds = $batch->limit($batchSize)->pluck('id');
                        
                        if ($batchIds->isEmpty()) {
                            break;
                        }
                        
                        $batchDeleted = UserNotification::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
                            ->whereIn('id', $batchIds)
                            ->delete();
                        
                        $deletedDismissed += $batchDeleted;
                        $dismissedProgressBar->advance($batchDeleted);
                    }
                    
                    $dismissedProgressBar->finish();
                    $this->newLine(2);
                    
                    $totalDeleted += $deletedDismissed;
                    $this->info("✅ Limpeza 2 concluída: {$deletedDismissed} notificações dispensadas deletadas");
                }
                
                $executionTime = round(microtime(true) - $startTime, 2);
                
                DB::commit();
                
                // Relatório final
                if ($dryRun) {
                    $totalWouldDelete = $totalToDelete + $totalDismissedToDelete;
                    $this->warn("\n⚠️  DRY-RUN: Nenhuma exclusão foi realizada");
                    $this->info("📊 Total que seria deletado: {$totalWouldDelete} notificações");
                    $this->info("   - Antigas: {$totalToDelete}");
                    $this->info("   - Dispensadas: {$totalDismissedToDelete}");
                    
                    Log::info('CleanupOldUserNotifications: Dry-run executado', [
                        'action' => 'cleanup_dry_run',
                        'days_threshold' => $days,
                        'dismissed_days_threshold' => $dismissedDays,
                        'cutoff_date' => $cutoffDate->toDateTimeString(),
                        'dismissed_cutoff_date' => $dismissedCutoffDate->toDateTimeString(),
                        'total_old' => $totalToDelete,
                        'total_dismissed' => $totalDismissedToDelete,
                        'team_id' => $teamId,
                        'stats_by_team' => isset($statsByTeam) ? $statsByTeam->toArray() : []
                    ]);
                } else {
                    $this->info("\n✅ Limpeza geral concluída com sucesso!");
                    $this->info("📊 Total deletado: {$totalDeleted} notificações");
                    $this->info("⏱️  Tempo de execução: {$executionTime}s");
                    
                    // Log detalhado de auditoria
                    Log::info('✅ CleanupOldUserNotifications: Limpeza executada com sucesso', [
                        'action' => 'cleanup_old_user_notifications',
                        'days_threshold' => $days,
                        'dismissed_days_threshold' => $dismissedDays,
                        'cutoff_date' => $cutoffDate->toDateTimeString(),
                        'dismissed_cutoff_date' => $dismissedCutoffDate->toDateTimeString(),
                        'total_deleted' => $totalDeleted,
                        'team_id' => $teamId,
                        'execution_time_seconds' => $executionTime,
                        'stats_by_team' => isset($statsByTeam) ? $statsByTeam->toArray() : [],
                        'timestamp' => now()->toDateTimeString()
                    ]);
                }
                
                return 0;
                
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Erro ao executar limpeza: " . $e->getMessage());
            
            Log::error('❌ CleanupOldUserNotifications: Erro na execução', [
                'days_threshold' => $days,
                'team_id' => $teamId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
}
