<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DefaultExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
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
        // Se os dados forem uma coleção de arrays associativos, converter para array simples
        return $this->data->map(function ($item, $index) {
            if (is_array($item) || is_object($item)) {
                return array_values((array) $item);
            }
            return [$item];
        });
    }

    public function headings(): array
    {
        if (!empty($this->headers)) {
            return $this->headers;
        }

        // Tentar extrair headers do primeiro item
        $firstItem = $this->data->first();
        if ($firstItem && (is_array($firstItem) || is_object($firstItem))) {
            return array_keys((array) $firstItem);
        }

        return ['Dados'];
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
                    'startColor' => ['rgb' => '6B7280'] // Cinza
                ]
            ]
        ];
    }

    public function title(): string
    {
        return "Relatório Exportado";
    }
}