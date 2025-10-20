<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $companyName }} - Notificação</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8fafc;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .content {
            padding: 30px 20px;
        }
        .message-content {
            background-color: #f9fafb;
            border-left: 4px solid #10b981;
            padding: 20px;
            margin: 20px 0;
            border-radius: 0 6px 6px 0;
        }
        .customer-info {
            background-color: #f3f4f6;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .customer-info h3 {
            margin-top: 0;
            color: #374151;
            font-size: 16px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-value {
            color: #374151;
            font-size: 14px;
            margin-top: 2px;
        }
        .transaction-info {
            background-color: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .transaction-info h3 {
            margin-top: 0;
            color: #1e40af;
            font-size: 16px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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
            background-color: #f9fafb;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }
        .footer p {
            margin: 5px 0;
            font-size: 12px;
            color: #6b7280;
        }
        .highlight {
            background-color: #fef3c7;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 600;
        }
        @media (max-width: 600px) {
            .container {
                margin: 10px;
                border-radius: 0;
            }
            .content {
                padding: 20px 15px;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>{{ $companyName }}</h1>
            @if($messageType === 'payment_reminder')
                <p style="margin: 10px 0 0 0; opacity: 0.9;">💳 Lembrete de Pagamento</p>
            @elseif($messageType === 'payment_confirmation')
                <p style="margin: 10px 0 0 0; opacity: 0.9;">✅ Confirmação de Pagamento</p>
            @elseif($messageType === 'overdue_notice')
                <p style="margin: 10px 0 0 0; opacity: 0.9;">⚠️ Aviso de Vencimento</p>
            @else
                <p style="margin: 10px 0 0 0; opacity: 0.9;">📧 Notificação</p>
            @endif
        </div>

        <!-- Content -->
        <div class="content">
            <h2 style="color: #374151; margin-top: 0;">Olá, {{ $customer->name }}!</h2>
            
            <!-- Mensagem Principal -->
            <div class="message-content">
                {!! nl2br(e($personalizedMessage)) !!}
            </div>

            <!-- Informações do Cliente -->
            <div class="customer-info">
                <h3>📋 Seus Dados</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nome</span>
                        <span class="info-value">{{ $customer->name }}</span>
                    </div>
                    @if($customer->email)
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value">{{ $customer->email }}</span>
                    </div>
                    @endif
                    @if($customer->phone)
                    <div class="info-item">
                        <span class="info-label">Telefone</span>
                        <span class="info-value">{{ $customer->phone }}</span>
                    </div>
                    @endif
                    @if($customer->document)
                    <div class="info-item">
                        <span class="info-label">Documento</span>
                        <span class="info-value">{{ $customer->document }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Informações da Transação (se disponível) -->
            @if($transaction)
            <div class="transaction-info">
                <h3>💰 Detalhes da Transação</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Valor</span>
                        <span class="info-value" style="font-size: 18px; font-weight: 600; color: #059669;">
                            R$ {{ number_format($transaction->amount, 2, ',', '.') }}
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tipo</span>
                        <span class="info-value">{{ $transaction->type === 'income' ? 'Receita' : 'Despesa' }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="status-badge status-{{ $transaction->status }}">
                            @switch($transaction->status)
                                @case('pending')
                                    Pendente
                                    @break
                                @case('paid')
                                    Pago
                                    @break
                                @case('overdue')
                                    Vencido
                                    @break
                                @case('cancelled')
                                    Cancelado
                                    @break
                                @default
                                    {{ $transaction->status }}
                            @endswitch
                        </span>
                    </div>
                    @if($transaction->description)
                    <div class="info-item">
                        <span class="info-label">Descrição</span>
                        <span class="info-value">{{ $transaction->description }}</span>
                    </div>
                    @endif
                    <div class="info-item">
                        <span class="info-label">Data da Transação</span>
                        <span class="info-value">{{ $transaction->created_at->format('d/m/Y') }}</span>
                    </div>
                    @if($transaction->due_date)
                    <div class="info-item">
                        <span class="info-label">Data de Vencimento</span>
                        <span class="info-value">{{ $transaction->due_date->format('d/m/Y') }}</span>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Informações Adicionais -->
            <div style="margin-top: 30px; padding: 15px; background-color: #f0f9ff; border-radius: 6px; border-left: 4px solid #0ea5e9;">
                <p style="margin: 0; font-size: 14px; color: #0c4a6e;">
                    <strong>💡 Dica:</strong> Mantenha seus dados sempre atualizados para receber nossas comunicações.
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>{{ $companyName }}</strong></p>
            <p>Este é um email automático, não responda a esta mensagem.</p>
            <p>Data de envio: {{ now()->format('d/m/Y H:i') }}</p>
            <p style="margin-top: 15px; font-size: 11px;">
                Se você recebeu este email por engano, pode ignorá-lo com segurança.
            </p>
        </div>
    </div>
</body>
</html>