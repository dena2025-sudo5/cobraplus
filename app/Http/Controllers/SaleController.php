<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Services\Refactored\SaleReceivablesService;

class SaleController extends Controller
{
    use AuthorizesRequests;


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        // $this->authorize('viewAny', Sale::class); // Temporariamente desabilitado
        
        $teamId = Auth::user()->current_team_id;
        
        $query = Sale::with(['customer', 'user', 'items.product'])
            ->forTeam($teamId)
            ->orderByDesc('created_at');

        // Filtros
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->byStatus($request->input('status'));
        }

        if ($request->filled('customer_id')) {
            $query->byCustomer($request->input('customer_id'));
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->byPeriod($request->input('start_date'), $request->input('end_date'));
        }

        $sales = $query->paginate(15);

        // Estatísticas
        $stats = [
            'total_sales' => Sale::forTeam($teamId)->count(),
            'pending_sales' => Sale::forTeam($teamId)->byStatus('pending')->count(),
            'completed_sales' => Sale::forTeam($teamId)->byStatus('completed')->count(),
            'monthly_revenue' => Sale::forTeam($teamId)
                ->byStatus('completed')
                ->whereMonth('sale_date', now()->month)
                ->sum('total'),
        ];

        $customers = Customer::forTeam($teamId)->orderBy('name')->get();

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'stats' => $stats,
            'customers' => $customers,
            'filters' => $request->only(['search', 'status', 'customer_id', 'start_date', 'end_date']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        // $this->authorize('create', Sale::class); // Temporariamente desabilitado
        
        $teamId = Auth::user()->current_team_id;
        
        $customers = Customer::forTeam($teamId)->orderBy('name')->get();
        $products = Product::with('category')
            ->forTeam($teamId)
            ->active()
            ->orderBy('name')
            ->get();

        return Inertia::render('Sales/Create', [
            'customers' => $customers,
            'products' => $products,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        // $this->authorize('create', Sale::class); // Temporariamente desabilitado
        
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:sale_date',
            'payment_method' => 'nullable|in:cash,card,pix,bank_transfer,credit,installment',
            'discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'installments' => 'required_if:payment_method,installment|nullable|integer|min:2|max:240',
            'days_until_due' => 'required_if:payment_method,credit|nullable|integer|min:1|max:365',
            'installment_cycle_days' => 'required_if:payment_method,installment|nullable|integer|min:1|max:365',
        ]);

        try {
            DB::beginTransaction();

            $teamId = Auth::user()->current_team_id;
            $userId = Auth::id();

            // Calcular totais
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }

            $discount = $request->input('discount', 0);
            $total = $subtotal - $discount;

            // Criar venda
            $sale = Sale::create([
                'team_id' => $teamId,
                'customer_id' => $request->customer_id,
                'user_id' => $userId,
                'sale_date' => $request->sale_date,
                'due_date' => $request->due_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'installments' => $request->installments,
                'notes' => $request->notes,
                'status' => 'pending',
            ]);

            // Criar itens da venda
            foreach ($request->items as $item) {
                $sale->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            // Criar contas a receber automaticamente
            $receivablesService = new SaleReceivablesService();
            $receivablesService->createReceivablesFromSale($sale, $request->all());

            DB::commit();

            return redirect()->route('sales.index')
                ->with('success', 'Venda criada com sucesso!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao criar venda: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Sale $sale): Response
    {
        // $this->authorize('view', $sale); // Temporariamente desabilitado
        
        $sale->load(['customer', 'user', 'items.product.category']);

        return Inertia::render('Sales/Show', [
            'sale' => $sale,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sale $sale): Response
    {
        // $this->authorize('update', $sale); // Temporariamente desabilitado
        
        if (!$sale->canBeEdited()) {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Esta venda não pode mais ser editada.');
        }

        $teamId = Auth::user()->current_team_id;
        
        $sale->load(['items.product']);
        $customers = Customer::forTeam($teamId)->orderBy('name')->get();
        $products = Product::with('category')
            ->forTeam($teamId)
            ->active()
            ->orderBy('name')
            ->get();

        return Inertia::render('Sales/Edit', [
            'sale' => $sale,
            'customers' => $customers,
            'products' => $products,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Sale $sale): RedirectResponse
    {
        // $this->authorize('update', $sale); // Temporariamente desabilitado
        
        if (!$sale->canBeEdited()) {
            return back()->with('error', 'Esta venda não pode mais ser editada.');
        }

        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'sale_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:sale_date',
            'payment_method' => 'nullable|in:cash,card,pix,bank_transfer,credit,installment',
            'discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'installments' => 'required_if:payment_method,installment|nullable|integer|min:2|max:240',
            'days_until_due' => 'required_if:payment_method,credit|nullable|integer|min:1|max:365',
            'installment_cycle_days' => 'required_if:payment_method,installment|nullable|integer|min:1|max:365',
        ]);

        try {
            DB::beginTransaction();

            // Calcular totais
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }

            $discount = $request->input('discount', 0);
            $total = $subtotal - $discount;

            // Atualizar venda
            $sale->update([
                'customer_id' => $request->customer_id,
                'sale_date' => $request->sale_date,
                'due_date' => $request->due_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'installments' => $request->installments,
                'notes' => $request->notes,
            ]);

            // Remover itens antigos e criar novos
            $sale->items()->delete();
            foreach ($request->items as $item) {
                $sale->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            // Atualizar contas a receber
            $receivablesService = new SaleReceivablesService();
            $receivablesService->updateReceivablesFromSale($sale, $request->all());

            DB::commit();

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Venda atualizada com sucesso!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao atualizar venda: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sale $sale): RedirectResponse
    {
        $this->authorize('delete', $sale);
        
        try {
            DB::beginTransaction();
            
            // Verificar e remover contas a receber
            $receivablesService = new SaleReceivablesService();
            $receivablesService->deleteReceivablesFromSale($sale);
            
            $sale->items()->delete();
            $sale->delete();
            
            DB::commit();

            return redirect()->route('sales.index')
                ->with('success', 'Venda excluída com sucesso!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao excluir venda: ' . $e->getMessage()]);
        }
    }

    /**
     * Complete a sale
     */
    public function complete(Sale $sale): RedirectResponse
    {
        // $this->authorize('update', $sale); // Temporariamente desabilitado
        
        if ($sale->status !== 'pending') {
            return back()->with('error', 'Apenas vendas pendentes podem ser concluídas.');
        }

        // Usar SalePaymentSyncService para sincronizar com contas a receber
        $syncService = new \App\Services\Refactored\SalePaymentSyncService();
        $syncService->markSalePaid($sale);

        return back()->with('success', 'Venda concluída com sucesso!');
    }

    /**
     * Cancel a sale
     */
    public function cancel(Sale $sale): RedirectResponse
    {
        // $this->authorize('update', $sale); // Temporariamente desabilitado
        
        if (!$sale->canBeCancelled()) {
            return back()->with('error', 'Esta venda não pode ser cancelada.');
        }

        $sale->update(['status' => 'cancelled']);

        return back()->with('success', 'Venda cancelada com sucesso!');
    }
}
