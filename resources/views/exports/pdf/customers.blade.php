<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Clientes</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #dc2626;
        }
        .header h1 {
            color: #dc2626;
            margin: 0;
            font-size: 24px;
        }
        .info {
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
        }
        .info-item {
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #dc2626;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .summary {
            background-color: #fef2f2;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .summary h3 {
            margin-top: 0;
            color: #dc2626;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .currency {
            text-align: right;
        }
        .status-active { color: #10b981; }
        .status-inactive { color: #ef4444; }
        .segment-vip { color: #7c3aed; font-weight: bold; }
        .segment-premium { color: #0d9488; }
        .segment-frequent { color: #0ea5e9; }
        .segment-regular { color: #6b7280; }
        .segment-none { color: #ef4444; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Relatório de Clientes</h1>
        <p>{{ $generatedAt }}</p>
    </div>

    <div class="info">
        <div>
            <span class="info-item">Total de Clientes:</span> {{ $data->count() }}
        </div>
        <div>
            <span class="info-item">Clientes Ativos:</span> {{ $data->where('status', 'active')->count() }}
        </div>
    </div>

    @if($data->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Telefone</th>
                    <th>Status</th>
                    <th>Total Compras</th>
                    <th>Valor Gasto</th>
                    <th>Ticket Médio</th>
                    <th>Segmento</th>
                    <th>Cadastro</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $customer)
                @php
                    $salesCount = $customer->sales_count ?? 0;
                    $totalSpent = $customer->total_spent ?? 0;
                    $averageTicket = $salesCount > 0 ? $totalSpent / $salesCount : 0;
                    
                    // Calcular segmento
                    if ($salesCount == 0) {
                        $segment = 'Sem Compras';
                        $segmentClass = 'none';
                    } elseif ($totalSpent >= 5000) {
                        $segment = 'VIP';
                        $segmentClass = 'vip';
                    } elseif ($totalSpent >= 1000) {
                        $segment = 'Premium';
                        $segmentClass = 'premium';
                    } elseif ($salesCount >= 5) {
                        $segment = 'Frequente';
                        $segmentClass = 'frequent';
                    } else {
                        $segment = 'Regular';
                        $segmentClass = 'regular';
                    }
                @endphp
                <tr>
                    <td>{{ $customer->id }}</td>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->email ?? '-' }}</td>
                    <td>{{ $customer->phone ?? '-' }}</td>
                    <td>
                        <span class="status-{{ $customer->status }}">
                            {{ $customer->status === 'active' ? 'Ativo' : 'Inativo' }}
                        </span>
                    </td>
                    <td style="text-align: center;">{{ $salesCount }}</td>
                    <td class="currency">R$ {{ number_format($totalSpent, 2, ',', '.') }}</td>
                    <td class="currency">R$ {{ number_format($averageTicket, 2, ',', '.') }}</td>
                    <td>
                        <span class="segment-{{ $segmentClass }}">{{ $segment }}</span>
                    </td>
                    <td>{{ $customer->created_at ? $customer->created_at->format('d/m/Y') : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $totalSpent = $data->sum('total_spent');
            $totalSales = $data->sum('sales_count');
            $activeCustomers = $data->where('status', 'active')->count();
            $customersWithSales = $data->filter(function($c) { return ($c->sales_count ?? 0) > 0; })->count();
            $averageCustomerValue = $customersWithSales > 0 ? $totalSpent / $customersWithSales : 0;
        @endphp

        <div class="summary">
            <h3>Resumo de Clientes</h3>
            <p><strong>Total de Clientes:</strong> {{ $data->count() }}</p>
            <p><strong>Clientes Ativos:</strong> {{ $activeCustomers }}</p>
            <p><strong>Clientes com Compras:</strong> {{ $customersWithSales }}</p>
            <p><strong>Total Gasto pelos Clientes:</strong> R$ {{ number_format($totalSpent, 2, ',', '.') }}</p>
            <p><strong>Valor Médio por Cliente:</strong> R$ {{ number_format($averageCustomerValue, 2, ',', '.') }}</p>
            <p><strong>Taxa de Retenção:</strong> {{ $data->count() > 0 ? round(($customersWithSales / $data->count()) * 100, 1) : 0 }}%</p>
        </div>
    @else
        <p style="text-align: center; margin: 50px 0; color: #666;">
            Nenhum cliente encontrado para os filtros aplicados.
        </p>
    @endif

    <div class="footer">
        Relatório gerado em {{ $generatedAt }} por {{ $user?->name ?? 'Sistema' }}
    </div>
</body>
</html>