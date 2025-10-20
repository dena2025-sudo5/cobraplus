<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Vendas</title>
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
            border-bottom: 2px solid #059669;
        }
        .header h1 {
            color: #059669;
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
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #059669;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .summary {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .summary h3 {
            margin-top: 0;
            color: #059669;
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
        .status-completed { color: #10b981; }
        .status-pending { color: #f59e0b; }
        .status-cancelled { color: #ef4444; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Relatório de Vendas</h1>
        <p>{{ $generatedAt }}</p>
    </div>

    <div class="info">
        <div>
            <span class="info-item">Período:</span> 
            @if(isset($filters['period']))
                Últimos {{ $filters['period'] }} dias
            @elseif(isset($filters['date_from']) && isset($filters['date_to']))
                {{ \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') }} até {{ \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') }}
            @else
                Todos os períodos
            @endif
        </div>
        <div>
            <span class="info-item">Total de Vendas:</span> {{ $data->count() }}
        </div>
    </div>

    @if($data->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Data</th>
                    <th>Cliente</th>
                    <th>Valor Total</th>
                    <th>Status</th>
                    <th>Vendedor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $sale)
                <tr>
                    <td>{{ $sale->id }}</td>
                    <td>{{ $sale->created_at ? $sale->created_at->format('d/m/Y H:i') : '' }}</td>
                    <td>{{ $sale->customer?->name ?? 'Cliente não informado' }}</td>
                    <td class="currency">R$ {{ number_format($sale->total ?? 0, 2, ',', '.') }}</td>
                    <td>
                        <span class="status-{{ $sale->status }}">
                            @switch($sale->status)
                                @case('completed') Concluída @break
                                @case('pending') Pendente @break
                                @case('cancelled') Cancelada @break
                                @default {{ $sale->status }}
                            @endswitch
                        </span>
                    </td>
                    <td>{{ $sale->user?->name ?? '' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary">
            <h3>Resumo</h3>
            <p><strong>Total de Vendas:</strong> {{ $data->count() }}</p>
            <p><strong>Receita Total:</strong> R$ {{ number_format($data->sum('total'), 2, ',', '.') }}</p>
            <p><strong>Ticket Médio:</strong> R$ {{ number_format($data->avg('total'), 2, ',', '.') }}</p>
            <p><strong>Vendas Concluídas:</strong> {{ $data->where('status', 'completed')->count() }}</p>
            <p><strong>Vendas Pendentes:</strong> {{ $data->where('status', 'pending')->count() }}</p>
        </div>
    @else
        <p style="text-align: center; margin: 50px 0; color: #666;">
            Nenhuma venda encontrada para os filtros aplicados.
        </p>
    @endif

    <div class="footer">
        Relatório gerado em {{ $generatedAt }} por {{ $user?->name ?? 'Sistema' }}
    </div>
</body>
</html>