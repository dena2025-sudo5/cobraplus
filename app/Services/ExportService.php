<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ExportService
{
    /**
     * Obter usuário autenticado (lazy loading)
     */
    protected function getUser()
    {
        return Auth::user();
    }

    /**
     * Obter team ID do usuário atual (lazy loading)
     */
    protected function getTeamId()
    {
        return Auth::user()?->current_team_id;
    }

    /**
     * Exportar dados para Excel
     */
    public function exportToExcel(string $reportType, Collection $data, array $headers = [], array $filters = []): \Illuminate\Http\Response
    {
        try {
            $fileName = $this->generateFileName($reportType, 'xlsx', $filters);
            
            $exportClass = $this->getExportClass($reportType);
            
            \Log::info('ExportService.exportToExcel - Gerando arquivo', [
                'report_type' => $reportType,
                'export_class' => $exportClass,
                'file_name' => $fileName,
                'team_id' => $this->getTeamId(),
                'data_count' => $data->count()
            ]);
            
            $binary = Excel::raw(
                new $exportClass($data, $headers, $filters, $this->getTeamId()),
                \Maatwebsite\Excel\Excel::XLSX
            );
            
            $fileSize = strlen($binary);
            
            \Log::info('ExportService.exportToExcel - Arquivo gerado com sucesso', [
                'report_type' => $reportType,
                'file_name' => $fileName,
                'file_size_bytes' => $fileSize
            ]);
            
            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Content-Length' => $fileSize
            ]);
            
        } catch (\Exception $e) {
            \Log::error('ExportService.exportToExcel - Erro ao gerar Excel', [
                'report_type' => $reportType,
                'team_id' => $this->getTeamId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            throw $e;
        }
    }

    /**
     * Exportar dados para PDF
     */
    public function exportToPDF(string $reportType, Collection $data, array $headers = [], array $filters = []): \Illuminate\Http\Response
    {
        $fileName = $this->generateFileName($reportType, 'pdf', $filters);
        
        $viewData = [
            'data' => $data,
            'headers' => $headers,
            'filters' => $filters,
            'reportType' => $reportType,
            'generatedAt' => Carbon::now()->format('d/m/Y H:i:s'),
            'user' => $this->getUser(),
            'teamId' => $this->getTeamId()
        ];

        $pdf = Pdf::loadView('exports.pdf.' . strtolower($reportType), $viewData)
                  ->setPaper('a4', 'landscape')
                  ->setOptions([
                      'isHtml5ParserEnabled' => true,
                      'isRemoteEnabled' => true,
                      'defaultFont' => 'Arial'
                  ]);

        return $pdf->download($fileName);
    }

    /**
     * Exportar dados para CSV
     */
    public function exportToCSV(string $reportType, Collection $data, array $headers = [], array $filters = []): \Illuminate\Http\Response
    {
        try {
            $fileName = $this->generateFileName($reportType, 'csv', $filters);
            
            $exportClass = $this->getExportClass($reportType);
            
            \Log::info('ExportService.exportToCSV - Gerando arquivo', [
                'report_type' => $reportType,
                'export_class' => $exportClass,
                'file_name' => $fileName,
                'team_id' => $this->getTeamId(),
                'data_count' => $data->count()
            ]);
            
            $binary = Excel::raw(
                new $exportClass($data, $headers, $filters, $this->getTeamId()),
                \Maatwebsite\Excel\Excel::CSV
            );
            
            $fileSize = strlen($binary);
            
            \Log::info('ExportService.exportToCSV - Arquivo gerado com sucesso', [
                'report_type' => $reportType,
                'file_name' => $fileName,
                'file_size_bytes' => $fileSize
            ]);
            
            return response($binary, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Content-Length' => $fileSize
            ]);
            
        } catch (\Exception $e) {
            \Log::error('ExportService.exportToCSV - Erro ao gerar CSV', [
                'report_type' => $reportType,
                'team_id' => $this->getTeamId(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            throw $e;
        }
    }

    /**
     * Cache de dados para relatórios pesados
     */
    public function getCachedReportData(string $cacheKey, callable $dataCallback, int $minutes = 30): Collection
    {
        return Cache::remember($cacheKey, $minutes * 60, function () use ($dataCallback) {
            return $dataCallback();
        });
    }

    /**
     * Limpar cache de relatórios
     */
    public function clearReportCache(string $pattern = 'reports_*'): void
    {
        $keys = Cache::getRedis()->keys($pattern);
        if (!empty($keys)) {
            Cache::getRedis()->del($keys);
        }
    }

    /**
     * Gerar nome único para arquivo
     */
    protected function generateFileName(string $reportType, string $extension, array $filters = []): string
    {
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $filterSuffix = '';
        
        if (!empty($filters)) {
            if (isset($filters['period'])) {
                $filterSuffix .= '_' . $filters['period'] . 'dias';
            }
            if (isset($filters['status'])) {
                $filterSuffix .= '_' . implode('-', (array)$filters['status']);
            }
            if (isset($filters['date_from']) && isset($filters['date_to'])) {
                $from = Carbon::parse($filters['date_from'])->format('d-m');
                $to = Carbon::parse($filters['date_to'])->format('d-m');
                $filterSuffix .= "_{$from}_ate_{$to}";
            }
        }

        return "relatorio_{$reportType}_{$timestamp}{$filterSuffix}.{$extension}";
    }

    /**
     * Obter classe de exportação apropriada
     */
    protected function getExportClass(string $reportType): string
    {
        $exportClasses = [
            'sales' => \App\Exports\SalesExport::class,
            'financial' => \App\Exports\FinancialExport::class,
            'products' => \App\Exports\ProductsExport::class,
            'customers' => \App\Exports\CustomersExport::class,
            'overview' => \App\Exports\OverviewExport::class,
        ];

        return $exportClasses[$reportType] ?? \App\Exports\DefaultExport::class;
    }

    /**
     * Aplicar formatação de moeda brasileira
     */
    public function formatCurrency($value): string
    {
        if (is_null($value) || $value === '') return 'R$ 0,00';
        
        return 'R$ ' . number_format((float)$value, 2, ',', '.');
    }

    /**
     * Aplicar formatação de data brasileira
     */
    public function formatDate($date): string
    {
        if (is_null($date)) return '';
        
        return Carbon::parse($date)->format('d/m/Y');
    }

    /**
     * Aplicar formatação de data e hora brasileira
     */
    public function formatDateTime($dateTime): string
    {
        if (is_null($dateTime)) return '';
        
        return Carbon::parse($dateTime)->format('d/m/Y H:i:s');
    }

    /**
     * Registrar histórico de exportação
     */
    public function logExport(string $reportType, string $format, array $filters = [], int $fileSize = null): void
    {
        try {
            \App\Models\ExportHistory::create([
                'user_id' => $this->getUser()?->id,
                'team_id' => $this->getTeamId(),
                'report_type' => $reportType,
                'format' => $format,
                'filters' => json_encode($filters),
                'exported_at' => Carbon::now(),
                'file_size' => $fileSize,
            ]);
        } catch (\Exception $e) {
            \Log::warning('Failed to log export history: ' . $e->getMessage(), [
                'user_id' => $this->getUser()?->id,
                'team_id' => $this->getTeamId(),
                'report_type' => $reportType,
                'format' => $format
            ]);
        }
    }

    /**
     * Validar permissões de exportação
     */
    public function canExport(string $reportType): bool
    {
        if (!$this->getUser()) {
            return false;
        }
        
        // Validar tipos de relatório permitidos
        $allowedTypes = ['sales', 'financial', 'products', 'customers', 'overview'];
        if (!in_array($reportType, $allowedTypes)) {
            return false;
        }
        
        try {
            // Rate limiting básico: máximo 10 exportações por usuário por hora
            $recentExports = \App\Models\ExportHistory::where('user_id', $this->getUser()->id)
                ->where('exported_at', '>=', Carbon::now()->subHour())
                ->count();
                
            if ($recentExports >= 10) {
                return false;
            }
        } catch (\Exception $e) {
            // Se houve erro na consulta de rate limiting, permitir (fail-safe)
            \Log::warning('ExportService.canExport - Erro no rate limiting, permitindo exportação', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()->id
            ]);
        }
        
        // Verificar permissões específicas por tipo de relatório
        $permissions = [
            'sales' => 'view_sales_reports',
            'financial' => 'view_financial_reports',
            'products' => 'view_products_reports', 
            'customers' => 'view_customers_reports',
            'overview' => 'view_overview_reports',
        ];

        $permission = $permissions[$reportType] ?? 'view_reports';
        
        // Implementar lógica de permissões mais robusta aqui
        // Por enquanto, permitir para usuários autenticados com rate limiting
        return true;
    }

    /**
     * Obter estatísticas de uso de exportação
     */
    public function getExportStats(): array
    {
        $teamId = $this->getTeamId();
        $stats = Cache::remember("export_stats_team_{$teamId}", 3600, function () use ($teamId) {
            return [
                'total_exports' => \App\Models\ExportHistory::where('team_id', $teamId)->count(),
                'exports_today' => \App\Models\ExportHistory::where('team_id', $teamId)
                    ->whereDate('exported_at', Carbon::today())->count(),
                'most_exported_type' => \App\Models\ExportHistory::where('team_id', $teamId)
                    ->groupBy('report_type')
                    ->orderByRaw('COUNT(*) DESC')
                    ->pluck('report_type')
                    ->first(),
                'favorite_format' => \App\Models\ExportHistory::where('team_id', $teamId)
                    ->groupBy('format')
                    ->orderByRaw('COUNT(*) DESC')
                    ->pluck('format')
                    ->first(),
            ];
        });

        return $stats;
    }
}