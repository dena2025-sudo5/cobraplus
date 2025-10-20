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

class SalesExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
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
        return $this->data->map(function ($sale, $index) {
            return [
                'ID' => $sale->id ?? '',
                'Data' => $sale->created_at ? Carbon::parse($sale->created_at)->format('d/m/Y H:i') : '',
                'Cliente' => $sale->customer_name ?? $sale->customer?->name ?? '',
                'Valor Total' => $sale->total ?? 0,
                'Status' => $this->translateStatus($sale->status ?? ''),
                'Produtos' => $sale->items_count ?? $sale->items?->count() ?? 0,
                'Vendedor' => $sale->user?->name ?? $sale->seller_name ?? '',
                'Método Pagamento' => $this->translatePaymentMethod($sale->payment_method ?? ''),
                'Observações' => $sale->notes ?? '',
                'Desconto' => $sale->discount ?? 0,
                'Valor Líquido' => ($sale->total ?? 0) - ($sale->discount ?? 0),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Data da Venda',
            'Cliente',
            'Valor Total',
            'Status',
            'Qtd. Produtos',
            'Vendedor',
            'Método Pagamento',
            'Observações',
            'Desconto',
            'Valor Líquido'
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
                    'startColor' => ['rgb' => '059669'] // Verde Emerald
                ]
            ],
            'A:K' => [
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
            'D' => '"R$" #,##0.00',
            'J' => '"R$" #,##0.00',
            'K' => '"R$" #,##0.00',
        ];
    }

    public function title(): string
    {
        return mb_substr('Vendas', 0, 31);
    }

    private function translateStatus($status): string
    {
        $statuses = [
            'pending' => 'Pendente',
            'completed' => 'Concluída',
            'cancelled' => 'Cancelada',
            'processing' => 'Processando',
            'delivered' => 'Entregue'
        ];

        return $statuses[$status] ?? $status;
    }

    private function translatePaymentMethod($method): string
    {
        $methods = [
            'cash' => 'Dinheiro',
            'credit_card' => 'Cartão de Crédito',
            'debit_card' => 'Cartão de Débito',
            'pix' => 'PIX',
            'bank_transfer' => 'Transferência',
            'installments' => 'Parcelado',
            'other' => 'Outros'
        ];

        return $methods[$method] ?? $method;
    }
}