<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Product;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\ExportService;

class ReportController extends Controller
{
    protected $exportService;

    public function __construct(ExportService $exportService)
    {
        $this->exportService = $exportService;
    }
    /**
     * Display the main reports dashboard
     */
    public function index(): InertiaResponse
    {
        $teamId = Auth::user()->current_team_id;
        
        // Vendas por período
        $salesData = $this->getSalesReport($teamId);
        
        // Relatório financeiro
        $financialData = $this->getFinancialReport($teamId);
        
        // Top produtos
        $topProducts = $this->getTopProductsReport($teamId);
        
        // Top clientes
        $topCustomers = $this->getTopCustomersReport($teamId);

        return Inertia::render('Reports/Index', [
            'salesReport' => $salesData,
            'financialReport' => $financialData,
            'topProducts' => $topProducts,
            'topCustomers' => $topCustomers,
        ]);
    }

    /**
     * Sales Report
     */
    public function sales(Request $request): InertiaResponse
    {
        $teamId = Auth::user()->current_team_id;
        $period = $request->get('period', '30'); // 30, 90, 365 days
        
        $salesData = $this->getSalesReport($teamId, $period);
        
        // Vendas por mês (últimos 12 meses)
        $monthlyData = Sale::where('team_id', $teamId)
            ->where('created_at', '>=', Carbon::now()->subMonths(12))
            ->selectRaw('
                YEAR(created_at) as year,
                MONTH(created_at) as month,
                COUNT(*) as count,
                SUM(total) as total
            ')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function($item) {
                return [
                    'period' => Carbon::create($item->year, $item->month)->format('M Y'),
                    'count' => $item->count,
                    'total' => $item->total,
                ];
            });

        // Vendas por status
        $statusData = Sale::where('team_id', $teamId)
            ->selectRaw('status, COUNT(*) as count, SUM(total) as total')
            ->groupBy('status')
            ->get();

