<?php

namespace App\Http\Controllers;

use App\Models\AccountsPayable;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class AccountsPayableController extends Controller
{
    /**
     * Display a listing of accounts payable
     */
    public function index(Request $request): InertiaResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $query = AccountsPayable::with(['supplier'])
            ->where('team_id', $teamId)
            ->latest('due_date');

        // Filtros
        if ($request->filled('status')) {
            if (is_array($request->status)) {
                $query->whereIn('status', $request->status);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }



        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Filtro por período
        if ($request->filled('due_date_from')) {
            $query->whereDate('due_date', '>=', $request->due_date_from);
        }

        if ($request->filled('due_date_to')) {
            $query->whereDate('due_date', '<=', $request->due_date_to);
        }

        // Filtro por tab específica
        if ($request->filled('tab')) {
            switch ($request->tab) {
                case 'pending':
                    $query->pending();
                    break;
                case 'overdue':
                    $query->overdue();
                    break;
                case 'due_today':
                    $query->dueToday();
                    break;
                case 'due_week':
                    $query->dueInDays(7);
                    break;
                case 'paid':
                    $query->paid();
                    break;
            }
        }

        $payables = $query->paginate(15)->withQueryString();

        // Estatísticas
        $stats = [
            'total_pending' => AccountsPayable::forTeam($teamId)->pending()->sum('amount'),
            'total_overdue' => AccountsPayable::forTeam($teamId)->overdue()->sum('amount'),
            'total_due_today' => AccountsPayable::forTeam($teamId)->dueToday()->sum('amount'),
            'total_due_week' => AccountsPayable::forTeam($teamId)->dueInDays(7)->sum('amount'),
            'count_pending' => AccountsPayable::forTeam($teamId)->pending()->count(),
            'count_overdue' => AccountsPayable::forTeam($teamId)->overdue()->count(),
            'count_due_today' => AccountsPayable::forTeam($teamId)->dueToday()->count(),
            'count_due_week' => AccountsPayable::forTeam($teamId)->dueInDays(7)->count(),
        ];

        // Fornecedores para filtro
        $suppliers = Supplier::forTeam($teamId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'name']);

        // Categorias para filtro
        $categories = AccountsPayable::forTeam($teamId)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return Inertia::render('AccountsPayable/Index', [
            'payables' => $payables,
            'stats' => $stats,
            'suppliers' => $suppliers,
            'categories' => $categories,
            'filters' => [
                'status' => $request->status,
                'supplier_id' => $request->supplier_id,
                'category' => $request->category,
                'search' => $request->search,
                'due_date_from' => $request->due_date_from,
                'due_date_to' => $request->due_date_to,
                'tab' => $request->tab,
            ],
        ]);
    }

    /**
     * Show the form for creating a new account payable
     */
    public function create(): InertiaResponse
    {
        $teamId = Auth::user()->currentTeam->id;

        $suppliers = Supplier::forTeam($teamId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('AccountsPayable/Create', [
            'suppliers' => $suppliers,
        ]);
    }

    /**
     * Store a newly created account payable in storage
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date_format:Y-m-d',
            'category' => 'nullable|string|max:100',
            'payment_method' => 'nullable|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
            'installments' => 'nullable|integer|min:1|max:240',
        ]);

        // Verificar se o fornecedor pertence à equipe
        $supplier = Supplier::where('team_id', $teamId)->findOrFail($validated['supplier_id']);

        $validated['team_id'] = $teamId;
        $validated['status'] = 'pending';

        try {
            DB::beginTransaction();

            // Verificar se é parcelado
            if (!empty($validated['installments']) && $validated['installments'] > 1) {
                $this->createInstallments($validated);
            } else {
                AccountsPayable::create($validated);
            }

            DB::commit();

            Log::info('Conta a pagar criada com sucesso', [
                'supplier_id' => $validated['supplier_id'],
                'amount' => $validated['amount'],
                'installments' => $validated['installments'] ?? 1,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return redirect()->route('accounts-payable.index')
                ->with('success', 'Conta a pagar criada com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Erro ao criar conta a pagar', [
                'error' => $e->getMessage(),
                'user_email' => $user->email,
                'team_id' => $teamId,
                'data' => $validated,
            ]);

            return back()->withInput()
                ->with('error', 'Erro ao criar conta a pagar. Tente novamente.');
        }
    }

    /**
     * Display the specified account payable
     */
    public function show(AccountsPayable $accountsPayable): InertiaResponse
    {
        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $accountsPayable->load(['supplier', 'parentPayable', 'childPayables']);

        return Inertia::render('AccountsPayable/Show', [
            'payable' => $accountsPayable,
        ]);
    }

    /**
     * Show the form for editing the specified account payable
     */
    public function edit(AccountsPayable $accountsPayable): InertiaResponse
    {
        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $teamId = Auth::user()->currentTeam->id;

        $suppliers = Supplier::forTeam($teamId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'name']);

        $accountsPayable->load('supplier');

        return Inertia::render('AccountsPayable/Edit', [
            'payable' => $accountsPayable,
            'suppliers' => $suppliers,
        ]);
    }

    /**
     * Update the specified account payable in storage
     */
    public function update(Request $request, AccountsPayable $accountsPayable): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== $teamId) {
            abort(404);
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'due_date' => 'required|date_format:Y-m-d',
            'category' => 'nullable|string|max:100',
            'payment_method' => 'nullable|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Verificar se o fornecedor pertence à equipe
        $supplier = Supplier::where('team_id', $teamId)->findOrFail($validated['supplier_id']);

        try {
            $accountsPayable->update($validated);

            Log::info('Conta a pagar atualizada com sucesso', [
                'payable_id' => $accountsPayable->id,
                'supplier_id' => $validated['supplier_id'],
                'amount' => $validated['amount'],
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return back()->with('success', 'Conta a pagar atualizada com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao atualizar conta a pagar', [
                'error' => $e->getMessage(),
                'payable_id' => $accountsPayable->id,
                'user_email' => $user->email,
                'team_id' => $teamId,
                'data' => $validated,
            ]);

            return back()->withInput()
                ->with('error', 'Erro ao atualizar conta a pagar. Tente novamente.');
        }
    }

    /**
     * Remove the specified account payable from storage
     */
    public function destroy(AccountsPayable $accountsPayable): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== $teamId) {
            abort(404);
        }

        // Não permitir exclusão de contas pagas
        if ($accountsPayable->status === 'paid') {
            return back()->with('error', 'Não é possível excluir uma conta que já foi paga.');
        }

        try {
            $accountsPayable->delete();

            Log::info('Conta a pagar excluída com sucesso', [
                'payable_id' => $accountsPayable->id,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return redirect()->route('accounts-payable.index')
                ->with('success', 'Conta a pagar excluída com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao excluir conta a pagar', [
                'error' => $e->getMessage(),
                'payable_id' => $accountsPayable->id,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return back()->with('error', 'Erro ao excluir conta a pagar. Tente novamente.');
        }
    }

    /**
     * Mark account payable as paid
     */
    public function markAsPaid(Request $request, AccountsPayable $accountsPayable): RedirectResponse
    {
        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $validated = $request->validate([
            'payment_method' => 'nullable|string|max:50',
            'paid_at' => 'nullable|date',
        ]);

        try {
            $accountsPayable->markAsPaid(
                $validated['payment_method'] ?? null,
                $validated['paid_at'] ? Carbon::parse($validated['paid_at']) : null
            );

            return back()->with('success', 'Conta marcada como paga com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao marcar conta como paga', [
                'error' => $e->getMessage(),
                'payable_id' => $accountsPayable->id,
            ]);

            return back()->with('error', 'Erro ao marcar conta como paga. Tente novamente.');
        }
    }

    /**
     * Cancel account payable
     */
    public function cancel(AccountsPayable $accountsPayable): RedirectResponse
    {
        // Verificar se a conta pertence à equipe do usuário
        if ($accountsPayable->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        try {
            $accountsPayable->cancel();

            return back()->with('success', 'Conta cancelada com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao cancelar conta', [
                'error' => $e->getMessage(),
                'payable_id' => $accountsPayable->id,
            ]);

            return back()->with('error', 'Erro ao cancelar conta. Tente novamente.');
        }
    }

    /**
     * Create installments for a payable
     */
    private function createInstallments(array $data): void
    {
        $installments = $data['installments'];
        $installmentAmount = round($data['amount'] / $installments, 2);
        $dueDate = Carbon::parse($data['due_date']);

        // Criar conta pai
        $parentData = $data;
        $parentData['amount'] = $data['amount'];
        $parentData['installments'] = $installments;
        unset($parentData['installments']);

        $parent = AccountsPayable::create($parentData);

        // Criar parcelas
        for ($i = 1; $i <= $installments; $i++) {
            $installmentData = $data;
            $installmentData['parent_payable_id'] = $parent->id;
            $installmentData['installment_number'] = $i;
            $installmentData['installments'] = $installments;
            $installmentData['amount'] = $installmentAmount;
            $installmentData['due_date'] = $dueDate->copy()->addMonths($i - 1);
            $installmentData['description'] = $data['description'] . " (Parcela {$i}/{$installments})";

            // Ajustar última parcela para compensar arredondamentos
            if ($i === $installments) {
                $totalCreated = $installmentAmount * ($installments - 1);
                $installmentData['amount'] = $data['amount'] - $totalCreated;
            }

            AccountsPayable::create($installmentData);
        }
    }
}