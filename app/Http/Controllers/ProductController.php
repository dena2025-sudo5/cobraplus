<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProductController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $user = Auth::user();
        Log::info('ProductController.index iniciado', [
            'user_email' => $user->email,
            'user_id' => $user->id,
            'team_id' => $user->currentTeam->id ?? 'null',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        try {
            $query = Product::where('team_id', Auth::user()->currentTeam->id)
                ->with(['category' => function($query) {
                    $query->select('id', 'name', 'color', 'icon');
                }])
                ->select('id', 'name', 'description', 'sku', 'price', 'cost_price', 'stock_quantity', 'unit', 'category_id', 'is_active', 'track_stock', 'min_stock')
                ->latest();

            Log::debug('Query de produtos criada com sucesso', [
                'user_email' => $user->email,
                'team_id' => $user->currentTeam->id
            ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($request->status === 'low_stock') {
                $query->whereRaw('stock_quantity <= min_stock');
            }
        }

        $products = $query->paginate(15);

        $categories = Category::where('team_id', Auth::user()->currentTeam->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

            Log::info('Produtos carregados com sucesso', [
                'user_email' => $user->email,
                'total_products' => $products->total(),
                'current_page' => $products->currentPage(),
                'total_categories' => $categories->count()
            ]);

            return Inertia::render('Products/Index', [
                'products' => $products,
                'categories' => $categories,
                'filters' => $request->only(['search', 'category', 'status']),
            ]);

        } catch (\Exception $e) {
            Log::error('Erro no ProductController.index', [
                'user_email' => $user->email,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'team_id' => $user->currentTeam->id ?? 'null'
            ]);
            
            throw $e;
        }
    }

    public function create()
    {
        $categories = Category::where('team_id', Auth::user()->currentTeam->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Products/Create', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sku' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'cost_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:10',
            'barcode' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'track_stock' => 'boolean',
            'weight' => 'nullable|numeric|min:0',
        ]);

        // Mapear min_stock_level para min_stock
        if (isset($validated['min_stock_level'])) {
            $validated['min_stock'] = $validated['min_stock_level'];
            unset($validated['min_stock_level']);
        } else {
            $validated['min_stock'] = 0;
        }

        // Verificar se a categoria pertence à equipe
        $category = Category::where('team_id', Auth::user()->currentTeam->id)
            ->findOrFail($validated['category_id']);

        // Gerar SKU único se não fornecido
        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateSku($validated['name'], Auth::user()->currentTeam->id);
        }

        $team = Auth::user()->currentTeam;
        $validated['team_id'] = $team->id;
        
        // Adicionar valores padrão para campos opcionais
        $validated['unit'] = $validated['unit'] ?? 'un';
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['track_stock'] = $validated['track_stock'] ?? true;
        $validated['cost_price'] = $validated['cost_price'] ?? 0;
        $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
        $validated['weight'] = $validated['weight'] ?? null;
        $validated['dimensions'] = null;
        $validated['barcode'] = $validated['barcode'] ?? null;

        $idempotencyKey = $request->header('X-Idempotency-Key', 'product_' . md5(
            $team->id . 
            ($validated['name'] ?? '') . 
            ($validated['sku'] ?? '')
        ));

        try {
            DB::transaction(function() use ($validated, $team, $idempotencyKey, &$product) {
                $quotaService = app(\App\Services\PlanQuotaService::class);
                $quotaCheck = $quotaService->checkAndIncrement($team, 'products', 1, $idempotencyKey);
                
                if (!$quotaCheck['success']) {
                    throw new \Exception($quotaCheck['message'] ?? 'Limite de produtos do plano excedido');
                }
                
                $product = Product::create($validated);
            });
            
            return redirect('/products')->with('success', 'Produto criado com sucesso!');
            
        } catch (\Exception $e) {
            return redirect('/products')
                ->with('error', $e->getMessage())
                ->withInput();
        }
    }

    public function show(Product $product)
    {
        // Verificar se o produto pertence à equipe do usuário
        if ($product->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $product->load('category');

        return Inertia::render('Products/Show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product)
    {
        // Verificar se o produto pertence à equipe do usuário
        if ($product->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $product->load('category');

        $categories = Category::where('team_id', Auth::user()->currentTeam->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Products/Edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        // Verificar se o produto pertence à equipe do usuário
        if ($product->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'sku' => 'nullable|string|max:255',
            'cost_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:10',
            'barcode' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'track_stock' => 'boolean',
            'weight' => 'nullable|numeric|min:0',
            'dimensions' => 'nullable|array',
            'dimensions.height' => 'nullable|numeric|min:0',
            'dimensions.width' => 'nullable|numeric|min:0',
            'dimensions.depth' => 'nullable|numeric|min:0',
        ]);

        // Mapear min_stock_level para min_stock
        if (isset($validated['min_stock_level'])) {
            $validated['min_stock'] = $validated['min_stock_level'];
            unset($validated['min_stock_level']);
        } else {
            $validated['min_stock'] = 0;
        }

        // Verificar se a categoria pertence à equipe
        $category = Category::where('team_id', Auth::user()->currentTeam->id)
            ->findOrFail($validated['category_id']);

        // Verificar se SKU é único (exceto para o produto atual)
        $skuExists = Product::where('team_id', Auth::user()->currentTeam->id)
            ->where('sku', $validated['sku'])
            ->where('id', '!=', $product->id)
            ->exists();

        if ($skuExists) {
            return back()->withErrors(['sku' => 'Este SKU já está sendo usado por outro produto.']);
        }

        // Processar dimensões
        if (isset($validated['dimensions']) && array_filter($validated['dimensions'])) {
            $validated['dimensions'] = array_filter($validated['dimensions']);
        } else {
            $validated['dimensions'] = null;
        }

        try {
            $product->update($validated);
            return back()->with('success', 'Produto atualizado com sucesso!');
        } catch (\Exception $e) {
            \Log::error('Erro ao atualizar produto: ' . $e->getMessage());
            return back()->with('error', 'Erro ao atualizar produto. Tente novamente.');
        }
    }

    public function destroy(Product $product)
    {
        // Verificar se o produto pertence à equipe do usuário
        if ($product->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $product->delete();

        return redirect('/products')
            ->with('success', 'Produto excluído com sucesso!');
    }

    private function generateSku(string $name, int $teamId): string
    {
        $base = strtoupper(Str::slug(Str::limit($name, 20, ''), ''));
        $base = str_replace('-', '', $base);
        
        $counter = 1;
        $sku = $base;

        while (Product::where('team_id', $teamId)->where('sku', $sku)->exists()) {
            $sku = $base . $counter;
            $counter++;
        }

        return $sku;
    }
}