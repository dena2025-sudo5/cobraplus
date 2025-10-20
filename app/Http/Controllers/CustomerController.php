<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers
     */
    public function index(Request $request)
    {

        
        $search = $request->get('search');
        $status = $request->get('status');
        
        $customers = Customer::query()
            ->where('team_id', auth()->user()->current_team_id)
            ->when($search, fn($query) => $query->search($search))
            ->when($status, fn($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();



        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Show the form for creating a new customer
     */
    public function create()
    {
        return Inertia::render('Customers/Create');
    }

    /**
     * Store a newly created customer
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->where('team_id', auth()->user()->current_team_id)
            ],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date_format:Y-m-d',
            'address' => 'nullable|array',
            'address.street' => 'nullable|string|max:255',
            'address.number' => 'nullable|string|max:20',
            'address.complement' => 'nullable|string|max:255',
            'address.neighborhood' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:2',
            'address.zipcode' => 'nullable|string|max:10',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $team = auth()->user()->currentTeam;
        $idempotencyKey = $request->header('X-Idempotency-Key', 'customer_' . md5(
            $team->id . 
            ($validated['name'] ?? '') . 
            ($validated['email'] ?? '') . 
            ($validated['phone'] ?? '')
        ));

        try {
            DB::transaction(function() use ($validated, $team, $idempotencyKey) {
                $quotaService = app(\App\Services\PlanQuotaService::class);
                $quotaCheck = $quotaService->checkAndIncrement($team, 'customers', 1, $idempotencyKey);
                
                if (!$quotaCheck['success']) {
                    throw new \Exception($quotaCheck['message'] ?? 'Limite de clientes do plano excedido');
                }
                
                $customer = new Customer($validated);
                $customer->team_id = $team->id;
                $customer->save();
            });

            return redirect('/customers')
                ->with('success', 'Cliente criado com sucesso!');
                
        } catch (\Exception $e) {
            return redirect('/customers')
                ->with('error', $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified customer
     */
    public function show(Customer $customer)
    {
        // Verificar se o cliente pertence à equipe atual
        if ($customer->team_id !== auth()->user()->current_team_id) {
            abort(404);
        }

        // Carregar vendas com itens e produtos (paginadas)
        $sales = $customer->sales()
            ->with(['items.product'])
            ->latest('sale_date')
            ->paginate(10, ['*'], 'sales_page')
            ->withQueryString();

        // Carregar transações financeiras (paginadas)
        $transactions = $customer->financialTransactions()
            ->latest('due_date')
            ->paginate(10, ['*'], 'transactions_page')
            ->withQueryString();

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'sales' => $sales,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Show the form for editing the specified customer
     */
    public function edit(Customer $customer)
    {
        // Verificar se o cliente pertence à equipe atual
        if ($customer->team_id !== auth()->user()->current_team_id) {
            abort(404);
        }

        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    /**
     * Update the specified customer
     */
    public function update(Request $request, Customer $customer)
    {
        // Verificar se o cliente pertence à equipe atual
        if ($customer->team_id !== auth()->user()->current_team_id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->where('team_id', auth()->user()->current_team_id)->ignore($customer->id)
            ],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date_format:Y-m-d',
            'address' => 'nullable|array',
            'address.street' => 'nullable|string|max:255',
            'address.number' => 'nullable|string|max:20',
            'address.complement' => 'nullable|string|max:255',
            'address.neighborhood' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:2',
            'address.zipcode' => 'nullable|string|max:10',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $customer->update($validated);

        session()->flash('success', 'Cliente atualizado com sucesso!');

        return back();
    }

    /**
     * Remove the specified customer
     */
    public function destroy(Customer $customer)
    {
        // Verificar se o cliente pertence à equipe atual
        if ($customer->team_id !== auth()->user()->current_team_id) {
            abort(404);
        }

        $customer->delete();

        return redirect('/customers')
            ->with('success', 'Cliente removido com sucesso!');
    }

    /**
     * Toggle customer status
     */
    public function toggleStatus(Customer $customer)
    {
        // Verificar se o cliente pertence à equipe atual
        if ($customer->team_id !== auth()->user()->current_team_id) {
            abort(404);
        }

        $customer->update([
            'status' => $customer->status === 'active' ? 'inactive' : 'active'
        ]);

        $status = $customer->status === 'active' ? 'ativado' : 'desativado';
        
        return back()->with('success', "Cliente {$status} com sucesso!");
    }
}
