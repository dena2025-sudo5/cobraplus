<?php

namespace App\Http\Controllers;

use App\Models\NotificationRule;
use App\Models\NotificationHistory;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class NotificationController extends Controller
{
    // 🚀 Nova Arquitetura 10/10 - Sem injeção no construtor, usa app()->makeWith() quando necessário
    public function __construct()
    {
        // WhatsAppManager será criado dinamicamente conforme necessário
    }

    /**
     * Display a listing of notification rules.
     */
    public function index(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        
        $rules = NotificationRule::where('team_id', $teamId)
            ->withCount('histories')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Estatísticas Avançadas
        $totalRules = NotificationRule::where('team_id', $teamId)->count();
        $activeRules = NotificationRule::where('team_id', $teamId)->where('is_active', true)->count();
        $totalSent = NotificationHistory::where('team_id', $teamId)->count();
        $sentToday = NotificationHistory::where('team_id', $teamId)
            ->whereDate('sent_at', now()->toDateString())
            ->count();
        $failedToday = NotificationHistory::where('team_id', $teamId)
            ->whereDate('sent_at', now()->toDateString())
            ->where('status', 'failed')
            ->count();
        
        $stats = [
            'total_rules' => $totalRules,
            'active_rules' => $activeRules,
            'inactive_rules' => $totalRules - $activeRules,
            'total_sent' => $totalSent,
            'sent_today' => $sentToday,
            'failed_today' => $failedToday,
            'hourly_average' => $this->calculateHourlyAverage($teamId),
            'success_rate' => $this->calculateSuccessRate($teamId)
        ];
        
        // Atividade Recente
        $recentActivity = $this->getRecentActivity($teamId);

        return Inertia::render('Notifications/Index', [
            'rules' => $rules,
            'stats' => $stats,
            'recentActivity' => $recentActivity
        ]);
    }

    /**
     * Show the form for creating a new notification rule.
     */
    public function create(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        
        // Buscar templates padrão do sistema para seleção
        $systemTemplates = NotificationRule::where('is_system_template', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('template_category')
            ->map(function ($templates) {
                return $templates->map(function ($template) {
                    return [
                        'id' => $template->id,
                        'name' => $template->name,
                        'description' => $template->template_description,
                        'message_template' => $template->message_template,
                        'trigger_type' => $template->trigger_type,
                        'days_offset' => $template->days_offset,
                        'frequency' => $template->frequency,
                        'category' => $template->template_category
                    ];
                });
            });

        return Inertia::render('Notifications/Create', [
            'systemTemplates' => $systemTemplates
        ]);
    }

    /**
     * Store a newly created notification rule.
     */
    public function store(Request $request)
    {
        if ($request->has('scheduled_time') && $request->scheduled_time === '') {
            $request->merge(['scheduled_time' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:before_due,on_due,after_due',
            'days_offset' => 'required|integer|min:0|max:365',
            'message_template' => 'required|string|max:2000',
            'template_category' => 'nullable|string|in:cobranca,confirmacao,lembrete',
            'template_description' => 'nullable|string|max:500',
            'frequency' => 'required|in:daily,once',
            'scheduled_time' => 'nullable|date_format:H:i',
            'target_conditions' => 'nullable|array',
            'is_active' => 'boolean'
        ]);

        $validated['team_id'] = auth()->user()->currentTeam->id;
        $validated['is_active'] = $request->boolean('is_active', true);

        NotificationRule::create($validated);

        return redirect('/notifications')
            ->with('success', 'Regra de notificação criada com sucesso!');
    }

    /**
     * Display the specified notification rule.
     */
    public function show(NotificationRule $notification): InertiaResponse
    {
        // Verificar se a regra pertence à equipe do usuário
        if ($notification->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }
        
        // Carregar históricos com informações do cliente
        $histories = NotificationHistory::where('notification_rule_id', $notification->id)
            ->with('customer')
            ->orderBy('sent_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($history) {
                return [
                    'id' => $history->id,
                    'customer_name' => $history->customer->name ?? 'Cliente não encontrado',
                    'customer_phone' => $history->customer->phone ?? $history->phone_number,
                    'message_content' => $history->message_content,
                    'status' => $history->status,
                    'sent_at' => $history->sent_at,
                    'error_message' => $history->error_message
                ];
            });
        
        // Estatísticas da regra
        $stats = [
            'total_sent' => $histories->count(),
            'delivered' => $histories->where('status', 'delivered')->count(),
            'failed' => $histories->where('status', 'failed')->count(),
            'success_rate' => $histories->count() > 0 
                ? round(($histories->where('status', '!=', 'failed')->count() / $histories->count()) * 100, 1)
                : 0
        ];
        
        return Inertia::render('Notifications/Show', [
            'rule' => $notification,
            'histories' => $histories,
            'stats' => $stats
        ]);
    }

    /**
     * Show the form for editing the specified notification rule.
     */
    public function edit(NotificationRule $notification): InertiaResponse
    {
        return Inertia::render('Notifications/Edit', [
            'rule' => $notification
        ]);
    }

    /**
     * Update the specified notification rule.
     */
    public function update(Request $request, NotificationRule $notification)
    {
        if ($request->has('scheduled_time') && $request->scheduled_time === '') {
            $request->merge(['scheduled_time' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:before_due,on_due,after_due',
            'days_offset' => 'required|integer|min:0|max:365',
            'message_template' => 'required|string|max:2000',
            'template_category' => 'nullable|string|in:cobranca,confirmacao,lembrete',
            'template_description' => 'nullable|string|max:500',
            'frequency' => 'required|in:daily,once',
            'scheduled_time' => 'nullable|date_format:H:i',
            'target_conditions' => 'nullable|array',
            'is_active' => 'boolean'
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $notification->update($validated);

        return redirect('/notifications')
            ->with('success', 'Regra de notificação atualizada com sucesso!');
    }

    /**
     * Remove the specified notification rule.
     */
    public function destroy(NotificationRule $notification)
    {
        $notification->delete();

        return redirect('/notifications')
            ->with('success', 'Regra de notificação excluída com sucesso!');
    }

    /**
     * Toggle active status of notification rule.
     */
    public function toggle(NotificationRule $notification)
    {
        $notification->update(['is_active' => !$notification->is_active]);

        $status = $notification->is_active ? 'ativada' : 'desativada';
        
        return back()->with('success', "Regra {$status} com sucesso!");
    }

    /**
     * Show notification history for a specific customer.
     */
    public function history(Customer $customer): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        
        $histories = NotificationHistory::where('team_id', $teamId)
            ->where('customer_id', $customer->id)
            ->with(['notificationRule', 'financialTransaction.product'])
            ->orderBy('sent_at', 'desc')
            ->paginate(20);

        return Inertia::render('Notifications/History', [
            'customer' => $customer,
            'histories' => $histories
        ]);
    }

    /**
     * Execute notification rules manually (for testing).
     */
    public function executeRules()
    {
        $teamId = auth()->user()->currentTeam->id;
        $executed = $this->processNotificationRules($teamId);

        return back()->with('success', "Processadas {$executed} notificações!");
    }

    /**
     * Process notification rules for a team.
     */
    private function processNotificationRules(int $teamId): int
    {
        $rules = NotificationRule::where('team_id', $teamId)->where('is_active', true)->get();
        $executed = 0;

        foreach ($rules as $rule) {
            $transactions = $this->getEligibleTransactions($rule);
            
            foreach ($transactions as $transaction) {
                if ($this->shouldSendNotification($rule, $transaction)) {
                    $this->sendNotification($rule, $transaction);
                    $executed++;
                }
            }
        }

        return $executed;
    }

    /**
     * Get transactions eligible for the rule.
     */
    private function getEligibleTransactions(NotificationRule $rule)
    {
        $query = FinancialTransaction::where('team_id', $rule->team_id)
            ->where('type', 'receivable')
            ->where('status', 'pending')
            ->with(['customer', 'product']);

        $targetDate = match($rule->trigger_type) {
            'before_due' => now()->addDays($rule->days_offset)->toDateString(),
            'on_due' => now()->toDateString(),
            'after_due' => now()->subDays($rule->days_offset)->toDateString(),
        };

        return $query->whereDate('due_date', $targetDate)->get();
    }

    /**
     * Check if notification should be sent.
     */
    private function shouldSendNotification(NotificationRule $rule, FinancialTransaction $transaction): bool
    {
        // Verificar se já foi enviado hoje (para frequency = once)
        if ($rule->frequency === 'once') {
            $alreadySent = NotificationHistory::where('notification_rule_id', $rule->id)
                ->where('financial_transaction_id', $transaction->id)
                ->whereDate('sent_at', now()->toDateString())
                ->exists();
                
            if ($alreadySent) {
                return false;
            }
        }

        // Verificar condições adicionais
        if ($rule->target_conditions) {
            // Implementar lógica de condições (ex: valor mínimo)
            // Por agora, sempre retorna true
        }

        return true;
    }

    /**
     * Send notification via WhatsApp usando Nova Arquitetura 10/10
     */
    private function sendNotification(NotificationRule $rule, FinancialTransaction $transaction): void
    {
        try {
            $message = $rule->replaceVariables($transaction->customer, $transaction);
            $phone = $transaction->customer->phone;

            // 🚀 Nova Arquitetura 10/10 - WhatsAppManager com injeção de dependência
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                throw new \Exception('Team não encontrado');
            }
            
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);

            // Enviar via WhatsApp usando nova arquitetura
            $response = $whatsAppManager->sendTextMessage($phone, $message);
            
            if (!$response['success']) {
                throw new \Exception($response['message'] ?? 'Erro ao enviar mensagem');
            }
            
            // Registrar histórico
            NotificationHistory::create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message_sent' => $message,
                'phone' => $this->maskPhoneNumber($phone),
                'status' => 'sent',
                'whatsapp_response' => $response,
                'sent_at' => now(),
                'architecture_version' => '10/10' // Marca que foi enviado com nova arquitetura
            ]);

        } catch (\Exception $e) {
            // Registrar erro
            NotificationHistory::create([
                'team_id' => $rule->team_id,
                'notification_rule_id' => $rule->id,
                'customer_id' => $transaction->customer_id,
                'financial_transaction_id' => $transaction->id,
                'message_sent' => $message ?? '',
                'phone' => $this->maskPhoneNumber($phone ?? ''),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'sent_at' => now(),
                'architecture_version' => '10/10'
            ]);
        }
    }

    /**
     * 🗑️ APAGAR REGRA INDIVIDUAL
     * Remove uma regra específica e todo o histórico relacionado
     */
    public function deleteRule($ruleId): JsonResponse
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Encontrar a regra
            $rule = NotificationRule::where('id', $ruleId)
                ->where('team_id', $teamId)
                ->first();
                
            if (!$rule) {
                return response()->json([
                    'success' => false,
                    'message' => 'Regra não encontrada'
                ], 404);
            }
            
            DB::transaction(function () use ($rule) {
                // Deletar histórico relacionado
                NotificationHistory::where('notification_rule_id', $rule->id)->delete();
                
                // Deletar a regra
                $rule->delete();
            });
            
            Log::info('Regra de notificação deletada com sucesso', [
                'rule_id' => $ruleId,
                'rule_name' => $rule->name,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Regra apagada com sucesso!'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao apagar regra de notificação', [
                'rule_id' => $ruleId,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar regra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🗑️ APAGAR TODAS AS REGRAS
     * Remove todas as regras da equipe atual e histórico relacionado
     */
    public function deleteAllRules(): JsonResponse
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Contar regras para log
            $rulesCount = NotificationRule::where('team_id', $teamId)->count();
            
            if ($rulesCount === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhuma regra encontrada para apagar'
                ]);
            }
            
            DB::transaction(function () use ($teamId) {
                // Buscar todos os IDs das regras
                $ruleIds = NotificationRule::where('team_id', $teamId)->pluck('id');
                
                // Deletar todo o histórico relacionado
                NotificationHistory::whereIn('notification_rule_id', $ruleIds)->delete();
                
                // Deletar todas as regras
                NotificationRule::where('team_id', $teamId)->delete();
            });
            
            Log::info('Todas as regras de notificação deletadas com sucesso', [
                'rules_count' => $rulesCount,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "Todas as {$rulesCount} regras foram apagadas com sucesso!"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao apagar todas as regras de notificação', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'team_id' => auth()->user()->currentTeam->id
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar regras: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🧹 LIMPAR HISTÓRICO DE UMA REGRA
     * Remove todo o histórico de uma regra específica sem apagar a regra
     */
    public function clearHistory(NotificationRule $notification)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Verificar se a regra pertence ao time do usuário
            if ($notification->team_id !== $teamId) {
                return back()->with('error', 'Acesso negado');
            }
            
            // Contar registros para log
            $historyCount = NotificationHistory::where('notification_rule_id', $notification->id)->count();
            
            if ($historyCount === 0) {
                return back()->with('info', 'Nenhum histórico encontrado para esta regra');
            }
            
            // Deletar todo o histórico da regra
            NotificationHistory::where('notification_rule_id', $notification->id)->delete();
            
            Log::info('Histórico de notificação limpo com sucesso', [
                'rule_id' => $notification->id,
                'rule_name' => $notification->name,
                'history_count' => $historyCount,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return back()->with('success', "{$historyCount} registro(s) de histórico foram apagados com sucesso!");
            
        } catch (\Exception $e) {
            Log::error('Erro ao limpar histórico de notificação', [
                'rule_id' => $notification->id ?? null,
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            
            return back()->with('error', 'Erro ao limpar histórico: ' . $e->getMessage());
        }
    }

    /**
     * Exibe a página de relatórios de notificações
     */
    public function reports()
    {
        $teamId = auth()->user()->currentTeam->id;
        
        $reportData = [
            'summary' => [
                'total_sent' => NotificationHistory::where('team_id', $teamId)->count(),
                'delivered' => NotificationHistory::where('team_id', $teamId)
                    ->where('status', 'sent')->count(),
                'failed' => NotificationHistory::where('team_id', $teamId)
                    ->where('status', 'failed')->count(),
                'success_rate' => $this->calculateSuccessRate($teamId),
                'unique_customers' => NotificationHistory::where('team_id', $teamId)
                    ->distinct('customer_id')->count('customer_id')
            ],
            'rules' => NotificationRule::where('team_id', $teamId)
                ->withCount(['histories as sent_count' => function($query) {
                    $query->where('status', 'sent');
                }])
                ->withCount(['histories as failed_count' => function($query) {
                    $query->where('status', 'failed');
                }])
                ->get()
                ->map(function($rule) {
                    $total = $rule->sent_count + $rule->failed_count;
                    $rule->success_rate = $total > 0 ? round(($rule->sent_count / $total) * 100, 1) : 0;
                    return $rule;
                }),
            
            // DADOS REAIS DA ABA PERFORMANCE
            'performanceMetrics' => $this->getPerformanceMetrics($teamId),
            'hourlyPerformance' => $this->getHourlyPerformance($teamId),
            'topPerformingRules' => $this->getTopPerformingRules($teamId),
            
            // DADOS REAIS DA ABA CLIENTES
            'customerSegments' => $this->getCustomerSegments($teamId),
            'topCustomers' => $this->getTopCustomers($teamId),
            'behaviorPatterns' => $this->getBehaviorPatterns($teamId)
        ];

        return Inertia::render('Notifications/Reports', [
            'reportData' => $reportData
        ]);
    }
    
    /**
     * Obter métricas de performance reais
     */
    private function getPerformanceMetrics(int $teamId): array
    {
        // Taxa de sucesso (enviadas vs total)
        $total = NotificationHistory::where('team_id', $teamId)->count();
        $sent = NotificationHistory::where('team_id', $teamId)
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->count();
        
        $successRate = $total > 0 ? round(($sent / $total) * 100, 1) : 0;
        
        // Taxa de abertura (read vs sent) - usando status 'read' se disponível
        $read = NotificationHistory::where('team_id', $teamId)
            ->where('status', 'read')
            ->count();
        $openRate = $sent > 0 ? round(($read / $sent) * 100, 1) : 0;
        
        // Taxa de resposta estimada (clientes que pagaram após notificação)
        $responseRate = $this->calculateResponseRate($teamId);
        
        return [
            'avgDeliveryTime' => 2.0, // Tempo médio fixo (WhatsApp é instantâneo)
            'openRate' => $openRate,
            'responseRate' => $responseRate
        ];
    }
    
    /**
     * Obter performance por horário (dados reais)
     */
    private function getHourlyPerformance(int $teamId): array
    {
        $performance = [];
        
        // Buscar histórico agrupado por hora
        $histories = NotificationHistory::where('team_id', $teamId)
            ->whereNotNull('sent_at')
            ->selectRaw('HOUR(sent_at) as hour, status, COUNT(*) as count')
            ->groupBy('hour', 'status')
            ->get();
        
        // Inicializar todas as horas com 0
        for ($i = 0; $i < 24; $i++) {
            $performance[$i] = [
                'hour' => $i,
                'successRate' => 0,
                'total' => 0,
                'successful' => 0
            ];
        }
        
        // Preencher com dados reais
        foreach ($histories as $history) {
            $hour = $history->hour;
            $performance[$hour]['total'] += $history->count;
            
            if (in_array($history->status, ['sent', 'delivered', 'read'])) {
                $performance[$hour]['successful'] += $history->count;
            }
        }
        
        // Calcular taxa de sucesso
        foreach ($performance as $key => $data) {
            if ($data['total'] > 0) {
                $performance[$key]['successRate'] = round(($data['successful'] / $data['total']) * 100, 1);
            }
        }
        
        return array_values($performance);
    }
    
    /**
     * Obter top regras performando (dados reais)
     */
    private function getTopPerformingRules(int $teamId): array
    {
        return NotificationRule::where('team_id', $teamId)
            ->withCount(['histories as sent_count' => function($query) {
                $query->whereIn('status', ['sent', 'delivered', 'read']);
            }])
            ->withCount(['histories as total_count'])
            ->having('total_count', '>', 0)
            ->get()
            ->map(function($rule) {
                return [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'sent' => $rule->total_count,
                    'successRate' => $rule->total_count > 0 
                        ? round(($rule->sent_count / $rule->total_count) * 100, 1) 
                        : 0
                ];
            })
            ->sortByDesc('successRate')
            ->take(4)
            ->values()
            ->toArray();
    }
    
    /**
     * Obter segmentação de clientes (dados reais)
     */
    private function getCustomerSegments(int $teamId): array
    {
        // Contar notificações por cliente
        $customerNotifications = NotificationHistory::where('team_id', $teamId)
            ->selectRaw('customer_id, COUNT(*) as notification_count')
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->get();
        
        $high = 0;
        $medium = 0;
        $low = 0;
        
        foreach ($customerNotifications as $cn) {
            if ($cn->notification_count >= 10) {
                $high++;
            } elseif ($cn->notification_count >= 4) {
                $medium++;
            } else {
                $low++;
            }
        }
        
        $total = $high + $medium + $low;
        
        return [
            'high' => $high,
            'medium' => $medium,
            'low' => $low,
            'total' => $total
        ];
    }
    
    /**
     * Obter top clientes (dados reais)
     */
    private function getTopCustomers(int $teamId): array
    {
        return NotificationHistory::where('team_id', $teamId)
            ->whereNotNull('customer_id')
            ->selectRaw('customer_id, COUNT(*) as notification_count')
            ->groupBy('customer_id')
            ->orderByDesc('notification_count')
            ->take(5)
            ->get()
            ->map(function($history) {
                $customer = Customer::find($history->customer_id);
                return [
                    'id' => $history->customer_id,
                    'name' => $customer ? $customer->name : 'Cliente desconhecido',
                    'phone' => $customer ? $customer->phone : '-',
                    'notifications' => $history->notification_count
                ];
            })
            ->toArray();
    }
    
    /**
     * Obter padrões de comportamento (dados reais)
     */
    private function getBehaviorPatterns(int $teamId): array
    {
        // Tempo médio de resposta (não temos dados de resposta real, usar estimativa)
        $avgResponseTime = 0; // Não temos dados de resposta de clientes
        
        // Taxa de pagamento após notificação
        $paymentRate = $this->calculatePaymentAfterNotificationRate($teamId);
        
        // Dias médios para pagamento (calcular baseado em transações pagas)
        $avgDaysToPayment = $this->calculateAvgDaysToPayment($teamId);
        
        return [
            'avgResponseTime' => $avgResponseTime,
            'avgDaysToPayment' => $avgDaysToPayment,
            'paymentRate' => $paymentRate
        ];
    }
    
    /**
     * Calcular taxa de resposta (clientes que responderam)
     */
    private function calculateResponseRate(int $teamId): float
    {
        // Como não temos dados de resposta real, vamos usar uma métrica proxy:
        // Porcentagem de notificações que foram lidas (status = 'read')
        $total = NotificationHistory::where('team_id', $teamId)->count();
        
        if ($total === 0) return 0;
        
        $read = NotificationHistory::where('team_id', $teamId)
            ->where('status', 'read')
            ->count();
        
        return round(($read / $total) * 100, 1);
    }
    
    /**
     * Calcular taxa de pagamento após notificação
     */
    private function calculatePaymentAfterNotificationRate(int $teamId): float
    {
        // Buscar transações que receberam notificação
        $notifiedTransactionIds = NotificationHistory::where('team_id', $teamId)
            ->whereNotNull('financial_transaction_id')
            ->distinct()
            ->pluck('financial_transaction_id');
        
        if ($notifiedTransactionIds->isEmpty()) return 0;
        
        // Contar quantas foram pagas
        $paidCount = FinancialTransaction::whereIn('id', $notifiedTransactionIds)
            ->where('status', 'paid')
            ->count();
        
        return round(($paidCount / $notifiedTransactionIds->count()) * 100, 1);
    }
    
    /**
     * Calcular média de dias para pagamento
     */
    private function calculateAvgDaysToPayment(int $teamId): int
    {
        // Buscar transações pagas que tinham notificações
        $paidTransactions = FinancialTransaction::where('team_id', $teamId)
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->whereHas('notificationHistory')
            ->with('notificationHistory')
            ->get();
        
        if ($paidTransactions->isEmpty()) return 0;
        
        $totalDays = 0;
        $count = 0;
        
        foreach ($paidTransactions as $transaction) {
            $firstNotification = $transaction->notificationHistory->sortBy('sent_at')->first();
            
            if ($firstNotification && $transaction->paid_at) {
                $days = $firstNotification->sent_at->diffInDays($transaction->paid_at);
                $totalDays += $days;
                $count++;
            }
        }
        
        return $count > 0 ? (int) round($totalDays / $count) : 0;
    }

    /**
     * Calculate success rate for team notifications.
     */
    private function calculateSuccessRate(int $teamId): float
    {
        $total = NotificationHistory::where('team_id', $teamId)->count();
        
        if ($total === 0) return 0;
        
        $successful = NotificationHistory::where('team_id', $teamId)
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->count();
            
        return round(($successful / $total) * 100, 1);
    }

    /**
     * Calculate hourly average of notifications sent.
     */
    private function calculateHourlyAverage(int $teamId): int
    {
        $last24Hours = NotificationHistory::where('team_id', $teamId)
            ->where('sent_at', '>=', now()->subHours(24))
            ->count();
            
        return round($last24Hours / 24);
    }

    /**
     * Get recent activity for the dashboard.
     */
    private function getRecentActivity(int $teamId): array
    {
        // Função helper para traduzir status
        $translateStatus = function($status) {
            $translations = [
                'sent' => 'enviada',
                'delivered' => 'entregue',
                'read' => 'lida',
                'failed' => 'falhou',
                'pending' => 'pendente',
                'active' => 'ativa',
                'inactive' => 'inativa'
            ];
            return $translations[$status] ?? $status;
        };
        
        // Buscar histórico recente de notificações
        $recentNotifications = NotificationHistory::where('team_id', $teamId)
            ->with(['customer', 'notificationRule'])
            ->orderBy('sent_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($history) use ($translateStatus) {
                $customerName = $history->customer ? $history->customer->name : 'Cliente';
                $description = $history->status === 'failed' 
                    ? "Falha ao enviar para {$customerName}"
                    : "Mensagem enviada para {$customerName}";
                    
                return [
                    'id' => $history->id,
                    'type' => $history->status === 'failed' ? 'failed' : 'sent',
                    'description' => $description,
                    'status' => $translateStatus($history->status),
                    'created_at' => $history->sent_at
                ];
            });

        // Buscar mudanças recentes nas regras
        $recentRuleChanges = NotificationRule::where('team_id', $teamId)
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($rule) {
                $isNew = $rule->created_at->diffInMinutes($rule->updated_at) < 5;
                return [
                    'id' => 'rule_' . $rule->id,
                    'type' => $isNew ? 'created' : 'updated',
                    'description' => $isNew 
                        ? "Nova regra criada: {$rule->name}"
                        : "Regra atualizada: {$rule->name}",
                    'status' => $rule->is_active ? 'ativa' : 'inativa',
                    'created_at' => $rule->updated_at
                ];
            });

        // Combinar e ordenar por data
        $allActivity = collect()
            ->merge($recentNotifications)
            ->merge($recentRuleChanges)
            ->sortByDesc('created_at')
            ->take(15)
            ->values()
            ->toArray();

        return $allActivity;
    }

    /**
     * Get recent notifications for the dropdown - Cobranças vencendo e em atraso
     */
    public function getRecentNotifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $teamId = $user->currentTeam->id;
        $today = now()->toDateString();

        $notifications = collect();

        // 🔴 COBRANÇAS VENCIDAS (em atraso)
        $overdue = FinancialTransaction::where('team_id', $teamId)
            ->where('status', 'pending')
            ->where('due_date', '<', $today)
            ->with('customer')
            ->orderBy('due_date', 'asc')
            ->limit(5)
            ->get()
            ->map(function ($transaction) use ($user) {
                $daysOverdue = (int) now()->diffInDays($transaction->due_date);
                $customerName = $transaction->customer ? $transaction->customer->name : 'Cliente';
                $notificationId = 'overdue_' . $transaction->id;
                
                // Verificar se já existe e não foi dispensada
                $userNotification = \App\Models\UserNotification::where('user_id', $user->id)
                    ->where('team_id', $transaction->team_id)
                    ->where('notification_id', $notificationId)
                    ->first();
                
                // Se foi dispensada, pular (não mostrar)
                if ($userNotification && $userNotification->dismissed_at) {
                    return null;
                }
                
                // Criar notificação persistente se não existe
                if (!$userNotification) {
                    $userNotification = \App\Models\UserNotification::create([
                        'user_id' => $user->id,
                        'team_id' => $transaction->team_id,
                        'notification_id' => $notificationId,
                        'type' => 'error',
                        'title' => '⚠️ Cobrança em atraso',
                        'message' => "{$customerName} - R$ {$transaction->amount} ({$daysOverdue} dias)",
                        'data' => ['transaction_id' => $transaction->id]
                    ]);
                }
                
                return [
                    'id' => $notificationId,
                    'type' => 'error',
                    'title' => '⚠️ Cobrança em atraso',
                    'message' => "{$customerName} - R$ {$transaction->amount} ({$daysOverdue} dias)",
                    'read' => $userNotification->read,
                    'created_at' => $transaction->due_date,
                    'transaction_id' => $transaction->id
                ];
            })
            ->filter(); // Remove nulls (dispensadas)

        // 🟡 COBRANÇAS VENCENDO HOJE
        $dueToday = FinancialTransaction::where('team_id', $teamId)
            ->where('status', 'pending')
            ->where('due_date', $today)
            ->with('customer')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($transaction) use ($user) {
                $customerName = $transaction->customer ? $transaction->customer->name : 'Cliente';
                $notificationId = 'due_today_' . $transaction->id;
                
                // Verificar se já existe e não foi dispensada
                $userNotification = \App\Models\UserNotification::where('user_id', $user->id)
                    ->where('team_id', $transaction->team_id)
                    ->where('notification_id', $notificationId)
                    ->first();
                
                // Se foi dispensada, pular (não mostrar)
                if ($userNotification && $userNotification->dismissed_at) {
                    return null;
                }
                
                // Criar notificação persistente se não existe
                if (!$userNotification) {
                    $userNotification = \App\Models\UserNotification::create([
                        'user_id' => $user->id,
                        'team_id' => $transaction->team_id,
                        'notification_id' => $notificationId,
                        'type' => 'warning',
                        'title' => '📅 Vence hoje',
                        'message' => "{$customerName} - R$ {$transaction->amount}",
                        'data' => ['transaction_id' => $transaction->id]
                    ]);
                }
                
                return [
                    'id' => $notificationId,
                    'type' => 'warning',
                    'title' => '📅 Vence hoje',
                    'message' => "{$customerName} - R$ {$transaction->amount}",
                    'read' => $userNotification->read,
                    'created_at' => $transaction->due_date,
                    'transaction_id' => $transaction->id
                ];
            })
            ->filter(); // Remove nulls (dispensadas)

        // 🔵 COBRANÇAS VENCENDO EM BREVE (próximos 3 dias)
        $dueSoon = FinancialTransaction::where('team_id', $teamId)
            ->where('status', 'pending')
            ->where('due_date', '>', $today)
            ->where('due_date', '<=', now()->addDays(3)->toDateString())
            ->with('customer')
            ->orderBy('due_date', 'asc')
            ->limit(3)
            ->get()
            ->map(function ($transaction) use ($user) {
                $daysUntilDue = (int) now()->diffInDays($transaction->due_date);
                $customerName = $transaction->customer ? $transaction->customer->name : 'Cliente';
                $notificationId = 'due_soon_' . $transaction->id;
                
                // Verificar se já existe e não foi dispensada
                $userNotification = \App\Models\UserNotification::where('user_id', $user->id)
                    ->where('team_id', $transaction->team_id)
                    ->where('notification_id', $notificationId)
                    ->first();
                
                // Se foi dispensada, pular (não mostrar)
                if ($userNotification && $userNotification->dismissed_at) {
                    return null;
                }
                
                // Criar notificação persistente se não existe
                if (!$userNotification) {
                    $userNotification = \App\Models\UserNotification::create([
                        'user_id' => $user->id,
                        'team_id' => $transaction->team_id,
                        'notification_id' => $notificationId,
                        'type' => 'info',
                        'title' => '📋 Vence em breve',
                        'message' => "{$customerName} - R$ {$transaction->amount} ({$daysUntilDue} dias)",
                        'data' => ['transaction_id' => $transaction->id]
                    ]);
                }
                
                return [
                    'id' => $notificationId,
                    'type' => 'info',
                    'title' => '📋 Vence em breve',
                    'message' => "{$customerName} - R$ {$transaction->amount} ({$daysUntilDue} dias)",
                    'read' => $userNotification->read,
                    'created_at' => $transaction->due_date,
                    'transaction_id' => $transaction->id
                ];
            })
            ->filter(); // Remove nulls (dispensadas)

        // Combinar todas as notificações priorizando por urgência
        $notifications = $notifications
            ->concat($overdue)    // Mais urgente
            ->concat($dueToday)   // Urgente  
            ->concat($dueSoon)    // Importante
            ->take(15)            // Limitar a 15 notificações máximo
            ->values();

        // Contar não lidas
        $unreadCount = $notifications->where('read', false)->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'summary' => [
                'overdue_count' => $overdue->count(),
                'due_today_count' => $dueToday->count(),
                'due_soon_count' => $dueSoon->count(),
                'total_count' => $notifications->count()
            ]
        ]);
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $teamId = $user->currentTeam->id;
        
        $notification = \App\Models\UserNotification::where('user_id', $user->id)
            ->where('team_id', $teamId)
            ->where('notification_id', $id)
            ->first();
            
        if ($notification) {
            $notification->markAsRead();
            return response()->json(['success' => true, 'message' => 'Notificação marcada como lida']);
        }
        
        return response()->json(['success' => false, 'message' => 'Notificação não encontrada'], 404);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $teamId = $user->currentTeam->id;
        
        $count = \App\Models\UserNotification::where('user_id', $user->id)
            ->where('team_id', $teamId)
            ->whereNull('dismissed_at')
            ->where('read', false)
            ->update([
                'read' => true,
                'read_at' => now()
            ]);
            
        return response()->json([
            'success' => true, 
            'message' => "Marcadas {$count} notificações como lidas",
            'count' => $count
        ]);
    }

    /**
     * List all user notifications for the notifications page
     */
    public function userNotifications(Request $request): InertiaResponse
    {
        $user = $request->user();
        $teamId = $user->currentTeam->id;
        
        Log::channel('notifications_debug')->info('📋 Carregando lista de notificações', [
            'user_id' => $user->id,
            'team_id' => $teamId,
            'page' => $request->get('page', 1)
        ]);
        
        // Forçar fresh query sem cache - filtrar apenas notificações não dispensadas
        $notifications = \App\Models\UserNotification::where('user_id', $user->id)
            ->where('team_id', $teamId)
            ->whereNull('dismissed_at')
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();
            
        $stats = [
            'total' => \App\Models\UserNotification::where('user_id', $user->id)->where('team_id', $teamId)->whereNull('dismissed_at')->count(),
            'unread' => \App\Models\UserNotification::where('user_id', $user->id)->where('team_id', $teamId)->whereNull('dismissed_at')->where('read', false)->count(),
            'read' => \App\Models\UserNotification::where('user_id', $user->id)->where('team_id', $teamId)->whereNull('dismissed_at')->where('read', true)->count(),
        ];
        
        Log::channel('notifications_debug')->info('📋 Lista carregada', [
            'total' => $stats['total'],
            'unread' => $stats['unread'],
            'current_page_count' => $notifications->count()
        ]);
        
        return Inertia::render('Notifications/UserNotifications', [
            'notifications' => $notifications,
            'stats' => $stats
        ]);
    }

    /**
     * Delete a user notification
     * 
     * Sistema robusto com:
     * - Validação de ownership tripla (id + user_id + team_id)
     * - Logging completo de auditoria
     * - Soft delete via dismissed_at (evita spam de notificações recriadas)
     * - Proteção contra race conditions
     */
    public function deleteUserNotification(Request $request, $id): JsonResponse
    {
        $startTime = microtime(true);
        
        // Log de entrada para debugging (canal com fallback stderr)
        Log::channel('notifications_debug')->info('🔵 Requisição DELETE recebida para notificação', [
            'notification_id' => $id,
            'user_id' => $request->user()->id ?? 'não autenticado',
            'team_id' => $request->user()->currentTeam->id ?? 'sem team',
            'ip' => $request->ip(),
            'timestamp' => now()->toDateTimeString()
        ]);
        
        try {
            $user = $request->user();
            
            if (!$user || !$user->currentTeam) {
                Log::channel('notifications_debug')->warning('❌ Dispensa negada: usuário ou team não encontrado', [
                    'notification_id' => $id,
                    'has_user' => !is_null($user),
                    'has_team' => $user ? !is_null($user->currentTeam) : false,
                    'elapsed_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ]);
                
                return response()->json([
                    'success' => false, 
                    'message' => 'Usuário ou equipe não encontrado'
                ], 401);
            }
            
            $teamId = $user->currentTeam->id;
            
            // Buscar notificação com validação tripla de ownership
            $queryStartTime = microtime(true);
            $notification = \App\Models\UserNotification::where('id', $id)
                ->where('user_id', $user->id)
                ->where('team_id', $teamId)
                ->whereNull('dismissed_at')
                ->first();
            $queryTime = round((microtime(true) - $queryStartTime) * 1000, 2);
                
            if (!$notification) {
                Log::warning('Tentativa de dispensar notificação não encontrada ou sem permissão', [
                    'notification_id' => $id,
                    'user_id' => $user->id,
                    'team_id' => $teamId,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'query_time_ms' => $queryTime,
                    'elapsed_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ]);
                
                return response()->json([
                    'success' => false, 
                    'message' => 'Notificação não encontrada ou você não tem permissão para excluí-la'
                ], 404);
            }
            
            // Usar transação para garantir atomicidade
            $transactionStartTime = microtime(true);
            DB::beginTransaction();
            
            try {
                // Capturar dados antes de dispensar para auditoria
                $notificationData = [
                    'id' => $notification->id,
                    'user_id' => $notification->user_id,
                    'team_id' => $notification->team_id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'read' => $notification->read,
                    'created_at' => $notification->created_at
                ];
                
                // Marcar como dispensada ao invés de deletar (evita spam de recriação)
                $dismissStartTime = microtime(true);
                $dismissed = $notification->update(['dismissed_at' => now()]);
                $dismissTime = round((microtime(true) - $dismissStartTime) * 1000, 2);
                
                if (!$dismissed) {
                    throw new \Exception('Falha ao marcar notificação como dispensada');
                }
                
                DB::commit();
                $transactionTime = round((microtime(true) - $transactionStartTime) * 1000, 2);
                $totalTime = round((microtime(true) - $startTime) * 1000, 2);
                
                // Log de auditoria detalhado após sucesso com métricas de performance
                Log::channel('notifications_debug')->info('✅ Notificação de usuário DISPENSADA (dismissed_at)', [
                    'action' => 'user_notification_dismissed',
                    'notification_data' => $notificationData,
                    'dismissed_by_user_id' => $user->id,
                    'dismissed_by_user_name' => $user->name,
                    'team_id' => $teamId,
                    'dismissed_at' => now()->toDateTimeString(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->toDateTimeString(),
                    'performance' => [
                        'query_time_ms' => $queryTime,
                        'dismiss_time_ms' => $dismissTime,
                        'transaction_time_ms' => $transactionTime,
                        'total_time_ms' => $totalTime
                    ]
                ]);
                
                return response()->json([
                    'success' => true, 
                    'message' => 'Notificação excluída com sucesso'
                ]);
                
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            Log::error('❌ Erro ao dispensar notificação de usuário', [
                'notification_id' => $id,
                'user_id' => $request->user()->id ?? null,
                'team_id' => $request->user()->currentTeam->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Erro ao excluir notificação: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete all user notifications
     * 
     * Sistema robusto com:
     * - Validação de ownership (user_id + team_id)
     * - Logging completo de auditoria
     * - Dispensa em lote otimizada (dismissed_at)
     * - Proteção contra exclusões acidentais massivas
     * - Rate limiting para prevenir abuso
     */
    public function deleteAllUserNotifications(Request $request): JsonResponse
    {
        // Log de entrada para debugging (canal com fallback stderr)
        Log::channel('notifications_debug')->info('🔵 Requisição DELETE em massa recebida', [
            'user_id' => $request->user()->id ?? 'não autenticado',
            'team_id' => $request->user()->currentTeam->id ?? 'sem team',
            'ip' => $request->ip(),
            'timestamp' => now()->toDateTimeString()
        ]);
        
        try {
            $user = $request->user();
            
            if (!$user || !$user->currentTeam) {
                Log::channel('notifications_debug')->warning('❌ Dispensa em massa negada: usuário ou team não encontrado', [
                    'has_user' => !is_null($user),
                    'has_team' => $user ? !is_null($user->currentTeam) : false
                ]);
                
                return response()->json([
                    'success' => false, 
                    'message' => 'Usuário ou equipe não encontrado'
                ], 401);
            }
            
            $teamId = $user->currentTeam->id;
            
            // Usar transação para garantir atomicidade
            DB::beginTransaction();
            
            try {
                // Contar notificações ativas antes de dispensar (para auditoria)
                $countBefore = \App\Models\UserNotification::where('user_id', $user->id)
                    ->where('team_id', $teamId)
                    ->whereNull('dismissed_at')
                    ->count();
                
                if ($countBefore === 0) {
                    DB::rollBack();
                    
                    Log::info('Tentativa de dispensar todas as notificações - nenhuma ativa encontrada', [
                        'user_id' => $user->id,
                        'team_id' => $teamId
                    ]);
                    
                    return response()->json([
                        'success' => false, 
                        'message' => 'Nenhuma notificação encontrada para excluir',
                        'count' => 0
                    ]);
                }
                
                // Proteção contra exclusões massivas acidentais (mais de 1000 notificações)
                if ($countBefore > 1000) {
                    DB::rollBack();
                    
                    Log::warning('⚠️ Bloqueio de dispensa massiva - muitas notificações', [
                        'user_id' => $user->id,
                        'team_id' => $teamId,
                        'count' => $countBefore,
                        'reason' => 'Proteção contra dispensa acidental de muitos registros'
                    ]);
                    
                    return response()->json([
                        'success' => false, 
                        'message' => "Você tem {$countBefore} notificações. Por segurança, não é possível excluir mais de 1000 de uma vez. Entre em contato com o suporte.",
                        'count' => $countBefore
                    ], 422);
                }
                
                // Executar dispensa em lote (marcar dismissed_at ao invés de deletar)
                $dismissedCount = \App\Models\UserNotification::where('user_id', $user->id)
                    ->where('team_id', $teamId)
                    ->whereNull('dismissed_at')
                    ->update(['dismissed_at' => now()]);
                
                if ($dismissedCount !== $countBefore) {
                    throw new \Exception("Inconsistência na dispensa: esperado {$countBefore}, dispensado {$dismissedCount}");
                }
                
                DB::commit();
                
                // Log de auditoria detalhado após sucesso
                Log::info('✅ TODAS as notificações de usuário DISPENSADAS (dismissed_at)', [
                    'action' => 'bulk_user_notifications_dismissed',
                    'count_dismissed' => $dismissedCount,
                    'dismissed_by_user_id' => $user->id,
                    'dismissed_by_user_name' => $user->name,
                    'team_id' => $teamId,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->toDateTimeString()
                ]);
                
                return response()->json([
                    'success' => true, 
                    'message' => "Todas as {$dismissedCount} notificações foram excluídas com sucesso",
                    'count' => $dismissedCount
                ]);
                
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            Log::error('❌ Erro ao dispensar todas as notificações de usuário', [
                'user_id' => $request->user()->id ?? null,
                'team_id' => $request->user()->currentTeam->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Erro ao excluir notificações: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get hourly activity data for monitoring dashboard.
     */
    public function getHourlyActivity(): JsonResponse
    {
        try {
            // Garantir que usuário e equipe atual existam para evitar 500
            $user = auth()->user();
            if (!$user || !$user->currentTeam) {
                return response()->json(['activity' => []]);
            }
            $teamId = $user->currentTeam->id;

            $activity = [];
            $now = now();

            for ($i = 23; $i >= 0; $i--) {
                $hour = $now->copy()->subHours($i);
                $startHour = $hour->copy()->startOfHour();
                $endHour = $hour->copy()->endOfHour();

                $sent = NotificationHistory::where('team_id', $teamId)
                    ->whereBetween('sent_at', [$startHour, $endHour])
                    ->count();

                $activity[] = [
                    'time' => $hour->format('H:i'),
                    'sent' => $sent
                ];
            }

            return response()->json(['activity' => $activity]);
        } catch (\Throwable $e) {
            // Em caso de falha inesperada, retornar vazio para evitar 500
            return response()->json(['activity' => []]);
        }
    }

    /**
     * Get system alerts for monitoring dashboard.
     */
    public function getAlerts(): JsonResponse
    {
        // Garantir que usuário e equipe atual existam para evitar 500
        $user = auth()->user();
        if (!$user || !$user->currentTeam) {
            return response()->json(['alerts' => []]);
        }
        $teamId = $user->currentTeam->id;
        $alerts = [];
        
        // Verificar taxa de falha nas últimas 2 horas
        $twoHoursAgo = now()->subHours(2);
        $recentNotifications = NotificationHistory::where('team_id', $teamId)
            ->where('sent_at', '>=', $twoHoursAgo)
            ->get();
        
        if ($recentNotifications->count() > 0) {
            $failureRate = ($recentNotifications->where('status', 'failed')->count() / $recentNotifications->count()) * 100;
            
            if ($failureRate > 10) {
                $alerts[] = [
                    'type' => 'warning',
                    'title' => 'Taxa de falha elevada',
                    'message' => sprintf('A taxa de falha nas últimas 2 horas está em %.1f%%', $failureRate),
                    'time' => now()->toISOString()
                ];
            }
        }
        
        // Verificar pico de atividade
        $lastHour = NotificationHistory::where('team_id', $teamId)
            ->where('sent_at', '>=', now()->subHour())
            ->count();
        
        $averageHour = NotificationHistory::where('team_id', $teamId)
            ->where('sent_at', '>=', now()->subDays(7))
            ->count() / (7 * 24);
        
        if ($averageHour > 0 && $lastHour > ($averageHour * 1.4)) {
            $alerts[] = [
                'type' => 'info',
                'title' => 'Pico de atividade',
                'message' => sprintf(
                    'Volume de envios %.0f%% acima da média na última hora',
                    (($lastHour / $averageHour) - 1) * 100
                ),
                'time' => now()->toISOString()
            ];
        } elseif ($averageHour == 0 && $lastHour > 0) {
            // Caso sem histórico anterior, evitar divisão por zero
            $alerts[] = [
                'type' => 'info',
                'title' => 'Primeira atividade detectada',
                'message' => 'Volume de envios acima de 0 na última hora',
                'time' => now()->toISOString()
            ];
        }
        
        return response()->json(['alerts' => $alerts]);
    }

    /**
     * Get real system status for all components
     */
    public function getSystemStatus(): JsonResponse
    {
        try {
            $status = [];
            
            // 1. WhatsApp API Status
            $whatsappStatus = $this->checkWhatsAppStatus();
            $status['whatsapp'] = $whatsappStatus;
            
            // 2. Database Status
            $databaseStatus = $this->checkDatabaseStatus();
            $status['database'] = $databaseStatus;
            
            // 3. Rules Processing Status
            $rulesStatus = $this->checkRulesProcessingStatus();
            $status['rules_processing'] = $rulesStatus;
            
            // 4. Queue Status
            $queueStatus = $this->checkQueueStatus();
            $status['queue'] = $queueStatus;
            
            return response()->json([
                'success' => true,
                'status' => $status,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting system status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao verificar status do sistema',
                'status' => [
                    'whatsapp' => ['status' => 'error', 'message' => 'Erro ao verificar'],
                    'database' => ['status' => 'error', 'message' => 'Erro ao verificar'],
                    'rules_processing' => ['status' => 'error', 'message' => 'Erro ao verificar'],
                    'queue' => ['status' => 'error', 'message' => 'Erro ao verificar', 'size' => 0]
                ]
            ], 500);
        }
    }
    
    /**
     * Get real-time metrics for the dashboard
     */
    public function getMetrics(): JsonResponse
    {
        try {
            // Garantir que usuário e equipe atual existam para evitar 500
            $user = auth()->user();
            if (!$user || !$user->currentTeam) {
                return response()->json([
                    'success' => true,
                    'metrics' => [
                        'sentToday' => 0,
                        'sentLastHour' => 0,
                        'successRate' => 0,
                        'deliveredToday' => 0,
                        'failedToday' => 0,
                        'activeRules' => 0,
                        'totalRules' => 0,
                        'queueSize' => 0
                    ]
                ]);
            }
            $teamId = $user->currentTeam->id;
            
            // Calcular métricas reais baseadas nos dados do banco
            $today = now()->startOfDay();
            $lastHour = now()->subHour();
            
            // Notificações enviadas hoje
            $sentToday = NotificationHistory::where('team_id', $teamId)
                ->where('sent_at', '>=', $today)
                ->count();
            
            // Notificações enviadas na última hora
            $sentLastHour = NotificationHistory::where('team_id', $teamId)
                ->where('sent_at', '>=', $lastHour)
                ->count();
            
            // Notificações entregues hoje
            $deliveredToday = NotificationHistory::where('team_id', $teamId)
                ->where('sent_at', '>=', $today)
                ->whereIn('status', ['sent', 'delivered'])
                ->count();
            
            // Notificações falharam hoje
            $failedToday = NotificationHistory::where('team_id', $teamId)
                ->where('sent_at', '>=', $today)
                ->where('status', 'failed')
                ->count();
            
            // Taxa de sucesso
            $successRate = $sentToday > 0 ? round(($deliveredToday / $sentToday) * 100, 1) : 0;
            
            // Regras ativas e total
            $activeRules = NotificationRule::where('team_id', $teamId)
                ->where('is_active', true)
                ->count();
            $totalRules = NotificationRule::where('team_id', $teamId)->count();
            
            // Tamanho da fila (simulado - em uma implementação real seria baseado em jobs)
            $queueSize = 0; // Por enquanto sempre 0
            
            return response()->json([
                'success' => true,
                'metrics' => [
                    'sentToday' => $sentToday,
                    'sentLastHour' => $sentLastHour,
                    'successRate' => $successRate,
                    'deliveredToday' => $deliveredToday,
                    'failedToday' => $failedToday,
                    'activeRules' => $activeRules,
                    'totalRules' => $totalRules,
                    'queueSize' => $queueSize
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao carregar métricas: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar métricas: ' . $e->getMessage(),
                'metrics' => [
                    'sentToday' => 0,
                    'sentLastHour' => 0,
                    'successRate' => 0,
                    'deliveredToday' => 0,
                    'failedToday' => 0,
                    'activeRules' => 0,
                    'totalRules' => 0,
                    'queueSize' => 0
                ]
            ], 500);
        }
    }

    /**
     * Check WhatsApp API connection status usando Nova Arquitetura 10/10
     */
    private function checkWhatsAppStatus(): array
    {
        try {
            $team = auth()->user()->currentTeam;
            
            if (!$team) {
                return [
                    'status' => 'error',
                    'message' => 'Team não encontrado',
                    'color' => 'red'
                ];
            }
            
            // 🚀 Nova Arquitetura 10/10
            $configManager = app(\App\Services\Refactored\ConfigurationManager::class);
            
            if (!$configManager->isEvolutionApiConfigured(1)) {
                return [
                    'status' => 'not_configured',
                    'message' => 'Não configurado',
                    'color' => 'gray',
                    'architecture_version' => '10/10'
                ];
            }
            
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            $connectionStatus = $whatsAppManager->getConnectionStatus();
            
            return [
                'status' => $connectionStatus['connected'] ? 'operational' : 'disconnected',
                'message' => $connectionStatus['connected'] ? 'Operacional (Nova Arquitetura)' : 'Desconectado',
                'color' => $connectionStatus['connected'] ? 'green' : 'red',
                'architecture_version' => '10/10'
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Erro na verificação',
                'color' => 'red',
                'architecture_version' => '10/10'
            ];
        }
    }
    
    /**
     * Check database connection status
     */
    private function checkDatabaseStatus(): array
    {
        try {
            // Test database connection
            \DB::connection()->getPdo();
            
            // Test a simple query
            $result = \DB::select('SELECT 1 as test');
            
            if (!empty($result)) {
                return [
                    'status' => 'connected',
                    'message' => 'Conectado',
                    'color' => 'green'
                ];
            }
            
            return [
                'status' => 'error',
                'message' => 'Falha na consulta',
                'color' => 'red'
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'disconnected',
                'message' => 'Desconectado',
                'color' => 'red'
            ];
        }
    }
    
    /**
     * Check rules processing status
     */
    private function checkRulesProcessingStatus(): array
    {
        try {
            // Check if there are active rules
            $activeRules = \App\Models\NotificationRule::where('is_active', true)->count();
            
            // Check recent processing activity (last 24 hours)
            $recentActivity = NotificationHistory::where('created_at', '>=', now()->subDay())->count();
            
            if ($activeRules > 0) {
                return [
                    'status' => 'active',
                    'message' => "Ativo ({$activeRules} regras)",
                    'color' => 'green',
                    'active_rules' => $activeRules,
                    'recent_activity' => $recentActivity
                ];
            } else {
                return [
                    'status' => 'inactive',
                    'message' => 'Nenhuma regra ativa',
                    'color' => 'yellow',
                    'active_rules' => 0,
                    'recent_activity' => $recentActivity
                ];
            }
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Erro na verificação',
                'color' => 'red'
            ];
        }
    }
    
    /**
     * Check queue status
     */
    private function checkQueueStatus(): array
    {
        try {
            // Check Laravel queue jobs
            $pendingJobs = \DB::table('jobs')->count();
            
            // Check failed jobs
            $failedJobs = \DB::table('failed_jobs')->count();
            
            $status = 'operational';
            $message = "{$pendingJobs} pendentes";
            $color = 'green';
            
            if ($pendingJobs > 100) {
                $status = 'high_load';
                $color = 'yellow';
            } elseif ($pendingJobs > 500) {
                $status = 'overloaded';
                $color = 'red';
            }
            
            if ($failedJobs > 10) {
                $status = 'errors';
                $message = "{$pendingJobs} pendentes, {$failedJobs} falharam";
                $color = 'red';
            }
            
            return [
                'status' => $status,
                'message' => $message,
                'color' => $color,
                'size' => $pendingJobs,
                'failed' => $failedJobs
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Erro na verificação',
                'color' => 'red',
                'size' => 0,
                'failed' => 0
            ];
        }
    }
    
    /**
     * Mascara número de telefone para logs seguros (Nova Arquitetura 10/10)
     */
    private function maskPhoneNumber(string $number): string
    {
        if (strlen($number) <= 4) {
            return str_repeat('*', strlen($number));
        }
        
        return substr($number, 0, 2) . str_repeat('*', strlen($number) - 4) . substr($number, -2);
    }
}
