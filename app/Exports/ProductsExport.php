<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Carbon\Carbon;

class ProductsExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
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

    public function collection()
    {
        return $this->data->map(function ($product, $index) {
            return [
                'ID' => $product->id ?? '',
                'Nome' => $product->name ?? '',
                'SKU' => $product->sku ?? '',
                'Categoria' => $product->category?->name ?? '',
                'Preço' => $product->price ?? 0,
                'Estoque Atual' => $product->stock_quantity ?? 0,
                'Estoque Mínimo' => $product->min_stock_level ?? 0,
                'Status Estoque' => $this->getStockStatus($product),
                'Vendas' => $product->sales_count ?? 0,
                'Receita Total' => $product->total_revenue ?? 0,
                'Margem' => $this->calculateMargin($product),
                'Fornecedor' => $product->supplier?->name ?? '',
                'Última Venda' => $product->last_sale_at ? Carbon::parse($product->last_sale_at)->format('d/m/Y') : 'Nunca',
                'Criado em' => $product->created_at ? Carbon::parse($product->created_at)->format('d/m/Y') : '',
                'Status' => $product->is_active ? 'Ativo' : 'Inativo',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nome do Produto',
            'SKU',
            'Categoria',
            'Preço',
            'Estoque Atual',
            'Estoque Mínimo',
            'Status Estoque',
            'Total Vendas',
            'Receita Total',
            'Margem (%)',
            'Fornecedor',
            'Última Venda',
            'Criado em',
            'Status'
        ];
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
                    'startColor' => ['rgb' => '7C3AED'] // Roxo
                ]
            ],
            'A:O' => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => '"R$" #,##0.00',
            'J' => '"R$" #,##0.00',
            'K' => NumberFormat::FORMAT_PERCENTAGE_00,
        ];
    }

    public function title(): string
    {
        return mb_substr('Produtos', 0, 31);
    }

    private function getStockStatus($product): string
    {
        $current = $product->stock_quantity ?? 0;
        $minimum = $product->min_stock_level ?? 0;

        if ($current <= 0) {
            return 'Sem Estoque';
        } elseif ($current <= $minimum) {
            return 'Estoque Baixo';
        } else {
            return 'OK';
        }
    }

    private function calculateMargin($product): float
    {
        $price = $product->price ?? 0;
        $cost = $product->cost_price ?? 0;

        if ($price <= 0) return 0;

        return (($price - $cost) / $price) * 100;
    }
}