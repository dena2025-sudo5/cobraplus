<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Produtos</title>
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
            border-bottom: 2px solid #7c3aed;
        }
        .header h1 {
            color: #7c3aed;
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
            background-color: #7c3aed;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .summary {
            background-color: #f3f4f6;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .summary h3 {
            margin-top: 0;
            color: #7c3aed;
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
        .stock-ok { color: #10b981; }
        .stock-low { color: #f59e0b; }
        .stock-zero { color: #ef4444; }
        .status-active { color: #10b981; }
        .status-inactive { color: #ef4444; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Relatório de Produtos</h1>
        <p>{{ $generatedAt }}</p>
    </div>

    <div class="info">
        <div>
            <span class="info-item">Total de Produtos:</span> {{ $data->count() }}
        </div>
        <div>
            <span class="info-item">Produtos Ativos:</span> {{ $data->where('is_active', true)->count() }}
        </div>
    </div>

    @if($data->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>SKU</th>
                    <th>Categoria</th>
                    <th>Preço</th>
                    <th>Estoque</th>
                    <th>Status Estoque</th>
                    <th>Vendas</th>
                    <th>Receita</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $product)
                <tr>
                    <td>{{ $product->id }}</td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->sku ?? '-' }}</td>
                    <td>{{ $product->category?->name ?? '-' }}</td>
                    <td class="currency">R$ {{ number_format($product->price ?? 0, 2, ',', '.') }}</td>
                    <td style="text-align: center;">{{ $product->stock_quantity ?? 0 }}</td>
                    <td>
                        @php
                            $current = $product->stock_quantity ?? 0;
                            $minimum = $product->min_stock ?? 0;
                            if ($current <= 0) {
                                $stockStatus = 'zero';
                                $stockText = 'Sem Estoque';
                            } elseif ($current <= $minimum) {
                                $stockStatus = 'low';
                                $stockText = 'Estoque Baixo';
                            } else {
                                $stockStatus = 'ok';
                                $stockText = 'OK';
                            }
                        @endphp
                        <span class="stock-{{ $stockStatus }}">{{ $stockText }}</span>
                    </td>
                    <td style="text-align: center;">{{ $product->sales_count ?? 0 }}</td>
                    <td class="currency">R$ {{ number_format($product->total_revenue ?? 0, 2, ',', '.') }}</td>
                    <td>
                        <span class="status-{{ $product->is_active ? 'active' : 'inactive' }}">
                            {{ $product->is_active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $totalRevenue = $data->sum('total_revenue');
            $totalSales = $data->sum('sales_count');
            $lowStockCount = $data->filter(function($p) { return ($p->stock_quantity ?? 0) <= ($p->min_stock ?? 0); })->count();
            $zeroStockCount = $data->where('stock_quantity', 0)->count();
        @endphp

        <div class="summary">
            <h3>Resumo de Produtos</h3>
            <p><strong>Total de Produtos:</strong> {{ $data->count() }}</p>
            <p><strong>Produtos Ativos:</strong> {{ $data->where('is_active', true)->count() }}</p>
            <p><strong>Receita Total:</strong> R$ {{ number_format($totalRevenue, 2, ',', '.') }}</p>
            <p><strong>Total de Vendas:</strong> {{ $totalSales }}</p>
            <p><strong>Produtos com Estoque Baixo:</strong> {{ $lowStockCount }}</p>
            <p><strong>Produtos sem Estoque:</strong> {{ $zeroStockCount }}</p>
        </div>
    @else
        <p style="text-align: center; margin: 50px 0; color: #666;">
            Nenhum produto encontrado para os filtros aplicados.
        </p>
    @endif

    <div class="footer">
        Relatório gerado em {{ $generatedAt }} por {{ $user?->name ?? 'Sistema' }}
    </div>
</body>
</html>