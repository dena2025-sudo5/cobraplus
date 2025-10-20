<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignExecution;
use App\Models\CampaignMessage;
use App\Models\CampaignTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CampaignReportController extends Controller
{
    public function index(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;

        // KPIs Principais - Baseados em dados reais de execução
        $kpis = [
            'total_campaigns' => CampaignExecution::where('team_id', $teamId)->distinct('campaign_name')->count('campaign_name'),
            'active_campaigns' => CampaignExecution::where('team_id', $teamId)->where('status', 'executada')->distinct('campaign_name')->count('campaign_name'),
            'total_messages' => CampaignMessage::where('team_id', $teamId)->count(),
            'messages_sent_today' => CampaignMessage::where('team_id', $teamId)->whereDate('sent_at', today())->count(),
            'success_rate' => $this->getOverallSuccessRate($teamId),
            'avg_response_time' => $this->getAverageResponseTime($teamId)
        ];

        // Performance por Campanha (Top 5) - Usando dados reais de execuções
        $campaignPerformance = CampaignExecution::forTeam($teamId)
            ->selectRaw('campaign_id, campaign_name, COUNT(*) as total_executions, 
                         SUM(CASE WHEN status = \'executada\' THEN 1 ELSE 0 END) as successful_executions,
                         SUM(messages_sent) as total_messages,
                         SUM(messages_failed) as failed_messages')
            ->groupBy('campaign_id', 'campaign_name')
            ->orderByDesc('successful_executions')
            ->limit(5)
            ->get()
            ->map(function($execution) {
                $total = $execution->total_messages + $execution->failed_messages;
                return [
                    'id' => $execution->campaign_id,
                    'name' => $execution->campaign_name,
                    'type' => 'bulk', // Tipo de campanha em massa
                    'total_executions' => $execution->total_executions,
                    'successful_executions' => $execution->successful_executions,
                    'total_messages' => $total,
                    'success_rate' => $total > 0 ? round(($execution->total_messages / $total) * 100, 1) : 0
                ];
            });

        // Gráfico de mensagens dos últimos 30 dias
        $messagesChart = $this->getMessagesChartData($teamId, 30);

        // Distribuição por tipo de campanha (baseado em execuções reais)
        $campaignTypes = CampaignExecution::forTeam($teamId)
            ->selectRaw('execution_type, count(*) as count')
            ->groupBy('execution_type')
            ->get()
            ->pluck('count', 'execution_type');

        // Status das execuções
        $executionStatus = CampaignExecution::forTeam($teamId)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');

        return Inertia::render('CampaignReports/Index', [
            'kpis' => $kpis,
            'campaign_performance' => $campaignPerformance,
            'messages_chart' => $messagesChart,
            'campaign_types' => $campaignTypes,
            'execution_status' => $executionStatus
        ]);
    }

    public function performance(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;

        // Performance detalhada por campanha - Usando dados reais de execução
        $campaigns = CampaignExecution::where('team_id', $teamId)
            ->selectRaw('campaign_id, campaign_name, 
                         COUNT(*) as total_executions,
                         SUM(CASE WHEN status = \'executada\' THEN 1 ELSE 0 END) as successful_executions,
                         SUM(CASE WHEN status = \'falhou\' THEN 1 ELSE 0 END) as failed_executions,
                         SUM(messages_sent) as total_messages,
                         SUM(messages_failed) as failed_messages,
                         MAX(executed_at) as last_execution')
            ->groupBy('campaign_id', 'campaign_name')
            ->orderBy('last_execution', 'desc')
            ->get()
            ->map(function($campaign) {
                $totalMessages = $campaign->total_messages + $campaign->failed_messages;
                
                return (object) [
                    'id' => $campaign->campaign_id,
                    'name' => $campaign->campaign_name,
                    'type' => 'bulk',
                    'total_executions' => $campaign->total_executions,
                    'successful_executions' => $campaign->successful_executions,
                    'failed_executions' => $campaign->failed_executions,
                    'total_messages' => $totalMessages,
                    'successful_messages' => $campaign->total_messages,
                    'success_rate' => $totalMessages > 0 ? round(($campaign->total_messages / $totalMessages) * 100, 1) : 0,
                    'failure_rate' => $campaign->total_executions > 0 ? round(($campaign->failed_executions / $campaign->total_executions) * 100, 1) : 0
                ];
            });

        // Templates mais eficazes - Baseado em execuções reais
        $topTemplates = CampaignExecution::where('team_id', $teamId)
            ->whereNotNull('message_template')
            ->selectRaw('message_template, 
                         COUNT(*) as usage_count,
                         SUM(messages_sent) as successful_messages,
                         SUM(messages_sent + messages_failed) as total_messages')
            ->groupBy('message_template')
            ->havingRaw('SUM(messages_sent + messages_failed) > 0')
            ->orderByRaw('CASE WHEN SUM(messages_sent + messages_failed) > 0 
                         THEN (SUM(messages_sent) * 100.0 / SUM(messages_sent + messages_failed)) 
                         ELSE 0 END DESC')
            ->limit(10)
            ->get()
            ->map(function($template) {
                return (object) [
                    'id' => crc32($template->message_template),
                    'name' => 'Template: ' . substr($template->message_template, 0, 30) . '...',
                    'message' => $template->message_template,
                    'usage_count' => $template->usage_count,
                    'successful_messages' => $template->successful_messages,
                    'total_messages' => $template->total_messages,
                    'success_rate' => $template->total_messages > 0 ? 
                        round(($template->successful_messages / $template->total_messages) * 100, 1) : 0
                ];
            });

        return Inertia::render('CampaignReports/Performance', [
            'campaigns' => $campaigns,
            'top_templates' => $topTemplates
        ]);
    }

    public function delivery(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;

        // Estatísticas de entrega
        $deliveryStats = [
            'total_sent' => CampaignMessage::where('team_id', $teamId)->count(),
            'successful_delivery' => CampaignMessage::where('team_id', $teamId)->where('status', 'enviada')->count(),
            'failed_delivery' => CampaignMessage::where('team_id', $teamId)->where('status', 'falhada')->count(),
            'pending_delivery' => CampaignExecution::where('team_id', $teamId)->where('status', 'agendada')->count()
        ];

        $deliveryStats['success_rate'] = $deliveryStats['total_sent'] > 0 ? 
            round(($deliveryStats['successful_delivery'] / $deliveryStats['total_sent']) * 100, 1) : 0;

        // Horários de maior sucesso
        $hourlySuccess = CampaignMessage::where('team_id', $teamId)
            ->where('status', 'enviada')
            ->select(DB::raw('HOUR(sent_at) as hour'), DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->pluck('count', 'hour');

        // Tipos de erro mais comuns
        $errorTypes = CampaignMessage::where('team_id', $teamId)
            ->where('status', 'falhada')
            ->whereNotNull('error_message')
            ->select('error_message', DB::raw('count(*) as count'))
            ->groupBy('error_message')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // Gráfico de entregas dos últimos 7 dias
        $deliveryChart = $this->getDeliveryChartData($teamId, 7);

        return Inertia::render('CampaignReports/Delivery', [
            'delivery_stats' => $deliveryStats,
            'hourly_success' => $hourlySuccess,
            'error_types' => $errorTypes,
            'delivery_chart' => $deliveryChart
        ]);
    }

    public function analytics(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;

        // Análise de engajamento
        $engagementData = [
            'avg_messages_per_campaign' => $this->getAverageMessagesPerCampaign($teamId),
            'most_active_hour' => $this->getMostActiveHour($teamId),
            'best_day_of_week' => $this->getBestDayOfWeek($teamId),
            'campaign_lifecycle' => $this->getCampaignLifecycle($teamId)
        ];

        // Tendências mensais
        $monthlyTrends = $this->getMonthlyTrends($teamId, 12);

        // Comparação por tipo de execução
        $typeComparison = CampaignExecution::where('team_id', $teamId)
            ->selectRaw('execution_type, 
                         COUNT(*) as total_executions,
                         COUNT(DISTINCT campaign_name) as total_campaigns,
                         SUM(CASE WHEN status = \'executada\' THEN 1 ELSE 0 END) as successful_executions')
            ->groupBy('execution_type')
            ->get()
            ->map(function($execution) {
                return [
                    'type' => $execution->execution_type ?: 'manual',
                    'total_campaigns' => $execution->total_campaigns,
                    'total_executions' => $execution->total_executions,
                    'avg_success_rate' => $execution->total_executions > 0 ? 
                        round(($execution->successful_executions / $execution->total_executions) * 100, 1) : 0
                ];
            });

        return Inertia::render('CampaignReports/Analytics', [
            'engagement_data' => $engagementData,
            'monthly_trends' => $monthlyTrends,
            'type_comparison' => $typeComparison
        ]);
    }

    private function getOverallSuccessRate($teamId): float
    {
        $total = CampaignMessage::where('team_id', $teamId)->count();
        if ($total === 0) return 0;
        
        $successful = CampaignMessage::where('team_id', $teamId)->where('status', 'enviada')->count();
        return round(($successful / $total) * 100, 1);
    }

    private function getAverageResponseTime($teamId): string
    {
        $avg = CampaignExecution::where('team_id', $teamId)
            ->whereNotNull('executed_at')
            ->whereNotNull('scheduled_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, scheduled_at, executed_at)) as avg_seconds')
            ->value('avg_seconds');

        if (!$avg) return '0min';
        
        $minutes = round($avg / 60);
        return $minutes . 'min';
    }

    private function getMessagesChartData($teamId, $days): array
    {
        $data = [];
        $labels = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $labels[] = $date->format('d/m');
            
            $sent = CampaignMessage::where('team_id', $teamId)
                ->whereDate('sent_at', $date)
                ->where('status', 'enviada')
                ->count();
                
            $failed = CampaignMessage::where('team_id', $teamId)
                ->whereDate('sent_at', $date)
                ->where('status', 'falhada')
                ->count();

            $data['sent'][] = $sent;
            $data['failed'][] = $failed;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Enviadas',
                    'data' => $data['sent'],
                    'backgroundColor' => 'rgb(34, 197, 94)',
                    'borderColor' => 'rgb(34, 197, 94)'
                ],
                [
                    'label' => 'Falhadas',
                    'data' => $data['failed'],
                    'backgroundColor' => 'rgb(239, 68, 68)',
                    'borderColor' => 'rgb(239, 68, 68)'
                ]
            ]
        ];
    }

    private function getDeliveryChartData($teamId, $days): array
    {
        $data = [];
        $labels = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $labels[] = $date->format('d/m');
            
            $data[] = CampaignMessage::where('team_id', $teamId)
                ->whereDate('sent_at', $date)
                ->where('status', 'enviada')
                ->count();
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

    private function getAverageMessagesPerCampaign($teamId): float
    {
        $executions = CampaignExecution::where('team_id', $teamId)->get();
        return $executions->count() > 0 ? $executions->avg('total_contacts') : 0;
    }

    private function getMostActiveHour($teamId): int
    {
        return CampaignMessage::where('team_id', $teamId)
            ->selectRaw('HOUR(sent_at) as hour, count(*) as count')
            ->groupBy('hour')
            ->orderBy('count', 'desc')
            ->value('hour') ?? 9;
    }

    private function getBestDayOfWeek($teamId): string
    {
        $dayNum = CampaignMessage::where('team_id', $teamId)
            ->where('status', 'enviada')
            ->selectRaw('DAYOFWEEK(sent_at) as dow, count(*) as count')
            ->groupBy('dow')
            ->orderBy('count', 'desc')
            ->value('dow') ?? 1;

        $days = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        return $days[$dayNum] ?? 'Segunda';
    }

    private function getCampaignLifecycle($teamId): array
    {
        return CampaignExecution::where('team_id', $teamId)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    private function getMonthlyTrends($teamId, $months): array
    {
        $data = [];
        $labels = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $labels[] = $date->format('M/Y');
            
            $data[] = CampaignMessage::where('team_id', $teamId)
                ->whereYear('sent_at', $date->year)
                ->whereMonth('sent_at', $date->month)
                ->count();
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
}
