<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Carbon\Carbon;

class FinancialController extends Controller
{

    public function index(Request $request)
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Atualizar status em atraso
        FinancialTransaction::updateOverdueStatuses();

        $query = FinancialTransaction::with(['customer', 'product', 'supplier'])
            ->where('team_id', $teamId)
            ->orderBy('due_date')
            ->orderByDesc('created_at');

        // Filtros
        if ($request->filled('type')) {
            // Para statement (extrato), mostramos todas as transações
            if ($request->type !== 'statement') {
                $query->where('type', $request->type);
            }
        }

        // Filtro de status com suporte a arrays e tabs específicas
        if ($request->filled('status')) {
            if (is_array($request->status)) {
                $query->whereIn('status', $request->status);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Filtro por tab específica (melhora a funcionalidade per_page)
        if ($request->filled('tab')) {
            switch ($request->tab) {
                case 'receivable':
                    $query->where('type', 'receivable')
                          ->where(function($q) {
                              // Incluir pending e overdue
                              $q->whereIn('status', ['pending', 'overdue'])
                                // OU contas pagas nas últimas 24 horas
                                ->orWhere(function($subq) {
                                    $subq->where('status', 'paid')
                                         ->where('paid_at', '>=', Carbon::now()->subHours(24));
                                });
                          });
                    break;
                case 'receivable-history':
                    $query->where('type', 'receivable')->where('status', 'paid')
                          ->reorder('paid_at', 'asc')->orderBy('id', 'asc');
                    break;
                case 'payable':
                    $query->where('type', 'payable')
                          ->whereIn('status', ['pending', 'overdue'])
                          ->whereNotNull('customer_id')
                          ->whereNull('supplier_id');
                    break;
                case 'payable-history':
                    $query->where('type', 'payable')->where('status', 'paid');
                    break;
                case 'payable-suppliers':
                    $query->where('type', 'payable')
                          ->whereIn('status', ['pending', 'overdue'])
                          ->whereNotNull('supplier_id')
                          ->whereNull('customer_id');
                    break;
                case 'statement':
                    // Para extrato, mostramos apenas transações pagas ordenadas por data (DESC)
                    $query->where('status', 'paid')->reorder('due_date', 'desc')->orderByDesc('created_at');
                    break;
            }
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('month') && $request->filled('year')) {
            // Para receivable-history, filtrar por data de pagamento ao invés de vencimento
            if ($request->filled('tab') && $request->tab === 'receivable-history') {
                $query->whereMonth('paid_at', $request->month)
                      ->whereYear('paid_at', $request->year);
            } else {
                $query->byMonth($request->month, $request->year);
            }
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('customer', function ($subq) use ($request) {
                    $subq->where('name', 'like', '%' . $request->search . '%');
                })->orWhereHas('product', function ($subq) use ($request) {
                    $subq->where('name', 'like', '%' . $request->search . '%');
                })->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Obter quantidade por página (padrão 15, máximo 100)
        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 50, 100], true) ? $perPage : 15;
        
        // PAGINAÇÃO POR CLIENTE para tab=receivable
        if ($request->filled('tab') && $request->tab === 'receivable') {
            $transactions = $this->paginateByCustomer($query, $perPage, $request);
        } else {
            // Paginação direta das transações (outras abas)
            $transactions = $query->paginate($perPage);
            
            // Preservar TODOS os parâmetros da query string (mesmo approach do paginateByCustomer)
            $transactions->appends($request->query());
        }

        // Estatísticas mensais
        $stats = $this->getFinancialStats($teamId, $request);
        
        // Estatísticas anuais (sem filtros de mês)
        $yearlyStats = $this->getYearlyFinancialStats($teamId);

        // Dados para filtros
        $customers = Customer::where('team_id', $teamId)->select('id', 'name')->get();
        $products = Product::where('team_id', $teamId)->select('id', 'name')->get();
        $suppliers = Supplier::where('team_id', $teamId)->where('status', 'active')->select('id', 'name')->get();
        
        // Categorias para filtro
        $categories = FinancialTransaction::forTeam($teamId)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return Inertia::render('Financial/Index', [
            'transactions' => $transactions,
            'customers' => $customers,
            'products' => $products,
            'suppliers' => $suppliers,
            'categories' => $categories,
            'stats' => $stats,
            'yearlyStats' => $yearlyStats,
            'filters' => $request->only(['type', 'status', 'customer_id', 'supplier_id', 'category', 'month', 'year', 'search', 'per_page', 'tab']),
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'message' => session('message'),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $customers = Customer::where('team_id', $teamId)->where('status', 'active')->select('id', 'name')->get();
        $products = Product::where('team_id', $teamId)->where('is_active', true)->select('id', 'name', 'price')->get();
        $suppliers = Supplier::where('team_id', $teamId)->where('status', 'active')->select('id', 'name')->get();

        return Inertia::render('Financial/Create', [
            'customers' => $customers,
            'products' => $products,
            'suppliers' => $suppliers,
            'type' => $request->get('type', 'receivable'),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'product_id' => 'nullable|exists:products,id',
            'type' => 'required|in:receivable,payable',
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date_format:Y-m-d',
            'description' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:100',
            'payment_method' => 'nullable|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'installments' => 'nullable|integer|min:1|max:240',
            'quantidade_mensalidades' => 'nullable|integer|min:1|max:240',
            'ciclo_cobranca' => 'nullable|in:dias,meses,anos',
            'intervalo_cobranca' => 'nullable|integer|min:1|max:365',
        ]);

        // Validar relacionamentos baseado no tipo de transação
        if ($validated['type'] === 'receivable' && empty($validated['customer_id'])) {
            return back()->withErrors(['customer_id' => 'Cliente é obrigatório para contas a receber.']);
        }
        
        if ($validated['type'] === 'payable') {
            // Verificar se ambos estão preenchidos (não permitido)
            if (!empty($validated['customer_id']) && !empty($validated['supplier_id'])) {
                return back()->withErrors([
                    'customer_id' => 'Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.',
                    'supplier_id' => 'Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.'
                ]);
            }
            
            // Verificar se nenhum está preenchido (não permitido)
            if (empty($validated['customer_id']) && empty($validated['supplier_id'])) {
                return back()->withErrors(['supplier_id' => 'Para contas a pagar, é obrigatório informar um cliente OU um fornecedor.']);
            }
        }

        // Verificar se o cliente pertence à equipe (se fornecido)
        if (!empty($validated['customer_id'])) {
            Customer::where('team_id', $teamId)->findOrFail($validated['customer_id']);
        }
        
        // Verificar se o fornecedor pertence à equipe (se fornecido)
        if (!empty($validated['supplier_id'])) {
            Supplier::where('team_id', $teamId)->findOrFail($validated['supplier_id']);
        }

        // Verificar se o produto pertence à equipe (se fornecido)
        if ($validated['product_id']) {
            Product::where('team_id', $teamId)->findOrFail($validated['product_id']);
        }

        // Verificar se é cobrança recorrente ou parcelamento
        $isRecurring = !empty($validated['quantidade_mensalidades']) && 
                      !empty($validated['ciclo_cobranca']) && 
                      !empty($validated['intervalo_cobranca']);
                      
        $isInstallments = !empty($validated['installments']) && $validated['installments'] > 1;

        $team = $user->currentTeam;
        
        // Chave de idempotência estável (sem time())
        $idempotencyKey = $request->header('X-Idempotency-Key', 'transaction_' . md5(
            $team->id . 
            ($validated['description'] ?? '') . 
            ($validated['amount'] ?? '') . 
            ($validated['due_date'] ?? '') .
            ($validated['customer_id'] ?? '')
        ));

        try {
            DB::transaction(function() use ($validated, $team, $teamId, $idempotencyKey, $isRecurring, &$transaction) {
                // 1. PRIMEIRO: Checar quota para UMA transação inicial
                $quotaService = app(\App\Services\PlanQuotaService::class);
                $quotaCheck = $quotaService->checkAndIncrement($team, 'transactions', 1, $idempotencyKey);
                
                if (!$quotaCheck['success']) {
                    throw new \Exception($quotaCheck['message'] ?? 'Limite de transações do plano excedido');
                }
                
                // 2. DEPOIS: Criar transação principal
                $transaction = FinancialTransaction::create([
                    ...$validated,
                    'team_id' => $teamId,
                    'status' => Carbon::parse($validated['due_date'])->isPast() ? 'overdue' : 'pending',
                    'is_recurring' => $isRecurring,
                    'installment_number' => $isRecurring ? 1 : null,
                ]);
            });
            
            // 3. Criar parcelas DEPOIS, uma por vez, com quota individual
            try {
                if ($isRecurring) {
                    $this->generateRecurringTransactions($transaction, $validated, $team);
                    $message = "Cobrança recorrente criada com sucesso! Foram geradas {$validated['quantidade_mensalidades']} parcelas.";
                } elseif ($isInstallments) {
                    $this->createInstallments($validated, $transaction, $team);
                    $message = "Conta parcelada criada com sucesso! Foram geradas {$validated['installments']} parcelas.";
                } else {
                    $message = 'Lançamento financeiro criado com sucesso!';
                }
            } catch (\Exception $e) {
                Log::error('FinancialController: Erro ao criar parcelas, fazendo rollback da transação pai', [
                    'parent_transaction_id' => $transaction->id,
                    'error' => $e->getMessage()
                ]);
                
                $transaction->delete();
                
                throw $e;
            }
            
            $redirectParams = [
                'type' => $validated['type'],
            ];
            
            if ($request->has('tab')) {
                $redirectParams['tab'] = $request->input('tab');
            }
            
            if ($request->has('per_page')) {
                $redirectParams['per_page'] = $request->input('per_page');
            }
            
            return redirect()->route('financial.index', $redirectParams)
                ->with('success', $message);
                
        } catch (\Exception $e) {
            $redirectParams = [
                'type' => $validated['type'] ?? 'receivable',
            ];
            
            if ($request->has('tab')) {
                $redirectParams['tab'] = $request->input('tab');
            }
            
            if ($request->has('per_page')) {
                $redirectParams['per_page'] = $request->input('per_page');
            }
            
            return redirect()->route('financial.index', $redirectParams)
                ->with('error', $e->getMessage())
                ->withInput();
        }
    }

    public function show(FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        $financial->load(['customer', 'product', 'supplier']);

        return Inertia::render('Financial/Show', [
            'transaction' => $financial,
        ]);
    }

    public function edit(FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $customers = Customer::where('team_id', $teamId)->where('status', 'active')->select('id', 'name')->get();
        $products = Product::where('team_id', $teamId)->where('is_active', true)->select('id', 'name', 'price')->get();
        $suppliers = Supplier::where('team_id', $teamId)->where('status', 'active')->select('id', 'name')->get();

        $financial->load(['customer', 'product', 'supplier']);

        // Formatar a data de vencimento para o formato Y-m-d para o input type="date"
        $transactionData = $financial->toArray();
        // due_date já é uma string Y-m-d devido ao DateOnlyString cast, não precisa formatar
        if ($financial->paid_at) {
            $transactionData['paid_at'] = $financial->paid_at->format('Y-m-d');
        }

        return Inertia::render('Financial/Edit', [
            'transaction' => $transactionData,
            'customers' => $customers,
            'products' => $products,
            'suppliers' => $suppliers,
        ]);
    }

    public function update(Request $request, FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'product_id' => 'nullable|exists:products,id',
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date_format:Y-m-d',
            'description' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:100',
            'payment_method' => 'nullable|string|max:50',
            'reference_number' => 'nullable|string|max:100',
        ]);

        // Validar relacionamentos baseado no tipo de transação
        if ($financial->type === 'receivable' && empty($validated['customer_id'])) {
            return back()->withErrors(['customer_id' => 'Cliente é obrigatório para contas a receber.']);
        }
        
        if ($financial->type === 'payable') {
            // Verificar se ambos estão preenchidos (não permitido)
            if (!empty($validated['customer_id']) && !empty($validated['supplier_id'])) {
                return back()->withErrors([
                    'customer_id' => 'Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.',
                    'supplier_id' => 'Para contas a pagar, selecione APENAS um cliente OU um fornecedor, não ambos.'
                ]);
            }
            
            // Verificar se nenhum está preenchido (não permitido)
            if (empty($validated['customer_id']) && empty($validated['supplier_id'])) {
                return back()->withErrors(['supplier_id' => 'Para contas a pagar, é obrigatório informar um cliente OU um fornecedor.']);
            }
        }

        // Verificar se o cliente pertence à equipe (se fornecido)
        if (!empty($validated['customer_id'])) {
            Customer::where('team_id', $financial->team_id)->findOrFail($validated['customer_id']);
        }
        
        // Verificar se o fornecedor pertence à equipe (se fornecido)
        if (!empty($validated['supplier_id'])) {
            Supplier::where('team_id', $financial->team_id)->findOrFail($validated['supplier_id']);
        }

        // Verificar se o produto pertence à equipe (se fornecido)
        if ($validated['product_id']) {
            Product::where('team_id', $financial->team_id)->findOrFail($validated['product_id']);
        }

        // Atualizar status se necessário
        if ($financial->status !== 'paid') {
            $validated['status'] = Carbon::parse($validated['due_date'])->isPast() ? 'overdue' : 'pending';
        }

        $financial->update($validated);

        return redirect()->route('financial.index', ['type' => $financial->type])
            ->with('success', 'Lançamento financeiro atualizado com sucesso!');
    }

