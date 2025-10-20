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

class CustomersExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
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
        return $this->data->map(function ($customer, $index) {
            return [
                'ID' => $customer->id ?? '',
                'Nome' => $customer->name ?? '',
                'Email' => $customer->email ?? '',
                'Telefone' => $customer->phone ?? '',
                'CPF/CNPJ' => $customer->document ?? '',
                'Status' => $customer->status === 'active' ? 'Ativo' : 'Inativo',
                'Total Compras' => $customer->sales_count ?? 0,
                'Valor Total Gasto' => $customer->total_spent ?? 0,
                'Ticket Médio' => $this->calculateAverageTicket($customer),
                'Primeira Compra' => $customer->first_sale_at ? Carbon::parse($customer->first_sale_at)->format('d/m/Y') : 'Nunca',
                'Última Compra' => $customer->last_sale_at ? Carbon::parse($customer->last_sale_at)->format('d/m/Y') : 'Nunca',
                'Cadastrado em' => $customer->created_at ? Carbon::parse($customer->created_at)->format('d/m/Y') : '',
                'Cidade' => $customer->city ?? '',
                'Estado' => $customer->state ?? '',
                'Segmento' => $this->getCustomerSegment($customer),
                'Observações' => $customer->notes ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nome',
            'Email',
            'Telefone',
            'CPF/CNPJ',
            'Status',
            'Total Compras',
            'Valor Total Gasto',
            'Ticket Médio',
            'Primeira Compra',
            'Última Compra',
            'Cadastrado em',
            'Cidade',
            'Estado',
            'Segmento',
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
                    'startColor' => ['rgb' => 'DC2626'] // Vermelho
                ]
            ],
            'A:P' => [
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
            'H' => '"R$" #,##0.00',
            'I' => '"R$" #,##0.00',
        ];
    }

    public function title(): string
    {
        return mb_substr('Clientes', 0, 31);
    }

    private function calculateAverageTicket($customer): float
    {
        $sales = $customer->sales_count ?? 0;
        $spent = $customer->total_spent ?? 0;

        return $sales > 0 ? $spent / $sales : 0;
    }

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