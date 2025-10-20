<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CategoryController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $user = Auth::user();
        Log::info('CategoryController.index iniciado', [
            'user_email' => $user->email,
            'user_id' => $user->id,
            'team_id' => $user->currentTeam->id ?? 'null',
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        try {
            $query = Category::where('team_id', Auth::user()->currentTeam->id)
                ->withCount('products')
                ->orderBy('sort_order')
                ->orderBy('name');

            Log::debug('Query de categorias criada com sucesso', [
                'user_email' => $user->email,
                'team_id' => $user->currentTeam->id
            ]);

        // Filtros
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

            $categories = $query->paginate(12);

            Log::info('Categorias carregadas com sucesso', [
                'user_email' => $user->email,
                'total_categories' => $categories->total(),
                'current_page' => $categories->currentPage()
            ]);

            return Inertia::render('Categories/Index', [
                'categories' => $categories,
                'filters' => $request->only(['search', 'status']),
            ]);

        } catch (\Exception $e) {
            Log::error('Erro no CategoryController.index', [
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
        return Inertia::render('Categories/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'color' => 'required|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'icon' => 'required|string|max:50',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        // Verificar se o nome já existe na equipe
        $exists = Category::where('team_id', Auth::user()->currentTeam->id)
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => 'Já existe uma categoria com este nome.']);
        }

        $validated['team_id'] = Auth::user()->currentTeam->id;

        Category::create($validated);

        return redirect('/categories')
            ->with('success', 'Categoria criada com sucesso!');
    }

    public function show(Category $category)
    {
        // Verificar se a categoria pertence à equipe do usuário
        if ($category->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $category->load(['products' => function ($query) {
            $query->where('is_active', true)->latest()->take(10);
        }]);

        $stats = [
            'total_products' => $category->products()->count(),
            'active_products' => $category->products()->where('is_active', true)->count(),
            'total_stock_value' => $category->products()
                ->selectRaw('SUM(price * stock_quantity) as total')
                ->value('total') ?? 0,
        ];

        return Inertia::render('Categories/Show', [
            'category' => $category,
            'stats' => $stats,
        ]);
    }

    public function edit(Category $category)
    {
        // Verificar se a categoria pertence à equipe do usuário
        if ($category->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        return Inertia::render('Categories/Edit', [
            'category' => $category,
        ]);
    }

    public function update(Request $request, Category $category)
    {
        // Verificar se a categoria pertence à equipe do usuário
        if ($category->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'color' => 'required|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'icon' => 'required|string|max:50',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        // Verificar se o nome já existe na equipe (exceto a categoria atual)
        $exists = Category::where('team_id', Auth::user()->currentTeam->id)
            ->where('name', $validated['name'])
            ->where('id', '!=', $category->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => 'Já existe uma categoria com este nome.']);
        }

        $category->update($validated);

        return redirect('/categories')
            ->with('success', 'Categoria atualizada com sucesso!');
    }

    public function destroy(Category $category)
    {
        // Verificar se a categoria pertence à equipe do usuário
        if ($category->team_id !== Auth::user()->currentTeam->id) {
            abort(404);
        }

        // Verificar se há produtos na categoria
        if ($category->products()->exists()) {
            return back()->withErrors([
                'error' => 'Não é possível excluir uma categoria que possui produtos.'
            ]);
        }

        $category->delete();

        return redirect('/categories')
            ->with('success', 'Categoria excluída com sucesso!');
    }
}