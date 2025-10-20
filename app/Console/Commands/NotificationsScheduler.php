<?php

namespace App\Console\Commands;

use App\Models\NotificationRule;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class NotificationsScheduler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:scheduler 
                            {--time= : Check for specific time (HH:MM format)}
                            {--tolerance=5 : Time tolerance in minutes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verificar e executar notificações agendadas por horário específico (compatível com CRON)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $targetTime = $this->option('time') ?? now()->format('H:i');
        $tolerance = (int) $this->option('tolerance');
        
        $this->info("⏰ Verificando notificações agendadas para: {$targetTime} (±{$tolerance}min)");
        
        try {
            $teamsToProcess = $this->getTeamsWithScheduledNotifications($targetTime, $tolerance);
            
            if ($teamsToProcess->isEmpty()) {
                $this->info('ℹ️  Nenhuma equipe com notificações agendadas para este horário');
                return 0;
            }

            $this->info("🎯 Encontradas {$teamsToProcess->count()} equipes com notificações agendadas");

            $totalProcessed = 0;
            $errors = 0;

            foreach ($teamsToProcess as $team) {
                $this->info("🔄 Processando team: {$team->name} (ID: {$team->id})");
                
                try {
                    // Executar processamento de regras para esta equipe específica
                    $exitCode = Artisan::call('notifications:process-rules', [
                        '--team-id' => $team->id
                    ]);
                    
                    if ($exitCode === 0) {
                        $totalProcessed++;
                        $this->info("✅ Team {$team->id} processada com sucesso");
                    } else {
                        $errors++;
                        $this->error("❌ Erro no processamento da team {$team->id}");
                    }
                    
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("❌ Erro na team {$team->id}: {$e->getMessage()}");
                    
                    Log::error('Erro no processamento agendado de team', [
                        'team_id' => $team->id,
                        'team_name' => $team->name,
                        'target_time' => $targetTime,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info('📊 RESUMO DO AGENDAMENTO:');
            $this->info("   Teams processadas: {$totalProcessed}");
            
            if ($errors > 0) {
                $this->error("   Erros encontrados: {$errors}");
            }

            Log::info('Comando notifications:scheduler executado', [
                'target_time' => $targetTime,
                'tolerance' => $tolerance,
                'teams_found' => $teamsToProcess->count(),
                'teams_processed' => $totalProcessed,
                'errors' => $errors,
                'executed_at' => now()->toDateTimeString()
            ]);

            return $errors > 0 ? 1 : 0;

        } catch (\Exception $e) {
            $this->error("❌ Erro crítico no scheduler: {$e->getMessage()}");
            
            Log::error('Erro crítico no comando notifications:scheduler', [
                'target_time' => $targetTime,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'executed_at' => now()->toDateTimeString()
            ]);

            return 1;
        }
    }

    /**
     * Get teams that have notifications scheduled for specific time
     */
    private function getTeamsWithScheduledNotifications(string $targetTime, int $tolerance)
    {
        // Para este exemplo, vamos considerar que todas as teams ativas
        // podem ter notificações executadas em qualquer horário
        // Em uma implementação mais avançada, você poderia ter uma tabela
        // de configurações de horário por team
        
        $targetDateTime = now()->setTimeFromTimeString($targetTime);
        $minTime = $targetDateTime->copy()->subMinutes($tolerance);
        $maxTime = $targetDateTime->copy()->addMinutes($tolerance);
        
        // Buscar teams que têm regras ativas
        return Team::whereHas('notificationRules', function ($query) {
            $query->where('is_active', true);
        })->get();
    }
}