<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Geral - CobraPLus</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            color: #1f2937;
            padding: 30px;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        }
        
        .page-header {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 10px 25px rgba(5, 150, 105, 0.2);
        }
        
        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
            letter-spacing: -0.5px;
        }
        
        .page-header .subtitle {
            font-size: 13px;
            opacity: 0.9;
            margin-top: 8px;
        }
        
        .report-info {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            border-left: 4px solid #059669;
        }
        
        .report-info p {
            margin: 5px 0;
            font-size: 12px;
            color: #4b5563;
        }
        
        .report-info strong {
            color: #1f2937;
            font-weight: 600;
        }
        
        .section {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            page-break-inside: avoid;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .section-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: #059669;
            margin-left: 10px;
        }
        
        .section-icon {
            font-size: 24px;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        
        .metric-card {
            background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%);
            padding: 18px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            transition: all 0.3s;
        }
        
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }
        
        .metric-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .metric-value {
            font-size: 22px;
            font-weight: 700;
            color: #059669;
            line-height: 1.2;
        }
        
        .metric-value.negative {
            color: #dc2626;
        }
        
        .metric-value.warning {
            color: #f59e0b;
        }
        
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 15px;
            font-size: 10px;
        }
        
        thead {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
        }
        
        th {
            padding: 12px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        th:first-child {
            border-radius: 8px 0 0 0;
        }
        
        th:last-child {
            border-radius: 0 8px 0 0;
        }
        
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #f3f4f6;
            color: #4b5563;
        }
        
        tbody tr {
            background: white;
            transition: background 0.2s;
        }
        
        tbody tr:hover {
            background: #f9fafb;
        }
        
        tbody tr:last-child td {
            border-bottom: none;
        }
        
        .rank-badge {
            display: inline-block;
            width: 26px;
            height: 26px;
            line-height: 26px;
            text-align: center;
            border-radius: 50%;
            font-weight: 700;
            font-size: 11px;
        }
        
        .rank-1 {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: white;
        }
        
        .rank-2 {
            background: linear-gradient(135deg, #d1d5db 0%, #9ca3af 100%);
            color: white;
        }
        
        .rank-3 {
            background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
            color: white;
        }
        
        .rank-default {
            background: #f3f4f6;
            color: #6b7280;
        }
        
        .currency {
            text-align: right;
            font-weight: 600;
            color: #059669;
        }
        
        .summary-box {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border: 2px solid #059669;
        }
        
        .summary-box h3 {
            color: #059669;
            font-size: 16px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .summary-box p {
            margin: 8px 0;
            font-size: 12px;
            color: #065f46;
            line-height: 1.6;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            text-align: center;
            border-top: 2px solid #e5e7eb;
        }
        
        .footer p {
            font-size: 10px;
            color: #9ca3af;
            margin: 5px 0;
        }
        
        .footer .company-name {
            font-weight: 700;
            color: #059669;
            font-size: 12px;
        }
        
        .watermark {
            position: fixed;
            bottom: 50%;
            left: 50%;
            transform: translate(-50%, 50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(5, 150, 105, 0.03);
            font-weight: 900;
            z-index: -1;
            pointer-events: none;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
            font-size: 13px;
        }
        
        .no-data-icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <div class="watermark">CobraPLus</div>
    
    <div class="page-header">
        <h1>📊 Relatório Geral do Sistema</h1>
        <p class="subtitle">Visão Consolidada de Desempenho e Indicadores</p>
        <p class="subtitle">{{ $generatedAt }}</p>
    </div>

    <div class="report-info">
        <p><strong>📅 Período do Relatório:</strong> 
        @if(isset($filters['period']))
            Últimos {{ $filters['period'] }} dias
        @elseif(isset($filters['date_from']) && isset($filters['date_to']))
            {{ \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') }} até {{ \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') }}
        @else
            Últimos 30 dias
        @endif
        </p>
        <p><strong>👤 Gerado por:</strong> {{ $user?->name ?? 'Sistema' }}</p>
    </div>

    @if(isset($data['sales_report']))
    <div class="section">
        <div class="section-header">
            <span class="section-icon">📈</span>
            <h2>Desempenho de Vendas</h2>
        </div>
        
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-label">Total de Vendas</div>
                <div class="metric-value">{{ number_format($data['sales_report']['total_sales'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Receita Total</div>
                <div class="metric-value">R$ {{ number_format($data['sales_report']['total_revenue'] ?? 0, 2, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Ticket Médio</div>
                <div class="metric-value">R$ {{ number_format($data['sales_report']['average_sale'] ?? 0, 2, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Vendas Concluídas</div>
                <div class="metric-value">{{ number_format($data['sales_report']['completed_sales'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif

    @if(isset($data['financial_report']))
    <div class="section">
        <div class="section-header">
            <span class="section-icon">💰</span>
            <h2>Situação Financeira</h2>
        </div>
        
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-label">A Receber</div>
                <div class="metric-value">R$ {{ number_format($data['financial_report']['total_receivables'] ?? 0, 2, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">A Pagar</div>
                <div class="metric-value negative">R$ {{ number_format($data['financial_report']['total_payables'] ?? 0, 2, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Saldo Líquido</div>
                @php
                    $balance = ($data['financial_report']['total_receivables'] ?? 0) - ($data['financial_report']['total_payables'] ?? 0);
                @endphp
                <div class="metric-value {{ $balance < 0 ? 'negative' : '' }}">R$ {{ number_format($balance, 2, ',', '.') }}</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Recebido</div>
                <div class="metric-value">R$ {{ number_format($data['financial_report']['total_paid'] ?? 0, 2, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif

    @if(isset($data['top_products']) && $data['top_products']->count() > 0)
    <div class="section">
        <div class="section-header">
            <span class="section-icon">🏆</span>
            <h2>Top 10 Produtos Mais Vendidos</h2>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th width="60">Ranking</th>
                    <th>Produto</th>
                    <th>Categoria</th>
                    <th width="80">Vendas</th>
                    <th width="120">Receita Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['top_products']->take(10) as $index => $product)
                <tr>
                    <td style="text-align: center;">
                        <span class="rank-badge {{ $index < 3 ? 'rank-' . ($index + 1) : 'rank-default' }}">
                            {{ $index + 1 }}º
                        </span>
                    </td>
                    <td><strong>{{ $product->name }}</strong></td>
                    <td>{{ $product->category?->name ?? 'Sem categoria' }}</td>
                    <td style="text-align: center;"><strong>{{ number_format($product->sales_count ?? 0, 0, ',', '.') }}</strong></td>
                    <td class="currency">R$ {{ number_format($product->total_revenue ?? 0, 2, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="section">
        <div class="section-header">
            <span class="section-icon">🏆</span>
            <h2>Top Produtos</h2>
        </div>
        <div class="no-data">
            <div class="no-data-icon">📦</div>
            <p>Nenhum produto encontrado para o período selecionado</p>
        </div>
    </div>
    @endif

    @if(isset($data['top_customers']) && $data['top_customers']->count() > 0)
    <div class="section">
        <div class="section-header">
            <span class="section-icon">👥</span>
            <h2>Top 10 Clientes</h2>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th width="60">Ranking</th>
                    <th>Cliente</th>
                    <th width="80">Compras</th>
                    <th width="110">Total Gasto</th>
                    <th width="110">Ticket Médio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['top_customers']->take(10) as $index => $customer)
                @php
                    $salesCount = $customer->sales_count ?? 0;
                    $totalSpent = $customer->total_spent ?? 0;
                    $averageTicket = $salesCount > 0 ? $totalSpent / $salesCount : 0;
                @endphp
                <tr>
                    <td style="text-align: center;">
                        <span class="rank-badge {{ $index < 3 ? 'rank-' . ($index + 1) : 'rank-default' }}">
                            {{ $index + 1 }}º
                        </span>
                    </td>
                    <td><strong>{{ $customer->name }}</strong></td>
                    <td style="text-align: center;"><strong>{{ number_format($salesCount, 0, ',', '.') }}</strong></td>
                    <td class="currency">R$ {{ number_format($totalSpent, 2, ',', '.') }}</td>
                    <td class="currency">R$ {{ number_format($averageTicket, 2, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="section">
        <div class="section-header">
            <span class="section-icon">👥</span>
            <h2>Top Clientes</h2>
        </div>
        <div class="no-data">
            <div class="no-data-icon">👤</div>
            <p>Nenhum cliente encontrado para o período selecionado</p>
        </div>
    </div>
    @endif

    <div class="summary-box">
        <h3>📝 Resumo Executivo</h3>
        <p>
            Este relatório apresenta uma visão consolidada e detalhada do desempenho geral do sistema, 
            incluindo métricas essenciais de vendas, análise da situação financeira atual e identificação 
            dos principais produtos e clientes que impulsionam o negócio.
        </p>
        <p>
            Os dados foram compilados, processados e organizados de forma estratégica para facilitar 
            a análise de tendências, identificação de oportunidades e suporte à tomada de decisões 
            fundamentadas para o crescimento sustentável do negócio.
        </p>
    </div>

    <div class="footer">
        <p class="company-name">CobraPLus - Sistema de Gestão e Cobrança</p>
        <p>Relatório confidencial gerado automaticamente em {{ $generatedAt }}</p>
        <p>© {{ date('Y') }} CobraPLus. Todos os direitos reservados.</p>
    </div>
</body>
</html>