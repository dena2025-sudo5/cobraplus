<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\FinancialTransaction;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Product;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $user = Auth::user();
        
        // Verificar se o usuário tem uma equipe atual
        if (!$user->currentTeam) {
            Log::error('Dashboard: Usuário sem currentTeam definido', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'current_team_id' => $user->current_team_id,
                'teams_count' => $user->teams()->count()
            ]);
            
            // Se o usuário tem equipes, definir a primeira como current
            $firstTeam = $user->teams()->first();
            if ($firstTeam) {
                $user->update(['current_team_id' => $firstTeam->id]);
                $user->refresh(); // Recarregar o modelo
                Log::info('Dashboard: currentTeam corrigido automaticamente', [
                    'user_id' => $user->id,
                    'new_current_team_id' => $firstTeam->id
                ]);
            } else {
                // Se não tem equipes, redirecionar para criar equipe ou área apropriada
                Log::error('Dashboard: Usuário sem equipes - redirecionando', [
                    'user_id' => $user->id,
                    'user_email' => $user->email
                ]);
                return redirect()->route('register')->with('error', 
                    'Sua conta não está configurada corretamente. Entre em contato com o suporte.');
            }
        }
        
        $teamId = $user->currentTeam->id;
        
        // Obter filtro de período (padrão: mês atual)
        $period = $request->get('period', 'current_month');
        
        Log::info('Dashboard acessado', [
            'user_email' => $user->email,
            'user_id' => $user->id,
            'team_id' => $teamId,
            'team_name' => $user->currentTeam->name,
            'period_filter' => $period
        ]);

        // Atualizar status em atraso
        FinancialTransaction::updateOverdueStatuses();
        
        // === ESTATÍSTICAS FINANCEIRAS ===
        $financialStats = $this->getFinancialStats($teamId, $period);
        
        // === ESTATÍSTICAS DE VENDAS ===
        $salesStats = $this->getSalesStats($teamId, $period);
        
        // === ESTATÍSTICAS DE CLIENTES ===
        $customerStats = $this->getCustomerStats($teamId, $period);
        
        // === ESTATÍSTICAS DE PRODUTOS ===
        $productStats = $this->getProductStats($teamId);
        
        // === ESTATÍSTICAS DE MENSALIDADES ===
        $monthlyStats = $this->getMonthlyStats($teamId, $period);
        
        // === DADOS PARA GRÁFICOS ===
        $chartData = $this->getChartData($teamId);
        
        // === ATIVIDADES RECENTES ===
        $recentActivities = $this->getRecentActivities($teamId);

        // Verificar se é um super-admin acessando um tenant
        $isSuperAdminAccess = session('original_team_id') && $user->hasRole('super-admin');
        
        return Inertia::render('MobileDashboard', [
            'financial' => $financialStats,
            'sales' => $salesStats,
            'customers' => $customerStats,
            'products' => $productStats,
            'monthly' => $monthlyStats,
            'charts' => $chartData,
            'activities' => $recentActivities,
            'currentPeriod' => $period,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'team' => $user->currentTeam->name
            ],
            'superAdminAccess' => $isSuperAdminAccess,
            'superAdminContext' => session('super_admin_context', false)
        ]);
    }

    private function getFinancialStats($teamId, $period = 'current_month')
    {
        $receivablesQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable');
            
        $payablesQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'payable');
        
        // LÓGICA CORRETA: Total = Pendente + Pago + Em Atraso (mesmo período de due_date)
        if ($period === 'current_month') {
            $thisMonth = Carbon::now()->startOfMonth();
            $thisMonthEnd = Carbon::now()->endOfMonth();
            
            // Para receivables: filtrar por due_date no mês atual
            $receivablesQuery->whereBetween('due_date', [$thisMonth, $thisMonthEnd]);
            $payablesQuery->whereBetween('due_date', [$thisMonth, $thisMonthEnd]);
        }
        // Para 'all_data', não aplicamos filtro de data

        $receivables = $receivablesQuery
            ->selectRaw('
                COUNT(*) as total_count,
                SUM(amount) as total_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as overdue_amount,
                COUNT(CASE WHEN status = ? THEN 1 END) as overdue_count
            ', ['pending', 'paid', 'overdue', 'overdue'])
            ->first();

        $payables = $payablesQuery
            ->selectRaw('
                COUNT(*) as total_count,
                SUM(amount) as total_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as pending_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as overdue_amount
            ', ['pending', 'paid', 'overdue'])
            ->first();

        // Calcular atraso de meses anteriores (apenas para current_month)
        $overdueFromPreviousMonths = 0;
        if ($period === 'current_month') {
            $thisMonth = Carbon::now()->startOfMonth();
            $overdueFromPreviousMonths = FinancialTransaction::where('team_id', $teamId)
                ->where('type', 'receivable')
                ->where('due_date', '<', $thisMonth)
                ->whereIn('status', ['pending', 'overdue'])
                ->sum('amount');
        }

        return [
            'receivables' => [
                'total' => $receivables->total_amount ?? 0,
                'pending' => $receivables->pending_amount ?? 0,
                'paid' => $receivables->paid_amount ?? 0,
                'overdue' => $receivables->overdue_amount ?? 0,
                'overdue_previous_months' => $overdueFromPreviousMonths,
                'overdue_count' => $receivables->overdue_count ?? 0,
                'count' => $receivables->total_count ?? 0
            ],
            'payables' => [
                'total' => $payables->total_amount ?? 0,
                'pending' => $payables->pending_amount ?? 0,
                'paid' => $payables->paid_amount ?? 0,
                'overdue' => $payables->overdue_amount ?? 0,
                'count' => $payables->total_count ?? 0
            ]
        ];
    }

    private function getSalesStats($teamId, $period = 'current_month')
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        $todaySalesQuery = Sale::query()->where('team_id', $teamId);
        $monthSalesQuery = Sale::query()->where('team_id', $teamId);
        
        if ($period === 'current_month') {
            $todaySales = $todaySalesQuery
                ->whereDate('created_at', $today)
                ->selectRaw('COUNT(*) as count, SUM(total) as total')
                ->first();

            $monthSales = $monthSalesQuery
                ->where('created_at', '>=', $thisMonth)
                ->selectRaw('COUNT(*) as count, SUM(total) as total')
                ->first();
        } else {
            // Para 'all_data', mostramos todas as vendas
            $todaySales = $todaySalesQuery
                ->whereDate('created_at', $today)
                ->selectRaw('COUNT(*) as count, SUM(total) as total')
                ->first();

            $monthSales = $monthSalesQuery
                ->selectRaw('COUNT(*) as count, SUM(total) as total')
                ->first();
        }

        $lastMonthSales = Sale::query()
            ->where('team_id', $teamId)
            ->whereBetween('created_at', [$lastMonth, $lastMonthEnd])
            ->selectRaw('SUM(total) as total')
            ->first();

        $growth = 0;
        if ($lastMonthSales->total > 0) {
            $growth = (($monthSales->total - $lastMonthSales->total) / $lastMonthSales->total) * 100;
        }

        return [
            'today' => [
                'count' => $todaySales->count ?? 0,
                'total' => $todaySales->total ?? 0
            ],
            'month' => [
                'count' => $monthSales->count ?? 0,
                'total' => $monthSales->total ?? 0
            ],
            'growth' => round($growth, 1)
        ];
    }

    private function getCustomerStats($teamId, $period = 'current_month')
    {
        $total = Customer::query()->where('team_id', $teamId)->count();
        $active = Customer::query()->where('team_id', $teamId)->where('status', 'active')->count();
        
        if ($period === 'current_month') {
            $newThisMonth = Customer::query()
                ->where('team_id', $teamId)
                ->where('created_at', '>=', Carbon::now()->startOfMonth())
                ->count();
        } else {
            // Para 'all_data', mostramos todos os clientes como "novos"
            $newThisMonth = $total;
        }

        return [
            'total' => $total,
            'active' => $active,
            'new_this_month' => $newThisMonth
        ];
    }

    private function getProductStats($teamId)
    {
        $total = Product::query()->where('team_id', $teamId)->count();
        $lowStock = Product::query()
            ->where('team_id', $teamId)
            ->whereRaw('stock_quantity <= min_stock')
            ->count();

        return [
            'total' => $total,
            'low_stock' => $lowStock
        ];
    }

    private function getChartData($teamId)
    {
        // Dados para gráfico de receita projetada vs recebida dos últimos 12 meses
        $salesChart = [];
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'
        ];
        
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            
            // Receita projetada (baseada em due_date - todas as transações do mês)
            $projected = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'receivable')
                ->whereYear('due_date', $date->year)
                ->whereMonth('due_date', $date->month)
                ->sum('amount');
            
            // Receita recebida (baseada em updated_at - apenas transações pagas no mês)
            $received = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'receivable')
                ->where('status', 'paid')
                ->whereYear('updated_at', $date->year)
                ->whereMonth('updated_at', $date->month)
                ->sum('amount');
            
            $salesChart[] = [
                'month' => $monthNames[$date->month] . '/' . $date->year,
                'projected' => $projected,
                'received' => $received
            ];
        }

        // Dados para gráfico de contas a receber vs contas a pagar
        $financialChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            
            $receivables = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'receivable')
                ->whereYear('due_date', $date->year)
                ->whereMonth('due_date', $date->month)
                ->sum('amount');
                
            $payables = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'payable')
                ->whereYear('due_date', $date->year)
                ->whereMonth('due_date', $date->month)
                ->sum('amount');
            
            $financialChart[] = [
                'month' => $date->format('M/Y'),
                'receivables' => $receivables,
                'payables' => $payables
            ];
        }

        return [
            'sales' => $salesChart,
            'financial' => $financialChart
        ];
    }

    private function getRecentActivities($teamId)
    {
        $activities = collect();

        // Vendas recentes
        $recentSales = Sale::query()
            ->where('team_id', $teamId)
            ->with('customer')
            ->latest()
            ->limit(3)
            ->get()
            ->map(function ($sale) {
                return [
                    'type' => 'sale',
                    'title' => 'Nova venda realizada',
                    'description' => "Cliente: " . ($sale->customer->name ?? 'N/A'),
                    'amount' => $sale->total,
                    'date' => $sale->created_at,
                    'icon' => 'fas fa-shopping-cart',
                    'color' => 'emerald'
                ];
            });

        // Pagamentos recentes
        $recentPayments = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('status', 'paid')
            ->with('customer')
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->map(function ($payment) {
                return [
                    'type' => 'payment',
                    'title' => 'Pagamento recebido',
                    'description' => "Cliente: " . ($payment->customer->name ?? 'N/A'),
                    'amount' => $payment->amount,
                    'date' => $payment->updated_at,
                    'icon' => 'fas fa-credit-card',
                    'color' => 'blue'
                ];
            });

        // Novos clientes
        $newCustomers = Customer::query()
            ->where('team_id', $teamId)
            ->latest()
            ->limit(2)
            ->get()
            ->map(function ($customer) {
                return [
                    'type' => 'customer',
                    'title' => 'Novo cliente cadastrado',
                    'description' => $customer->name,
                    'amount' => null,
                    'date' => $customer->created_at,
                    'icon' => 'fas fa-user-plus',
                    'color' => 'purple'
                ];
            });

        return $activities
            ->merge($recentSales)
            ->merge($recentPayments)
            ->merge($newCustomers)
            ->sortByDesc('date')
            ->take(8)
            ->values();
    }

    private function getMonthlyStats($teamId, $period = 'current_month')
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $thisMonthEnd = Carbon::now()->endOfMonth();

        // Recebidos hoje (sempre hoje, independente do filtro)
        $receivedToday = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where('status', 'paid')
            ->whereDate('updated_at', $today)
            ->sum('amount');

        // Total recebido no mês ou no ano
        if ($period === 'current_month') {
            $totalReceivedThisMonth = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'receivable')
                ->where('status', 'paid')
                ->whereBetween('updated_at', [$thisMonth, $thisMonthEnd])
                ->sum('amount');
        } else {
            // Para 'all_data', mostrar recebimentos do ano atual
            $thisYear = Carbon::now()->startOfYear();
            $totalReceivedThisMonth = FinancialTransaction::query()
                ->where('team_id', $teamId)
                ->where('type', 'receivable')
                ->where('status', 'paid')
                ->where('updated_at', '>=', $thisYear)
                ->sum('amount');
        }

        // Total em atraso (valor) - valores vencidos e pendentes com data vencida
        $totalOverdue = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where(function($query) {
                $query->where('status', 'overdue')
                      ->orWhere(function($subQuery) {
                          $subQuery->where('status', 'pending')
                                   ->where('due_date', '<', Carbon::now());
                      });
            })
            ->sum('amount');

        // Lista de clientes em atraso (para tooltip)
        $overdueCustomers = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where(function($query) {
                $query->where('status', 'overdue')
                      ->orWhere(function($subQuery) {
                          $subQuery->where('status', 'pending')
                                   ->where('due_date', '<', Carbon::now());
                      });
            })
            ->with('customer:id,name')
            ->select('customer_id', \DB::raw('SUM(amount) as total_amount'), \DB::raw('COUNT(*) as installments_count'), \DB::raw('MIN(due_date) as oldest_due_date'))
            ->groupBy('customer_id')
            ->orderByDesc('total_amount')
            ->limit(10)
            ->get()
            ->map(function($item) {
                return [
                    'customer_name' => $item->customer->name ?? 'Cliente não identificado',
                    'total_amount' => $item->total_amount,
                    'installments_count' => $item->installments_count,
                    'oldest_due_date' => $item->oldest_due_date,
                    'days_overdue' => (int) Carbon::parse($item->oldest_due_date)->diffInDays(Carbon::now())
                ];
            });

        // Parcelas em atraso (quantidade) - parcelas vencidas e pendentes com data vencida
        $overdueInstallments = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where(function($query) {
                $query->where('status', 'overdue')
                      ->orWhere(function($subQuery) {
                          $subQuery->where('status', 'pending')
                                   ->where('due_date', '<', Carbon::now());
                      });
            })
            ->count();

        // A receber no mês ou todos os dados
        $toReceiveQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->whereIn('status', ['pending', 'overdue']);
            
        if ($period === 'current_month') {
            $toReceiveThisMonth = $toReceiveQuery
                ->whereBetween('due_date', [$thisMonth, $thisMonthEnd])
                ->sum('amount');
        } else {
            // Para 'all_data', incluir cobranças vencidas de qualquer período
            $toReceiveThisMonth = $toReceiveQuery->sum('amount');
        }

        // Total de clientes cadastrados
        if ($period === 'current_month') {
            $totalCustomers = Customer::query()
                ->where('team_id', $teamId)
                ->where('created_at', '>=', $thisMonth)
                ->count();
        } else {
            $totalCustomers = Customer::query()
                ->where('team_id', $teamId)
                ->count();
        }

        // Cobranças ativas
        $activeChargesQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->whereIn('status', ['pending', 'overdue']);
            
        if ($period === 'current_month') {
            $activeCharges = $activeChargesQuery
                ->whereBetween('due_date', [$thisMonth, $thisMonthEnd])
                ->count();
        } else {
            $activeCharges = $activeChargesQuery->count();
        }

        // Mensalidades em aberto
        $openMonthlyQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where('is_recurring', true)
            ->whereIn('status', ['pending', 'overdue']);
            
        if ($period === 'current_month') {
            $openMonthlyPayments = $openMonthlyQuery
                ->whereBetween('due_date', [$thisMonth, $thisMonthEnd])
                ->count();
        } else {
            $openMonthlyPayments = $openMonthlyQuery->count();
        }

        // Mensalidades pagas (filtrar por data de pagamento, não vencimento)
        $paidMonthlyQuery = FinancialTransaction::query()
            ->where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where('is_recurring', true)
            ->where('status', 'paid');
            
        if ($period === 'current_month') {
            $paidMonthlyPayments = $paidMonthlyQuery
                ->whereBetween('updated_at', [$thisMonth, $thisMonthEnd])
                ->count();
        } else {
            $paidMonthlyPayments = $paidMonthlyQuery->count();
        }

        return [
            'received_today' => $receivedToday,
            'total_received_this_month' => $totalReceivedThisMonth,
            'total_overdue' => $totalOverdue,
            'overdue_customers' => $overdueCustomers,
            'overdue_installments' => $overdueInstallments,
            'to_receive_this_month' => $toReceiveThisMonth,
            'total_customers' => $totalCustomers,
            'active_charges' => $activeCharges,
            'open_monthly_payments' => $openMonthlyPayments,
            'paid_monthly_payments' => $paidMonthlyPayments
        ];
    }
}