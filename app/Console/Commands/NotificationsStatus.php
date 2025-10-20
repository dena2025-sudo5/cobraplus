<?php

namespace App\Console\Commands;

use App\Models\NotificationRule;
use App\Models\NotificationHistory;
use App\Models\Team;
use Illuminate\Console\Command;

class NotificationsStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:status 
                            {--team-id= : Show status for specific team only}
                            {--detailed : Show detailed information}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Exibir status atual do sistema de notificações';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $teamId = $this->option('team-id');
        $detailed = $this->option('detailed');
        
        $this->info('📊 STATUS DO SISTEMA DE NOTIFICAÇÕES');
        $this->info('═══════════════════════════════════════');

        try {
            // Estatísticas gerais
            $this->showGeneralStats($teamId);
            
            if ($detailed || $teamId) {
                $this->info('');
                $this->showDetailedStats($teamId);
            }

            $this->info('');
            $this->showRecentActivity($teamId);

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Erro ao buscar status: {$e->getMessage()}");
            return 1;
        }
    }

    /**
     * Show general statistics
     */
    private function showGeneralStats(?string $teamId): void
    {
        $query = NotificationRule::query();
        $historyQuery = NotificationHistory::query();
        
        if ($teamId) {
            $query->where('team_id', $teamId);
            $historyQuery->where('team_id', $teamId);
            $this->info("🎯 Estatísticas para Team ID: {$teamId}");
        } else {
            $this->info('🌐 Estatísticas Globais');
        }

        $totalRules = $query->count();
        $activeRules = $query->where('is_active', true)->count();
        $inactiveRules = $totalRules - $activeRules;

        $totalSent = $historyQuery->count();
        $sentToday = $historyQuery->whereDate('sent_at', now())->count();
        $sentThisWeek = $historyQuery->whereBetween('sent_at', [
            now()->startOfWeek(),
            now()->endOfWeek()
        ])->count();

        $successful = $historyQuery->whereIn('status', ['sent', 'delivered', 'read'])->count();
        $failed = $historyQuery->where('status', 'failed')->count();
        
        $successRate = $totalSent > 0 ? round(($successful / $totalSent) * 100, 1) : 0;

        $this->table(['Métrica', 'Valor'], [
            ['Regras Totais', $totalRules],
            ['Regras Ativas', "🟢 {$activeRules}"],
            ['Regras Inativas', "🔴 {$inactiveRules}"],
            ['Mensagens Enviadas (Total)', number_format($totalSent)],
            ['Mensagens Hoje', number_format($sentToday)],
            ['Mensagens Esta Semana', number_format($sentThisWeek)],
            ['Taxa de Sucesso', "{$successRate}%"],
            ['Sucessos', "✅ " . number_format($successful)],
            ['Falhas', "❌ " . number_format($failed)],
        ]);
    }

    /**
     * Show detailed statistics per team
     */
    private function showDetailedStats(?string $teamId): void
    {
        $this->info('📈 DETALHAMENTO POR EQUIPE');
        
        $query = Team::with(['notificationRules', 'notificationHistories']);
        
        if ($teamId) {
            $query->where('id', $teamId);
        }

        $teams = $query->get();
        
        $tableData = [];
        
        foreach ($teams as $team) {
            $activeRules = $team->notificationRules->where('is_active', true)->count();
            $totalSent = $team->notificationHistories->count();
            $sentToday = $team->notificationHistories->where('sent_at', '>=', now()->startOfDay())->count();
            $successful = $team->notificationHistories->whereIn('status', ['sent', 'delivered', 'read'])->count();
            $successRate = $totalSent > 0 ? round(($successful / $totalSent) * 100, 1) : 0;

            $tableData[] = [
                $team->id,
                $team->name,
                $activeRules,
                number_format($totalSent),
                number_format($sentToday),
                "{$successRate}%"
            ];
        }

        if (!empty($tableData)) {
            $this->table([
                'Team ID',
                'Nome',
                'Regras Ativas',
                'Total Enviado',
                'Hoje',
                'Taxa Sucesso'
            ], $tableData);
        } else {
            $this->warn('Nenhuma equipe encontrada');
        }
    }

    /**
     * Show recent activity
     */
    private function showRecentActivity(?string $teamId): void
    {
        $this->info('🕐 ATIVIDADE RECENTE (Últimas 24h)');
        
        $query = NotificationHistory::with(['notificationRule', 'customer'])
            ->where('sent_at', '>=', now()->subDay())
            ->orderBy('sent_at', 'desc')
            ->limit(10);
            
        if ($teamId) {
            $query->where('team_id', $teamId);
        }

        $recentActivity = $query->get();

        if ($recentActivity->isEmpty()) {
            $this->warn('Nenhuma atividade recente encontrada');
            return;
        }

        $tableData = [];
        
        foreach ($recentActivity as $history) {
            $statusIcon = match($history->status) {
                'sent' => '📤',
                'delivered' => '✅',
                'read' => '👁️',
                'failed' => '❌',
                default => '❓'
            };

            $tableData[] = [
                $history->sent_at->format('H:i'),
                $statusIcon . ' ' . ucfirst($history->status),
                $history->notificationRule->name ?? 'N/A',
                $history->customer->name ?? 'N/A',
                'Team ' . $history->team_id
            ];
        }

        $this->table([
            'Horário',
            'Status',
            'Regra',
            'Cliente',
            'Equipe'
        ], $tableData);
    }
}