    public function destroy(FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        $type = $financial->type;
        $financial->delete();

        return redirect()->route('financial.index', ['type' => $type])
            ->with('success', 'Lançamento financeiro removido com sucesso!');
    }

    public function deleteAllCustomerTransactions(Customer $customer)
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se o cliente pertence à equipe do usuário
        if ($customer->team_id !== $teamId) {
            abort(403);
        }

        // Buscar e excluir todas as transações do cliente
        $deletedCount = FinancialTransaction::where('team_id', $teamId)
            ->where('customer_id', $customer->id)
            ->where('type', 'receivable')
            ->delete();

        return back()->with('success', "Todas as {$deletedCount} transações de {$customer->name} foram excluídas com sucesso!");
    }

    public function markAsPaid(Request $request, FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        $validated = $request->validate([
            'payment_method' => 'nullable|string|max:100',
            'reference_number' => 'nullable|string|max:100',
        ]);

        $financial->markAsPaid(
            $validated['payment_method'] ?? null,
            $validated['reference_number'] ?? null
        );

        return back()->with('success', 'Lançamento marcado como pago!');
    }

    private function generateRecurringTransactions(FinancialTransaction $parentTransaction, array $validated, $team): void
    {
        $startDate = Carbon::parse($validated['due_date']);
        $quantidadeParcelas = $validated['quantidade_mensalidades'];
        $ciclo = $validated['ciclo_cobranca'];
        $intervalo = $validated['intervalo_cobranca'];
        $quotaService = app(\App\Services\PlanQuotaService::class);

        try {
            DB::transaction(function() use ($parentTransaction, $startDate, $quantidadeParcelas, $ciclo, $intervalo, $team, $quotaService) {
                // Gerar as parcelas futuras (começando da segunda parcela)
                for ($i = 2; $i <= $quantidadeParcelas; $i++) {
                    // Calcular a data de vencimento da próxima parcela
                    $nextDueDate = $this->calculateNextDueDate($startDate, $ciclo, $intervalo, $i - 1);

                    // Chave de idempotência única para cada parcela
                    $installmentIdempotencyKey = 'recurring_' . $parentTransaction->id . '_' . $i;
                    
                    // Checar quota individual para esta parcela
                    $quotaCheck = $quotaService->checkAndIncrement($team, 'transactions', 1, $installmentIdempotencyKey);
                    
                    if (!$quotaCheck['success']) {
                        // Se falhar quota, lançar exceção com informação da parcela
                        throw new \Exception("Limite de transações excedido ao criar parcela {$i}/{$quantidadeParcelas}. " . ($quotaCheck['message'] ?? ''));
                    }

                    // Criar a transação filha
                    FinancialTransaction::create([
                        'team_id' => $parentTransaction->team_id,
                        'customer_id' => $parentTransaction->customer_id,
                        'product_id' => $parentTransaction->product_id,
                        'type' => $parentTransaction->type,
                        'amount' => $parentTransaction->amount,
                        'due_date' => $nextDueDate,
                        'description' => $parentTransaction->description . " - Parcela {$i}/{$quantidadeParcelas}",
                        'notes' => $parentTransaction->notes,
                        'category' => $parentTransaction->category,
                        'status' => $nextDueDate->isPast() ? 'overdue' : 'pending',
                        'is_recurring' => true,
                        'parent_transaction_id' => $parentTransaction->id,
                        'installment_number' => $i,
                        'quantidade_mensalidades' => $quantidadeParcelas,
                        'ciclo_cobranca' => $ciclo,
                        'intervalo_cobranca' => $intervalo,
                    ]);
                }

                // Atualizar a descrição da transação principal para incluir informações da parcela
                $parentTransaction->update([
                    'description' => $parentTransaction->description . " - Parcela 1/{$quantidadeParcelas}"
                ]);
            });
        } catch (\Exception $e) {
            // Se falhou, transaction já fez rollback automático das parcelas
            $parentTransaction->delete();
            throw $e;
        }
    }

    private function calculateNextDueDate(Carbon $startDate, string $ciclo, int $intervalo, int $multiplier): Carbon
    {
        $nextDate = $startDate->copy();

        switch ($ciclo) {
            case 'dias':
                $nextDate->addDays($intervalo * $multiplier);
                break;
            case 'meses':
                // Preservar o dia original sempre que possível
                $originalDay = $startDate->day;
                $nextDate->addMonths($intervalo * $multiplier);
                
                // Se o dia mudou (ex: dia 31 virou 28), tentar corrigir
                if ($nextDate->day !== $originalDay) {
                    // Verificar se o dia original existe no mês de destino
                    $targetYear = $nextDate->year;
                    $targetMonth = $nextDate->month;
                    $daysInMonth = Carbon::create($targetYear, $targetMonth)->daysInMonth;
                    
                    if ($originalDay <= $daysInMonth) {
                        // O dia original existe no mês de destino, restaurar
                        $nextDate->day = $originalDay;
                    }
                    // Se não existir, manter o último dia do mês (comportamento atual)
                }
                break;
            case 'anos':
                $nextDate->addYears($intervalo * $multiplier);
                break;
        }

        return $nextDate;
    }

    public function receivablesByCustomer()
    {
        try {
            \Log::info('🔍 FinancialController.receivablesByCustomer - INÍCIO');
            
            $user = Auth::user();
            if (!$user || !$user->currentTeam) {
                return response()->json(['error' => 'Usuário ou equipe não encontrados'], 401);
            }
            
            $teamId = $user->currentTeam->id;
            \Log::info('✅ Team ID obtido', ['team_id' => $teamId]);

            // Buscar contas a receber não pagas
            $allTransactions = FinancialTransaction::where('team_id', $teamId)
                ->where('type', 'receivable')
                ->whereIn('status', ['pending', 'overdue'])
                ->with(['customer', 'product', 'supplier'])
                ->get();
                
            \Log::info('✅ Transações carregadas', ['count' => $allTransactions->count()]);

            // Agrupar por cliente e pegar apenas a mais urgente de cada
            $customerReceivables = [];
            $groupedByCustomer = $allTransactions->groupBy('customer_id');

            foreach ($groupedByCustomer as $customerId => $transactions) {
                if (!$customerId || $transactions->isEmpty()) continue;

                // Ordenar por urgência e pegar a primeira
                $sortedTransactions = $transactions->sortBy(function ($transaction) {
                    $dueDate = \Carbon\Carbon::parse($transaction->due_date);
                    if ($dueDate->isPast()) {
                        return $dueDate->timestamp; // Mais antiga primeiro
                    } else {
                        return $dueDate->timestamp + 999999999; // Futuras depois
                    }
                });

                $mostUrgent = $sortedTransactions->first();
                if ($mostUrgent) {
                    $customerReceivables[] = $mostUrgent;
                }
            }

            // Estatísticas
            $overdueCount = 0;
            $upcomingCount = 0;
            
            foreach ($customerReceivables as $transaction) {
                $dueDate = \Carbon\Carbon::parse($transaction->due_date);
                if ($dueDate->isPast()) {
                    $overdueCount++;
                } elseif ($dueDate->diffInDays(\Carbon\Carbon::now()) <= 7) {
                    $upcomingCount++;
                }
            }

            \Log::info('✅ Processamento concluído', [
                'total_customers' => count($customerReceivables),
                'overdue_count' => $overdueCount,
                'upcoming_count' => $upcomingCount
            ]);

            return response()->json([
                'receivables' => $customerReceivables,
                'total_customers' => count($customerReceivables),
                'overdue_customers' => $overdueCount,
                'upcoming_customers' => $upcomingCount
            ]);

        } catch (\Exception $e) {
            \Log::error('❌ Erro em receivablesByCustomer', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erro interno do servidor',
                'message' => config('app.debug') ? $e->getMessage() : 'Erro interno'
            ], 500);
        }
    }

    public function getCustomerTransactions(Request $request, Customer $customer)
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se o cliente pertence à equipe do usuário
        if ($customer->team_id !== $teamId) {
            abort(403);
        }

        // Parâmetros de paginação
        $page = (int) $request->input('page', 1);
        $perPage = 12;
        $offset = ($page - 1) * $perPage;

        // Query base com os mesmos filtros da aba receivable
        $query = FinancialTransaction::with(['customer', 'product'])
            ->where('team_id', $teamId)
            ->where('customer_id', $customer->id)
            ->where('type', 'receivable')
            ->where(function($q) {
                // Incluir pending e overdue
                $q->whereIn('status', ['pending', 'overdue'])
                // OU contas pagas nas últimas 24 horas
                ->orWhere(function($subq) {
                    $subq->where('status', 'paid')
                         ->where('paid_at', '>=', Carbon::now()->subHours(24));
                });
            })
            ->orderBy('due_date', 'asc');

        // Total de transações (clonar query ANTES de qualquer operação terminal)
        $countQuery = clone $query;
        $total = $countQuery->count();

        // Buscar transações com offset e limit (usa o query original não modificado)
        $transactions = $query->skip($offset)->take($perPage)->get();

        // Verificar se tem mais transações
        $hasMore = ($offset + $perPage) < $total;

        return response()->json([
            'transactions' => $transactions,
            'total' => $total,
            'has_more' => $hasMore,
            'current_page' => $page,
            'per_page' => $perPage
        ]);
    }

    private function getFinancialStats($teamId, $request)
    {
        // Determinar o mês e ano de referência (atual ou filtrado)
        $month = $request->filled('month') ? (int) $request->month : now()->month;
        $year = $request->filled('year') ? (int) $request->year : now()->year;
        
        // Calcular início e fim do mês de referência
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();
        $today = now()->endOfDay();
        
        // Determinar se é a aba "A Receber" (receivable) ou "Todos" (all)
        $isReceivableTab = $request->input('tab') === 'receivable' || $request->input('type') === 'receivable';
        
        // Base query para receivables
        $receivablesBase = FinancialTransaction::where('team_id', $teamId)
            ->where('type', 'receivable');
        
        // Estatísticas de contas a receber com lógica corrigida
        if ($isReceivableTab) {
            // Para aba "A Receber": estatísticas focadas no mês vigente
            // LÓGICA CORRETA: Total = Pendente + Pago + Em Atraso (mesmo período de due_date)
            
            // 1. Total do Mês: todas as contas com due_date no mês vigente (qualquer status)
            $total = (clone $receivablesBase)
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->sum('amount');
            
            // 2. Pendente do Mês: contas com due_date no mês vigente + status 'pending' APENAS
            $pending = (clone $receivablesBase)
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->where('status', 'pending')
                ->sum('amount');
            
            // 3. Pago do Mês: contas com due_date no mês vigente + status 'paid'
            $paid = (clone $receivablesBase)
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->where('status', 'paid')
                ->sum('amount');
            
            // 4. Em Atraso do Mês: contas com due_date no mês vigente + status 'overdue'
            $overdue = (clone $receivablesBase)
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->where('status', 'overdue')
                ->sum('amount');
            
            // 5. NOVA MÉTRICA: Em Atraso de Meses Anteriores (contas de outros meses ainda não pagas)
            $overdueFromPreviousMonths = (clone $receivablesBase)
                ->where('due_date', '<', $monthStart)
                ->whereIn('status', ['pending', 'overdue'])
                ->sum('amount');
            
            $count = (clone $receivablesBase)
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->count();
            
            $receivableStats = [
                'total' => $total,
                'pending' => $pending,
                'paid' => $paid,
                'overdue' => $overdue,
                'overdue_previous_months' => $overdueFromPreviousMonths,
                'count' => $count,
            ];
        } else {
            // Para aba "Todos": estatísticas gerais (sem filtros de mês)
            $receivableStats = [
                'total' => (clone $receivablesBase)->sum('amount'),
                'pending' => (clone $receivablesBase)->where('status', 'pending')->sum('amount'),
                'paid' => (clone $receivablesBase)->where('status', 'paid')->sum('amount'),
                'overdue' => (clone $receivablesBase)->where('status', 'overdue')->sum('amount'),
                'overdue_previous_months' => 0, // Não aplicável para visão geral
                'count' => (clone $receivablesBase)->count(),
            ];
        }

        // Estatísticas de contas a pagar (manter lógica existente com filtro de mês se aplicável)
        $baseQuery = FinancialTransaction::where('team_id', $teamId);
        
        if ($request->filled('month') && $request->filled('year')) {
            $baseQuery->byMonth($month, $year);
        }
        
        $payableStats = [
            'total' => (clone $baseQuery)->payables()->sum('amount'),
            'pending' => (clone $baseQuery)->payables()->pending()->sum('amount'),
            'paid' => (clone $baseQuery)->payables()->paid()->sum('amount'),
            'overdue' => (clone $baseQuery)->payables()->overdue()->sum('amount'),
            'count' => (clone $baseQuery)->payables()->count(),
        ];

        return [
            'receivables' => $receivableStats,
            'payables' => $payableStats,
        ];
    }

    private function getYearlyFinancialStats($teamId)
    {
        $baseQuery = FinancialTransaction::where('team_id', $teamId);

        // Estatísticas de contas a receber anuais (sem filtro de mês)
        $receivableStats = [
            'total' => (clone $baseQuery)->receivables()->sum('amount'),
            'pending' => (clone $baseQuery)->receivables()->pending()->sum('amount'),
            'paid' => (clone $baseQuery)->receivables()->paid()->sum('amount'),
            'overdue' => (clone $baseQuery)->receivables()->overdue()->sum('amount'),
            'count' => (clone $baseQuery)->receivables()->count(),
        ];

        // Estatísticas de contas a pagar anuais (sem filtro de mês)
        $payableStats = [
            'total' => (clone $baseQuery)->payables()->sum('amount'),
            'pending' => (clone $baseQuery)->payables()->pending()->sum('amount'),
            'paid' => (clone $baseQuery)->payables()->paid()->sum('amount'),
            'overdue' => (clone $baseQuery)->payables()->overdue()->sum('amount'),
            'count' => (clone $baseQuery)->payables()->count(),
        ];

        return [
            'receivables' => $receivableStats,
            'payables' => $payableStats,
        ];
    }

    /**
     * Paginate transactions by customer (for receivable tab)
     * Returns individual transactions but paginated by customer
     * OTIMIZADO: Reutiliza a query base filtrada para garantir consistência
     * CORRIGIDO: Retorna paginador customizado com metadados corretos de clientes
     */
    private function paginateByCustomer($query, $perPage, $request)
    {
        $currentPage = $request->input('page', 1);
        
        // 1. Contar total de clientes ANTES de paginar (para metadados corretos)
        $totalCustomers = (clone $query)
            ->whereNotNull('customer_id')
            ->distinct()
            ->count('customer_id');

        // Se não há clientes, retornar paginador vazio
        if ($totalCustomers === 0) {
            return new LengthAwarePaginator(
                collect([]),
                0,
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        // 2. Agregar e paginar clientes no banco
        $customersPaginator = (clone $query)
            ->reorder()
            ->select(
                'customer_id',
                DB::raw('MIN(CASE WHEN status = "overdue" THEN 1 WHEN status = "pending" THEN 2 ELSE 3 END) as priority'),
                DB::raw('MIN(due_date) as earliest_due_date')
            )
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->orderBy('priority')
            ->orderBy('earliest_due_date')
            ->paginate($perPage, ['*'], 'page', $currentPage);

        $paginatedCustomerIds = $customersPaginator->pluck('customer_id')->toArray();

        // 3. Buscar todas as transações dos clientes paginados
        $allTransactions = (clone $query)
            ->whereIn('customer_id', $paginatedCustomerIds)
            ->with(['customer', 'product', 'supplier'])
            ->reorder()
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 1 WHEN status = 'pending' THEN 2 ELSE 3 END")
            ->orderBy('due_date', 'asc')
            ->get();

        // 4. Ordenar transações por ordem dos clientes
        $orderedTransactions = collect();
        foreach ($paginatedCustomerIds as $customerId) {
            $customerTransactions = $allTransactions->where('customer_id', $customerId)->values();
            foreach ($customerTransactions as $transaction) {
                $orderedTransactions->push($transaction);
            }
        }

        // 5. Criar novo paginador customizado com metadados CORRETOS
        // Total = total de CLIENTES (não transações)
        // Isso garante que links de paginação sejam gerados corretamente
        $paginator = new LengthAwarePaginator(
            $orderedTransactions,
            $totalCustomers, // Total de clientes (não transações)
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
            ]
        );
        
        // Preservar TODOS os parâmetros da query string nos links de paginação
        $paginator->appends($request->query());
        
        return $paginator;
    }

    /**
     * Create installments for a transaction
     */
    private function createInstallments(array $data, FinancialTransaction $parentTransaction, $team): void
    {
        $installments = $data['installments'];
        $installmentAmount = round($data['amount'] / $installments, 2);
        $dueDate = Carbon::parse($data['due_date']);
        $quotaService = app(\App\Services\PlanQuotaService::class);

        try {
            DB::transaction(function() use ($data, $parentTransaction, $team, $installments, $installmentAmount, $dueDate, $quotaService) {
                // Atualizar transação pai
                $parentTransaction->update([
                    'installments' => $installments,
                    'installment_number' => 1,
                ]);

                // Criar parcelas adicionais
                for ($i = 2; $i <= $installments; $i++) {
                    // Chave de idempotência única para cada parcela
                    $installmentIdempotencyKey = 'installment_' . $parentTransaction->id . '_' . $i;
                    
                    // Checar quota individual para esta parcela
                    $quotaCheck = $quotaService->checkAndIncrement($team, 'transactions', 1, $installmentIdempotencyKey);
                    
                    if (!$quotaCheck['success']) {
                        // Se falhar quota, lançar exceção com informação da parcela
                        throw new \Exception("Limite de transações excedido ao criar parcela {$i}/{$installments}. " . ($quotaCheck['message'] ?? ''));
                    }
                    
                    $installmentData = $data;
                    $installmentData['parent_transaction_id'] = $parentTransaction->id;
                    $installmentData['installment_number'] = $i;
                    $installmentData['installments'] = $installments;
                    $installmentData['amount'] = $installmentAmount;
                    $installmentData['due_date'] = $dueDate->copy()->addMonths($i - 1);
                    $installmentData['description'] = $data['description'] . " (Parcela {$i}/{$installments})";
                    $installmentData['team_id'] = $parentTransaction->team_id;
                    $installmentData['status'] = Carbon::parse($installmentData['due_date'])->isPast() ? 'overdue' : 'pending';

                    // Ajustar última parcela para compensar arredondamentos
                    if ($i === $installments) {
                        $totalCreated = $installmentAmount * ($installments - 1);
                        $installmentData['amount'] = $data['amount'] - $totalCreated;
                    }

                    FinancialTransaction::create($installmentData);
                }
            });
        } catch (\Exception $e) {
            // Se falhou, transaction já fez rollback automático das parcelas
            $parentTransaction->delete();
            throw $e;
        }
    }

    /**
     * Cancel a financial transaction (for accounts payable)
     */
    public function cancel(FinancialTransaction $financial)
    {
        // Verificar se a transação pertence à equipe do usuário
        if ($financial->team_id !== auth()->user()->currentTeam->id) {
            abort(403);
        }

        try {
            $financial->update(['status' => 'cancelled']);

            return back()->with('success', 'Transação cancelada com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao cancelar transação', [
                'error' => $e->getMessage(),
                'transaction_id' => $financial->id,
            ]);

            return back()->with('error', 'Erro ao cancelar transação. Tente novamente.');
        }
    }
}