        return Inertia::render('Reports/Sales', [
            'salesData' => $salesData,
            'monthlyData' => $monthlyData,
            'statusData' => $statusData,
            'period' => $period,
        ]);
    }

    /**
     * Financial Report
     */
    public function financial(Request $request): InertiaResponse
    {
        $user = Auth::user();
        if (!$user) {
            \Log::error('ReportController.financial - Usuário não autenticado');
            abort(401, 'Usuário não autenticado');
        }
        
        $teamId = $user->current_team_id;
        if (!$teamId) {
            \Log::error('ReportController.financial - Team ID não encontrado', ['user_id' => $user->id]);
            abort(400, 'Team não encontrado');
        }
        
        $period = $request->get('period', '30');
        \Log::info('ReportController.financial - Iniciando', ['team_id' => $teamId, 'period' => $period]);
        
        $financialData = $this->getFinancialReport($teamId, $period);
        \Log::info('ReportController.financial - Financial data', ['data' => $financialData]);
        
        // Contas a receber por mês
        $receivablesData = FinancialTransaction::where('team_id', $teamId)
            ->where('type', 'receivable')
            ->where('due_date', '>=', Carbon::now()->subDays($period))
            ->selectRaw('
                DATE(due_date) as date,
                COUNT(*) as count,
                SUM(amount) as total,
                SUM(CASE WHEN status = \'paid\' THEN amount ELSE 0 END) as paid,
                SUM(CASE WHEN status = \'pending\' THEN amount ELSE 0 END) as pending
            ')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Resumo por status
        $statusSummary = FinancialTransaction::where('team_id', $teamId)
            ->selectRaw('
                type,
                status,
                COUNT(*) as count,
                SUM(amount) as total
            ')
            ->groupBy('type', 'status')
            ->get();

        \Log::info('ReportController.financial - Receivables data', ['count' => $receivablesData->count(), 'data' => $receivablesData->toArray()]);
        \Log::info('ReportController.financial - Status summary', ['count' => $statusSummary->count(), 'data' => $statusSummary->toArray()]);

        return Inertia::render('Reports/Financial', [
            'financialData' => $financialData,
            'receivablesData' => $receivablesData,
            'statusSummary' => $statusSummary,
            'period' => $period,
        ]);
    }

    /**
     * Products Report
     */
    public function products(): InertiaResponse
    {
        $teamId = Auth::user()->current_team_id;
        
        $topProducts = $this->getTopProductsReport($teamId);
        
        // Produtos com baixo estoque
        $lowStockProducts = Product::where('team_id', $teamId)
            ->whereRaw('stock_quantity <= min_stock')
            ->with('category')
            ->get();

        // Produtos sem vendas
        $noSalesProducts = Product::where('team_id', $teamId)
            ->whereDoesntHave('saleItems')
            ->with('category')
            ->get();

        return Inertia::render('Reports/Products', [
            'topProducts' => $topProducts,
            'lowStockProducts' => $lowStockProducts,
            'noSalesProducts' => $noSalesProducts,
        ]);
    }

    /**
     * Customers Report
     */
    public function customers(): InertiaResponse
    {
        $teamId = Auth::user()->current_team_id;
        
        $topCustomers = $this->getTopCustomersReport($teamId);
        
        // Novos clientes por mês
        $newCustomersData = Customer::where('customers.team_id', $teamId)
            ->where('customers.created_at', '>=', Carbon::now()->subMonths(12))
            ->selectRaw('
                YEAR(customers.created_at) as year,
                MONTH(customers.created_at) as month,
                COUNT(*) as count
            ')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get()
            ->map(function($item) {
                return [
                    'period' => Carbon::create($item->year, $item->month)->format('M Y'),
                    'count' => $item->count,
                ];
            });

        // Clientes sem compras
        $inactiveCustomers = Customer::where('customers.team_id', $teamId)
            ->whereDoesntHave('sales')
            ->get();

        return Inertia::render('Reports/Customers', [
            'topCustomers' => $topCustomers,
            'newCustomersData' => $newCustomersData,
            'inactiveCustomers' => $inactiveCustomers,
        ]);
    }

    // Helper Methods
    private function getSalesReport($teamId, $period = 30)
    {
        return Sale::where('team_id', $teamId)
            ->where('created_at', '>=', Carbon::now()->subDays($period))
            ->selectRaw('
                COUNT(*) as total_sales,
                SUM(total) as total_revenue,
                AVG(total) as average_sale,
                SUM(CASE WHEN status = \'completed\' THEN 1 ELSE 0 END) as completed_sales,
                SUM(CASE WHEN status = \'pending\' THEN 1 ELSE 0 END) as pending_sales,
                SUM(CASE WHEN status = \'cancelled\' THEN 1 ELSE 0 END) as cancelled_sales
            ')
            ->first();
    }

    private function getFinancialReport($teamId, $period = 30)
    {
        // LÓGICA CORRETA: Total = Pendente + Pago + Em Atraso (mesmo período de due_date)
        return FinancialTransaction::where('team_id', $teamId)
            ->where('due_date', '>=', Carbon::now()->subDays($period))
            ->selectRaw('
                COUNT(*) as total_transactions,
                SUM(CASE WHEN type = \'receivable\' THEN amount ELSE 0 END) as total_receivables,
                SUM(CASE WHEN type = \'payable\' THEN amount ELSE 0 END) as total_payables,
                SUM(CASE WHEN type = \'receivable\' AND status = \'paid\' THEN amount ELSE 0 END) as paid_receivables,
                SUM(CASE WHEN type = \'receivable\' AND status = \'pending\' THEN amount ELSE 0 END) as pending_receivables,
                SUM(CASE WHEN type = \'receivable\' AND status = \'overdue\' THEN amount ELSE 0 END) as overdue_receivables
            ')
            ->first();
    }

    private function getTopProductsReport($teamId, $limit = 10)
    {
        return Product::where('team_id', $teamId)
            ->with('category')
            ->leftJoin('sale_items', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('
                products.*,
                COUNT(sale_items.id) as sales_count,
                SUM(sale_items.quantity) as total_quantity,
                SUM(sale_items.total_price) as total_revenue
            ')
            ->groupBy('products.id', 'products.team_id', 'products.category_id', 'products.name', 'products.description', 'products.sku', 'products.barcode', 'products.price', 'products.cost_price', 'products.stock_quantity', 'products.min_stock', 'products.unit', 'products.images', 'products.is_active', 'products.track_stock', 'products.weight', 'products.dimensions', 'products.created_at', 'products.updated_at')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get();
    }

    private function getTopCustomersReport($teamId, $limit = 10)
    {
        return Customer::where('customers.team_id', $teamId)
            ->leftJoin('sales', 'customers.id', '=', 'sales.customer_id')
            ->selectRaw('
                customers.*,
                COUNT(sales.id) as sales_count,
                COALESCE(SUM(sales.total), 0) as total_spent
            ')
            ->groupBy('customers.id', 'customers.team_id', 'customers.name', 'customers.email', 'customers.phone', 'customers.birth_date', 'customers.document', 'customers.address', 'customers.status', 'customers.notes', 'customers.created_at', 'customers.updated_at')
            ->orderByDesc('total_spent')
            ->orderBy('customers.name') // Em caso de empate, ordena por nome
            ->limit($limit)
            ->get();
    }

    /**
     * Export Overview Report
     */
    public function exportOverview(Request $request)
    {
        $format = $request->get('format', 'excel'); // excel, pdf, csv
        $filters = $request->only(['period', 'status', 'date_from', 'date_to']);
        
        try {
            if (!$this->exportService->canExport('overview')) {
                abort(403, 'Não autorizado a exportar relatórios');
            }

            // Validar tipo de relatório - APENAS PDF DISPONÍVEL
            if ($format !== 'pdf') {
                return response()->json([
                    'error' => 'Formato de exportação não disponível',
                    'message' => 'Atualmente, apenas exportação em PDF está disponível. Excel e CSV foram temporariamente desabilitados.',
                    'available_formats' => ['pdf']
                ], 400);
            }

            $teamId = Auth::user()->current_team_id;
            
            \Log::info('ReportController.exportOverview - Iniciando exportação', [
                'user_id' => Auth::id(),
                'team_id' => $teamId,
                'format' => $format,
                'filters' => $filters
            ]);
            
            // Buscar dados do overview
            $data = collect([
                'sales_report' => $this->getSalesReport($teamId, $filters['period'] ?? '30'),
                'financial_report' => $this->getFinancialReport($teamId, $filters['period'] ?? '30'),
                'top_products' => $this->getTopProductsReport($teamId, 10),
                'top_customers' => $this->getTopCustomersReport($teamId, 10),
                'recent_sales' => Sale::where('team_id', $teamId)
                    ->with(['customer', 'user', 'items'])
                    ->latest()
                    ->limit(50)
                    ->get(),
            ]);

            // Log da exportação (antes de executar para rastrear tentativas)
            $this->exportService->logExport('overview', $format, $filters);

            $startTime = microtime(true);

            // Exportar conforme formato
            switch ($format) {
                case 'pdf':
                    $result = $this->exportService->exportToPDF('overview', $data, [], $filters);
                    break;
                default:
                    $result = $this->exportService->exportToExcel('overview', $data, [], $filters);
                    break;
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            \Log::info('ReportController.exportOverview - Exportação concluída com sucesso', [
                'user_id' => Auth::id(),
                'team_id' => $teamId,
                'format' => $format,
                'execution_time_ms' => $executionTime
            ]);

            return $result;

        } catch (\Exception $e) {
            \Log::error('ReportController.exportOverview - Erro ao exportar', [
                'user_id' => Auth::id(),
                'team_id' => Auth::user()->current_team_id ?? null,
                'format' => $format,
                'filters' => $filters,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'error' => 'Erro ao exportar relatório',
                'message' => 'Ocorreu um erro ao gerar o arquivo. Por favor, tente novamente.',
                'details' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Export Sales Report
     */
    public function exportSales(Request $request)
    {
        $format = $request->get('format', 'excel');
        $filters = $request->only(['period', 'status', 'customer_id', 'date_from', 'date_to']);
        
        try {
            if (!$this->exportService->canExport('sales')) {
                abort(403, 'Não autorizado a exportar relatórios de vendas');
            }

            // Validar formato - APENAS PDF DISPONÍVEL
            if ($format !== 'pdf') {
                return response()->json([
                    'error' => 'Formato de exportação não disponível',
                    'message' => 'Atualmente, apenas exportação em PDF está disponível. Excel e CSV foram temporariamente desabilitados.',
                    'available_formats' => ['pdf']
                ], 400);
            }

            $teamId = Auth::user()->current_team_id;
            
            \Log::info('ReportController.exportSales - Iniciando exportação', [
                'user_id' => Auth::id(),
                'team_id' => $teamId,
                'format' => $format,
                'filters' => $filters
            ]);
            
            // Query base
            $query = Sale::where('team_id', $teamId)
                ->with(['customer', 'user', 'sale_items.product']);

            // Aplicar filtros
            if (!empty($filters['period'])) {
                $query->where('created_at', '>=', Carbon::now()->subDays($filters['period']));
            }

            if (!empty($filters['status'])) {
                if (is_array($filters['status'])) {
                    $query->whereIn('status', $filters['status']);
                } else {
                    $query->where('status', $filters['status']);
                }
            }

            if (!empty($filters['customer_id'])) {
                $query->where('customer_id', $filters['customer_id']);
            }

            if (!empty($filters['date_from'])) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            }

            $sales = $query->latest()->get();

            // Log da exportação
            $this->exportService->logExport('sales', $format, $filters);

            $startTime = microtime(true);

            // Exportar conforme formato
            switch ($format) {
                case 'pdf':
                    $result = $this->exportService->exportToPDF('sales', $sales, [], $filters);
                    break;
                case 'csv':
                    $result = $this->exportService->exportToCSV('sales', $sales, [], $filters);
                    break;
                default:
                    $result = $this->exportService->exportToExcel('sales', $sales, [], $filters);
                    break;
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            \Log::info('ReportController.exportSales - Exportação concluída', [
                'user_id' => Auth::id(),
                'team_id' => $teamId,
                'format' => $format,
                'records' => $sales->count(),
                'execution_time_ms' => $executionTime
            ]);

            return $result;

        } catch (\Exception $e) {
            \Log::error('ReportController.exportSales - Erro ao exportar', [
                'user_id' => Auth::id(),
                'team_id' => Auth::user()->current_team_id ?? null,
                'format' => $format,
                'filters' => $filters,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erro ao exportar relatório de vendas',
                'message' => 'Ocorreu um erro ao gerar o arquivo. Por favor, tente novamente.',
                'details' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Export Financial Report
     */
    public function exportFinancial(Request $request)
    {
        $format = $request->get('format', 'excel');
        $filters = $request->only(['period', 'type', 'status', 'date_from', 'date_to', 'category']);
        
        if (!$this->exportService->canExport('financial')) {
            abort(403, 'Não autorizado a exportar relatórios financeiros');
        }

        // Validar formato - APENAS PDF DISPONÍVEL
        if ($format !== 'pdf') {
            return response()->json([
                'error' => 'Formato de exportação não disponível',
                'message' => 'Atualmente, apenas exportação em PDF está disponível. Excel e CSV foram temporariamente desabilitados.',
                'available_formats' => ['pdf']
            ], 400);
        }

        $teamId = Auth::user()->current_team_id;
        
        // Query base
        $query = FinancialTransaction::where('team_id', $teamId)
            ->with(['supplier', 'customer']);

        // Aplicar filtros
        if (!empty($filters['period'])) {
            $query->where('created_at', '>=', Carbon::now()->subDays($filters['period']));
        }

        if (!empty($filters['type'])) {
            if (is_array($filters['type'])) {
                $query->whereIn('type', $filters['type']);
            } else {
                $query->where('type', $filters['type']);
            }
        }

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('status', $filters['status']);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $transactions = $query->latest()->get();

        // Log da exportação
        $this->exportService->logExport('financial', $format, $filters);

        // Exportar conforme formato
        switch ($format) {
            case 'pdf':
                return $this->exportService->exportToPDF('financial', $transactions, [], $filters);
            case 'csv':
                return $this->exportService->exportToCSV('financial', $transactions, [], $filters);
            default:
                return $this->exportService->exportToExcel('financial', $transactions, [], $filters);
        }
    }

    /**
     * Export Products Report
     */
    public function exportProducts(Request $request)
    {
        $format = $request->get('format', 'excel');
        $filters = $request->only(['category_id', 'status', 'stock_status', 'has_sales']);
        
        if (!$this->exportService->canExport('products')) {
            abort(403, 'Não autorizado a exportar relatórios de produtos');
        }

        // Validar formato - APENAS PDF DISPONÍVEL
        if ($format !== 'pdf') {
            return response()->json([
                'error' => 'Formato de exportação não disponível',
                'message' => 'Atualmente, apenas exportação em PDF está disponível. Excel e CSV foram temporariamente desabilitados.',
                'available_formats' => ['pdf']
            ], 400);
        }

        $teamId = Auth::user()->current_team_id;
        
        // Query base
        $query = Product::where('team_id', $teamId)
            ->with(['category', 'supplier'])
            ->leftJoin('sale_items', 'products.id', '=', 'sale_items.product_id')
            ->selectRaw('
                products.*,
                COUNT(sale_items.id) as sales_count,
                SUM(sale_items.quantity) as total_quantity,
                SUM(sale_items.total_price) as total_revenue,
                MAX(sale_items.created_at) as last_sale_at
            ')
            ->groupBy('products.id');

        // Aplicar filtros
        if (!empty($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        }

        if (!empty($filters['status'])) {
            $isActive = $filters['status'] === 'active';
            $query->where('products.is_active', $isActive);
        }

        if (!empty($filters['stock_status'])) {
            switch ($filters['stock_status']) {
                case 'low':
                    $query->whereRaw('products.stock_quantity <= products.min_stock');
                    break;
                case 'zero':
                    $query->where('products.stock_quantity', 0);
                    break;
                case 'ok':
                    $query->whereRaw('products.stock_quantity > products.min_stock');
                    break;
            }
        }

        if (!empty($filters['has_sales'])) {
            if ($filters['has_sales'] === 'true') {
                $query->havingRaw('COUNT(sale_items.id) > 0');
            } else {
                $query->havingRaw('COUNT(sale_items.id) = 0');
            }
        }

        $products = $query->get();

        // Log da exportação
        $this->exportService->logExport('products', $format, $filters);

        // Exportar conforme formato
        switch ($format) {
            case 'pdf':
                return $this->exportService->exportToPDF('products', $products, [], $filters);
            case 'csv':
                return $this->exportService->exportToCSV('products', $products, [], $filters);
            default:
                return $this->exportService->exportToExcel('products', $products, [], $filters);
        }
    }

    /**
     * Export Customers Report
     */
    public function exportCustomers(Request $request)
    {
        $format = $request->get('format', 'excel');
        $filters = $request->only(['status', 'has_sales', 'segment', 'date_from', 'date_to']);
        
        if (!$this->exportService->canExport('customers')) {
            abort(403, 'Não autorizado a exportar relatórios de clientes');
        }

        // Validar formato - APENAS PDF DISPONÍVEL
        if ($format !== 'pdf') {
            return response()->json([
                'error' => 'Formato de exportação não disponível',
                'message' => 'Atualmente, apenas exportação em PDF está disponível. Excel e CSV foram temporariamente desabilitados.',
                'available_formats' => ['pdf']
            ], 400);
        }

        $teamId = Auth::user()->current_team_id;
        
        // Query base
        $query = Customer::where('customers.team_id', $teamId)
            ->leftJoin('sales', 'customers.id', '=', 'sales.customer_id')
            ->selectRaw('
                customers.*,
                COUNT(sales.id) as sales_count,
                COALESCE(SUM(sales.total), 0) as total_spent,
                MIN(sales.created_at) as first_sale_at,
                MAX(sales.created_at) as last_sale_at
            ')
            ->groupBy('customers.id');

        // Aplicar filtros
        if (!empty($filters['status'])) {
            $query->where('customers.status', $filters['status']);
        }

        if (!empty($filters['has_sales'])) {
            if ($filters['has_sales'] === 'true') {
                $query->havingRaw('COUNT(sales.id) > 0');
            } else {
                $query->havingRaw('COUNT(sales.id) = 0');
            }
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('customers.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('customers.created_at', '<=', $filters['date_to']);
        }

        $customers = $query->get();

        // Aplicar filtro de segmento após busca (baseado em lógica)
        if (!empty($filters['segment'])) {
            $customers = $customers->filter(function ($customer) use ($filters) {
                $segment = $this->getCustomerSegment($customer);
                return strtolower($segment) === strtolower($filters['segment']);
            });
        }

        // Log da exportação
        $this->exportService->logExport('customers', $format, $filters);

        // Exportar conforme formato
        switch ($format) {
            case 'pdf':
                return $this->exportService->exportToPDF('customers', $customers, [], $filters);
            case 'csv':
                return $this->exportService->exportToCSV('customers', $customers, [], $filters);
            default:
                return $this->exportService->exportToExcel('customers', $customers, [], $filters);
        }
    }

    /**
     * Get customer segment
     */
    private function getCustomerSegment($customer): string
    {
        $totalSpent = $customer->total_spent ?? 0;
        $salesCount = $customer->sales_count ?? 0;

        if ($salesCount == 0) {
            return 'Sem Compras';
        } elseif ($totalSpent >= 5000) {
            return 'VIP';
        } elseif ($totalSpent >= 1000) {
            return 'Premium';
        } elseif ($salesCount >= 5) {
            return 'Frequente';
        } else {
            return 'Regular';
        }
    }
}