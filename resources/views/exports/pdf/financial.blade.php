<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Financeiro</title>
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
            border-bottom: 2px solid #0f766e;
        }
        .header h1 {
            color: #0f766e;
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
            background-color: #0f766e;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .summary {
            background-color: #f0fdfa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .summary h3 {
            margin-top: 0;
            color: #0f766e;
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
        .type-receivable { color: #10b981; }
        .type-payable { color: #ef4444; }
        .status-paid { color: #10b981; }
        .status-pending { color: #f59e0b; }
        .status-overdue { color: #ef4444; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Relatório Financeiro</h1>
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
            <span class="info-item">Total de Transações:</span> {{ $data->count() }}
        </div>
    </div>

    @if($data->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Descrição</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th>Vencimento</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $transaction)
                <tr>
                    <td>{{ $transaction->id }}</td>
                    <td>{{ $transaction->created_at ? $transaction->created_at->format('d/m/Y') : '' }}</td>
                    <td>
                        <span class="type-{{ $transaction->type }}">
                            @switch($transaction->type)
                                @case('receivable') A Receber @break
                                @case('payable') A Pagar @break
                                @case('income') Receita @break
                                @case('expense') Despesa @break
                                @default {{ $transaction->type }}
                            @endswitch
                        </span>
                    </td>
                    <td>{{ $transaction->description }}</td>
                    <td class="currency">R$ {{ number_format($transaction->amount ?? 0, 2, ',', '.') }}</td>
                    <td>
                        <span class="status-{{ $transaction->status }}">
                            @switch($transaction->status)
                                @case('paid') Pago @break
                                @case('pending') Pendente @break
                                @case('overdue') Em Atraso @break
                                @case('cancelled') Cancelado @break
                                @default {{ $transaction->status }}
                            @endswitch
                        </span>
                    </td>
                    <td>{{ $transaction->due_date ? \Carbon\Carbon::parse($transaction->due_date)->format('d/m/Y') : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $totalReceivables = $data->where('type', 'receivable')->sum('amount');
            $totalPayables = $data->where('type', 'payable')->sum('amount');
            $totalPaid = $data->where('status', 'paid')->sum('amount');
            $totalPending = $data->where('status', 'pending')->sum('amount');
        @endphp

        <div class="summary">
            <h3>Resumo Financeiro</h3>
            <p><strong>Total A Receber:</strong> R$ {{ number_format($totalReceivables, 2, ',', '.') }}</p>
            <p><strong>Total A Pagar:</strong> R$ {{ number_format($totalPayables, 2, ',', '.') }}</p>
            <p><strong>Saldo:</strong> R$ {{ number_format($totalReceivables - $totalPayables, 2, ',', '.') }}</p>
            <p><strong>Total Pago:</strong> R$ {{ number_format($totalPaid, 2, ',', '.') }}</p>
            <p><strong>Total Pendente:</strong> R$ {{ number_format($totalPending, 2, ',', '.') }}</p>
        </div>
    @else
        <p style="text-align: center; margin: 50px 0; color: #666;">
            Nenhuma transação encontrada para os filtros aplicados.
        </p>
    @endif

    <div class="footer">
        Relatório gerado em {{ $generatedAt }} por {{ $user?->name ?? 'Sistema' }}
    </div>
</body>
</html>