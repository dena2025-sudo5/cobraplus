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

class FinancialExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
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
        return $this->data->map(function ($transaction, $index) {
            return [
                'ID' => $transaction->id ?? '',
                'Data' => $transaction->created_at ? Carbon::parse($transaction->created_at)->format('d/m/Y H:i') : '',
                'Tipo' => $this->translateType($transaction->type ?? ''),
                'Descrição' => $transaction->description ?? '',
                'Valor' => $transaction->amount ?? 0,
                'Status' => $this->translateStatus($transaction->status ?? ''),
                'Vencimento' => $transaction->due_date ? Carbon::parse($transaction->due_date)->format('d/m/Y') : '',
                'Pagamento' => $transaction->paid_at ? Carbon::parse($transaction->paid_at)->format('d/m/Y') : '',
                'Categoria' => $transaction->category ?? '',
                'Fornecedor/Cliente' => $transaction->supplier?->name ?? $transaction->customer?->name ?? $transaction->contact_name ?? '',
                'Método' => $this->translatePaymentMethod($transaction->payment_method ?? ''),
                'Observações' => $transaction->notes ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Data',
            'Tipo',
            'Descrição',
            'Valor',
            'Status',
            'Vencimento',
            'Data Pagamento',
            'Categoria',
            'Fornecedor/Cliente',
            'Método',
            'Observações'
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
                    'startColor' => ['rgb' => '0F766E'] // Verde Teal
                ]
            ],
            'A:L' => [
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
        ];
    }

    public function title(): string
    {
        return mb_substr('Financeiro', 0, 31);
    }

    private function translateType($type): string
    {
        $types = [
            'receivable' => 'A Receber',
            'payable' => 'A Pagar',
            'income' => 'Receita',
            'expense' => 'Despesa',
            'transfer' => 'Transferência'
        ];

        return $types[$type] ?? $type;
    }

    private function translateStatus($status): string
    {
        $statuses = [
            'pending' => 'Pendente',
            'paid' => 'Pago',
            'cancelled' => 'Cancelado',
            'overdue' => 'Em Atraso',
            'partial' => 'Parcial'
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
            'bank_slip' => 'Boleto',
            'other' => 'Outros'
        ];

        return $methods[$method] ?? $method;
    }
}