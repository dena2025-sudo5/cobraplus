<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cobrança #{{ $transaction->id }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 20px;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 5px;
        }
        .document-title {
            font-size: 18px;
            color: #666;
        }
        .info-section {
            margin-bottom: 25px;
        }
        .info-title {
            font-size: 14px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .info-row {
            margin-bottom: 8px;
            font-size: 13px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .info-value {
            display: inline-block;
        }
        .amount-section {
            background-color: #f3f4f6;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            text-align: center;
        }
        .amount-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        .amount-value {
            font-size: 32px;
            font-weight: bold;
            color: #4f46e5;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-paid {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-overdue {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 11px;
            color: #9ca3af;
        }
        .description-box {
            background-color: #f9fafb;
            border-left: 4px solid #4f46e5;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ $team->name ?? 'CobraPLus' }}</div>
        <div class="document-title">Comprovante de Cobrança</div>
    </div>

    <div class="info-section">
        <div class="info-title">Informações do Cliente</div>
        <div class="info-row">
            <span class="info-label">Nome:</span>
            <span class="info-value">{{ $customer->name }}</span>
        </div>
        @if($customer->email)
        <div class="info-row">
            <span class="info-label">Email:</span>
            <span class="info-value">{{ $customer->email }}</span>
        </div>
        @endif
        @if($customer->phone)
        <div class="info-row">
            <span class="info-label">Telefone:</span>
            <span class="info-value">{{ $customer->phone }}</span>
        </div>
        @endif
        @if($customer->cpf_cnpj)
        <div class="info-row">
            <span class="info-label">CPF/CNPJ:</span>
            <span class="info-value">{{ $customer->cpf_cnpj }}</span>
        </div>
        @endif
    </div>

    <div class="info-section">
        <div class="info-title">Detalhes da Cobrança</div>
        <div class="info-row">
            <span class="info-label">Número:</span>
            <span class="info-value">#{{ $transaction->id }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Data de Emissão:</span>
            <span class="info-value">{{ $transaction->created_at->format('d/m/Y') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Data de Vencimento:</span>
            <span class="info-value">{{ $transaction->due_date ? \Carbon\Carbon::parse($transaction->due_date)->format('d/m/Y') : 'Não definido' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="info-value">
                <span class="status-badge status-{{ strtolower($transaction->status) }}">
                    {{ match($transaction->status) {
                        'pending' => 'Pendente',
                        'paid' => 'Pago',
                        'overdue' => 'Vencido',
                        'cancelled' => 'Cancelado',
                        default => ucfirst($transaction->status)
                    } }}
                </span>
            </span>
        </div>
        @if($transaction->payment_method)
        <div class="info-row">
            <span class="info-label">Forma de Pagamento:</span>
            <span class="info-value">{{ ucfirst($transaction->payment_method) }}</span>
        </div>
        @endif
    </div>

    @if($transaction->description)
    <div class="description-box">
        <strong>Descrição:</strong><br>
        {{ $transaction->description }}
    </div>
    @endif

    <div class="amount-section">
        <div class="amount-label">Valor Total</div>
        <div class="amount-value">R$ {{ number_format($transaction->amount, 2, ',', '.') }}</div>
    </div>

    <div class="footer">
        <div>Documento gerado em {{ now()->format('d/m/Y H:i:s') }}</div>
        <div>© {{ now()->year }} {{ $team->name ?? 'CobraPLus' }}. Todos os direitos reservados.</div>
    </div>
</body>
</html>
