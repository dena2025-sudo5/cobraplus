<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\FinancialTransaction;
use App\Models\AccountsPayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;

class SupplierController extends Controller
{
    /**
     * Display a listing of suppliers
     */
    public function index(Request $request): InertiaResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        Log::info('SupplierController.index iniciado', [
            'user_email' => $user->email,
            'user_id' => $user->id,
            'team_id' => $teamId,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        $query = Supplier::where('team_id', $teamId)
            ->withCount(['accountsPayable', 'pendingPayables', 'overduePayables'])
            ->latest();

        // Filtros
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', "%{$request->city}%");
        }

        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        $suppliers = $query->paginate(15)->withQueryString();

        // Estatísticas
        $stats = [
            'total' => Supplier::forTeam($teamId)->count(),
            'active' => Supplier::forTeam($teamId)->active()->count(),
            'inactive' => Supplier::forTeam($teamId)->inactive()->count(),
            'with_debt' => Supplier::forTeam($teamId)
                ->whereHas('pendingPayables')
                ->count(),
            'overdue' => Supplier::forTeam($teamId)
                ->whereHas('overduePayables')
                ->count(),
        ];

        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
            'stats' => $stats,
            'filters' => [
                'search' => $request->search,
                'status' => $request->status,
                'city' => $request->city,
                'state' => $request->state,
            ],
        ]);
    }

    /**
     * Show the form for creating a new supplier
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Suppliers/Create');
    }

    /**
     * Store a newly created supplier in storage
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers')->where(function ($query) use ($teamId) {
                    return $query->where('team_id', $teamId);
                }),
            ],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:2',
            'zipcode' => 'nullable|string|max:10',
            'document' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('suppliers')->where(function ($query) use ($teamId) {
                    return $query->where('team_id', $teamId);
                }),
            ],
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['team_id'] = $teamId;

        try {
            $supplier = Supplier::create($validated);

            Log::info('Fornecedor criado com sucesso', [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return redirect()->route('suppliers.index')
                ->with('success', 'Fornecedor criado com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao criar fornecedor', [
                'error' => $e->getMessage(),
                'user_email' => $user->email,
                'team_id' => $teamId,
                'data' => $validated,
            ]);

            return back()->withInput()
                ->with('error', 'Erro ao criar fornecedor. Tente novamente.');
        }
    }

    /**
     * Display the specified supplier
     */
    public function show(Supplier $supplier): InertiaResponse
    {
        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        // Carregar transações financeiras relacionadas ao fornecedor
        $financialTransactions = FinancialTransaction::where('team_id', $supplier->team_id)
            ->where('supplier_id', $supplier->id)
            ->where('type', 'payable')
            ->orderBy('due_date', 'desc')
            ->limit(10)
            ->get();

        // Calcular estatísticas baseadas nas transações financeiras
        $totalDebt = $financialTransactions->where('status', 'pending')->sum('amount');
        $overdueDebt = $financialTransactions->where('status', 'overdue')->sum('amount');
        $paidThisMonth = $financialTransactions->where('status', 'paid')
            ->where('updated_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $stats = [
            'total_payables' => $financialTransactions->count(),
            'pending_payables' => $financialTransactions->whereIn('status', ['pending', 'overdue'])->count(),
            'overdue_payables' => $financialTransactions->where('status', 'overdue')->count(),
            'total_debt' => $totalDebt,
            'overdue_debt' => $overdueDebt,
            'paid_this_month' => $paidThisMonth,
        ];

        return Inertia::render('Suppliers/Show', [
            'supplier' => $supplier,
            'accountsPayable' => [
                'data' => $financialTransactions
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Show the form for editing the specified supplier
     */
    public function edit(Supplier $supplier): InertiaResponse
    {
        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        return Inertia::render('Suppliers/Edit', [
            'supplier' => $supplier,
        ]);
    }

    /**
     * Update the specified supplier in storage
     */
    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== $teamId) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers')->where(function ($query) use ($teamId) {
                    return $query->where('team_id', $teamId);
                })->ignore($supplier->id),
            ],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:2',
            'zipcode' => 'nullable|string|max:10',
            'document' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('suppliers')->where(function ($query) use ($teamId) {
                    return $query->where('team_id', $teamId);
                })->ignore($supplier->id),
            ],
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $supplier->update($validated);

            Log::info('Fornecedor atualizado com sucesso', [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return back()->with('success', 'Fornecedor atualizado com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao atualizar fornecedor', [
                'error' => $e->getMessage(),
                'supplier_id' => $supplier->id,
                'user_email' => $user->email,
                'team_id' => $teamId,
                'data' => $validated,
            ]);

            return back()->withInput()
                ->with('error', 'Erro ao atualizar fornecedor. Tente novamente.');
        }
    }

    /**
     * Remove the specified supplier from storage
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        $user = Auth::user();
        $teamId = $user->currentTeam->id;

        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== $teamId) {
            abort(404);
        }

        // Verificar se o fornecedor tem contas a pagar pendentes
        if ($supplier->pendingPayables()->exists()) {
            return back()->with('error', 'Não é possível excluir um fornecedor com contas a pagar pendentes.');
        }

        try {
            $supplierName = $supplier->name;
            $supplier->delete();

            Log::info('Fornecedor excluído com sucesso', [
                'supplier_name' => $supplierName,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return redirect()->route('suppliers.index')
                ->with('success', 'Fornecedor excluído com sucesso!');
        } catch (\Exception $e) {
            Log::error('Erro ao excluir fornecedor', [
                'error' => $e->getMessage(),
                'supplier_id' => $supplier->id,
                'user_email' => $user->email,
                'team_id' => $teamId,
            ]);

            return back()->with('error', 'Erro ao excluir fornecedor. Tente novamente.');
        }
    }

    /**
     * Get supplier accounts payable
     */
    public function accountsPayable(Request $request, Supplier $supplier)
    {
        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $query = $supplier->accountsPayable()->latest('due_date');

        // Filtros
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $payables = $query->paginate(15)->withQueryString();

        return response()->json([
            'payables' => $payables,
            'supplier' => $supplier->only(['id', 'name', 'total_debt', 'overdue_debt']),
        ]);
    }

    /**
     * Toggle supplier status
     */
    public function toggleStatus(Supplier $supplier): RedirectResponse
    {
        // Verificar se o fornecedor pertence à equipe do usuário
        if ($supplier->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $newStatus = $supplier->status === 'active' ? 'inactive' : 'active';
        $supplier->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'active' ? 'ativado' : 'desativado';

        return back()->with('success', "Fornecedor {$statusLabel} com sucesso!");
    }
}