<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Services\Financial\AutomaticReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendFinancialReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'financial:send-reminders 
                            {--team-id= : ID da equipe específica para enviar lembretes}
                            {--all : Enviar lembretes para todas as equipes ativas}
                            {--dry-run : Simular envio sem realmente enviar mensagens}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enviar lembretes automáticos via WhatsApp para contas a receber vencidas e próximas do vencimento';

    protected AutomaticReminderService $reminderService;

    public function __construct(AutomaticReminderService $reminderService)
    {
        parent::__construct();
        $this->reminderService = $reminderService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🤖 Iniciando envio automático de lembretes financeiros via WhatsApp...');
        $this->newLine();
        
        try {
            $teamId = $this->option('team-id');
            $all = $this->option('all');
            $dryRun = $this->option('dry-run');

            if ($dryRun) {
                $this->warn('⚠️  MODO DRY-RUN: Nenhuma mensagem será enviada de verdade');
                $this->newLine();
            }

            if (!$teamId && !$all) {
                $this->error('❌ Você precisa especificar --team-id=ID ou --all');
                $this->newLine();
                $this->info('Exemplos de uso:');
                $this->info('  php artisan financial:send-reminders --team-id=1');
                $this->info('  php artisan financial:send-reminders --all');
                $this->info('  php artisan financial:send-reminders --team-id=1 --dry-run');
                $this->newLine();
                
                return Command::FAILURE;
            }

            if ($teamId && $all) {
                $this->error('❌ Você não pode usar --team-id e --all ao mesmo tempo');
                return Command::FAILURE;
            }

            $teams = [];

            if ($teamId) {
                $team = Team::find($teamId);
                
                if (!$team) {
                    $this->error("❌ Equipe com ID {$teamId} não encontrada");
                    return Command::FAILURE;
                }
                
                $teams = [$team];
                $this->info("📋 Processando equipe: {$team->name} (ID: {$team->id})");
            } else {
                $teams = Team::whereNotNull('id')->get();
                $this->info("📋 Processando {$teams->count()} equipe(s)");
            }

            $this->newLine();

            if ($dryRun) {
                $this->warn('🔍 Modo DRY-RUN ativado - apenas simulação');
                foreach ($teams as $team) {
                    $this->line("  - Equipe: {$team->name} (ID: {$team->id})");
                }
                $this->newLine();
                $this->info('✅ Simulação concluída');
                return Command::SUCCESS;
            }

            $totalSentGlobal = 0;
            $totalErrorsGlobal = 0;
            $successfulTeams = 0;
            $failedTeams = 0;

            foreach ($teams as $team) {
                $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
                $this->info("🏢 Equipe: {$team->name} (ID: {$team->id})");
                $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");

                $result = $this->reminderService->executarParaEquipe($team);

                if ($result['success']) {
                    $totalSent = $result['total_sent'];
                    $errorsCount = count($result['errors']);
                    
                    $this->info("✅ Processamento concluído");
                    $this->line("   📱 Mensagens enviadas: {$totalSent}");
                    
                    if ($errorsCount > 0) {
                        $this->warn("   ⚠️  Erros encontrados: {$errorsCount}");
                        foreach ($result['errors'] as $error) {
                            $this->line("      • {$error}");
                        }
                    }
                    
                    $totalSentGlobal += $totalSent;
                    $totalErrorsGlobal += $errorsCount;
                    $successfulTeams++;

                    Log::info('✅ Comando financial:send-reminders executado com sucesso', [
                        'team_id' => $team->id,
                        'team_name' => $team->name,
                        'total_sent' => $totalSent,
                        'errors_count' => $errorsCount,
                        'executed_at' => now()->toDateTimeString()
                    ]);
                } else {
                    $this->error("❌ Falha no processamento: {$result['message']}");
                    
                    if (!empty($result['errors'])) {
                        foreach ($result['errors'] as $error) {
                            $this->line("   • {$error}");
                        }
                    }
                    
                    if (isset($result['action_required'])) {
                        $this->warn("   ⚠️  Ação necessária: {$result['action_required']}");
                    }
                    
                    $failedTeams++;
                    $totalErrorsGlobal += count($result['errors']);

                    Log::error('❌ Erro no comando financial:send-reminders', [
                        'team_id' => $team->id,
                        'team_name' => $team->name,
                        'error' => $result['message'],
                        'executed_at' => now()->toDateTimeString()
                    ]);
                }

                $this->newLine();
            }

            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->info("📊 RESUMO FINAL");
            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->line("🏢 Equipes processadas: " . count($teams));
            $this->line("✅ Equipes com sucesso: {$successfulTeams}");
            
            if ($failedTeams > 0) {
                $this->line("❌ Equipes com falha: {$failedTeams}");
            }
            
            $this->line("📱 Total de mensagens enviadas: {$totalSentGlobal}");
            
            if ($totalErrorsGlobal > 0) {
                $this->line("⚠️  Total de erros: {$totalErrorsGlobal}");
            }
            
            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->newLine();
            
            Log::info('📊 Resumo final do comando financial:send-reminders', [
                'teams_processed' => count($teams),
                'successful_teams' => $successfulTeams,
                'failed_teams' => $failedTeams,
                'total_sent' => $totalSentGlobal,
                'total_errors' => $totalErrorsGlobal,
                'executed_at' => now()->toDateTimeString()
            ]);

            if ($failedTeams > 0) {
                $this->warn('🏁 Comando finalizado com alguns erros.');
                return Command::FAILURE;
            }

            $this->info('🏁 Comando finalizado com sucesso!');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("❌ Erro crítico: {$e->getMessage()}");
            $this->line("   Arquivo: {$e->getFile()}");
            $this->line("   Linha: {$e->getLine()}");
            
            Log::error('❌ Erro crítico no comando financial:send-reminders', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'executed_at' => now()->toDateTimeString()
            ]);

            return Command::FAILURE;
        }
    }
}
