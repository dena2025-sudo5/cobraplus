<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Carbon\Carbon;

class OverviewExport implements WithMultipleSheets
{
    protected $data;
    protected $headers;
    protected $filters;
    protected $teamId;

    public function __construct(Collection $data, array $headers = [], array $filters = [], $teamId = null)
    {
        $this->data = $data;
        $this->headers = $headers;
        $this->filters = $filters;
        $this->teamId = $teamId;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Aba de Resumo Geral
        $sheets[] = new OverviewSummarySheet($this->data, $this->filters, $this->teamId);

        // Aba de Vendas Recentes
        if (isset($this->data['recent_sales'])) {
            $sheets[] = new SalesExport($this->data['recent_sales'], [], $this->filters, $this->teamId);
        }

        // Aba de Top Produtos
        if (isset($this->data['top_products'])) {
            $sheets[] = new ProductsExport($this->data['top_products'], [], $this->filters, $this->teamId);
        }

        // Aba de Top Clientes
        if (isset($this->data['top_customers'])) {
            $sheets[] = new CustomersExport($this->data['top_customers'], [], $this->filters, $this->teamId);
        }

        return $sheets;
    }
}

class OverviewSummarySheet implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
{
    protected $data;
    protected $filters;
    protected $teamId;

    public function __construct($data, $filters, $teamId)
    {
        $this->data = $data;
        $this->filters = $filters;
        $this->teamId = $teamId;
    }

    public function collection()
    {
        return collect([
            ['Métrica', 'Valor', 'Período'],
            ['Total de Vendas', $this->data['sales_report']['total_sales'] ?? 0, $this->getPeriod()],
            ['Receita Total', $this->data['sales_report']['total_revenue'] ?? 0, $this->getPeriod()],
            ['Ticket Médio', $this->data['sales_report']['average_sale'] ?? 0, $this->getPeriod()],
            ['Total de Clientes', $this->data['total_customers'] ?? 0, 'Geral'],
            ['Produtos Cadastrados', $this->data['total_products'] ?? 0, 'Geral'],
            ['A Receber', $this->data['financial_report']['total_receivables'] ?? 0, $this->getPeriod()],
            ['A Pagar', $this->data['financial_report']['total_payables'] ?? 0, $this->getPeriod()],
            ['Saldo', ($this->data['financial_report']['total_receivables'] ?? 0) - ($this->data['financial_report']['total_payables'] ?? 0), $this->getPeriod()],
        ]);
    }

    public function headings(): array
    {
        return ['Métrica', 'Valor', 'Período'];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F2937'] // Cinza escuro
                ]
            ],
            2 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F3F4F6']
                ]
            ]
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => '"R$" #,##0.00',
        ];
    }

    public function title(): string
    {
        return "Resumo Geral";
    }

    private function getPeriod(): string
    {
        return isset($this->filters['period']) ? "Últimos {$this->filters['period']} dias" : '30 dias';
    }
}