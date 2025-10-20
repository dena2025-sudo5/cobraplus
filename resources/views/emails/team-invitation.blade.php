<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convite de Equipe - {{ config('app.name') }}</title>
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
        .invitation-message {
            background-color: #f0f9ff;
            border-left: 4px solid #10b981;
            padding: 20px;
            margin: 20px 0;
            border-radius: 0 6px 6px 0;
        }
        .team-info {
            background-color: #f3f4f6;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
        }
        .team-info h3 {
            margin-top: 0;
            color: #374151;
            font-size: 16px;
        }
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 16px 32px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
            margin: 10px 5px;
            transition: all 0.3s ease;
        }
        .button:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-1px);
        }
        .button.secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        }
        .button.secondary:hover {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
        }
        .warning {
            background-color: #fef3c7;
            border: 1px solid #fbbf24;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            color: #92400e;
            font-size: 14px;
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
        .info-tip {
            margin-top: 30px;
            padding: 15px;
            background-color: #f0f9ff;
            border-radius: 6px;
            border-left: 4px solid #0ea5e9;
        }
        .info-tip p {
            margin: 0;
            font-size: 14px;
            color: #0c4a6e;
        }
        @media (max-width: 600px) {
            .container {
                margin: 10px;
                border-radius: 0;
            }
            .content {
                padding: 20px 15px;
            }
            .button {
                display: block;
                margin: 10px 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>{{ config('app.name') }}</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">👥 Convite de Equipe</p>
        </div>

        <!-- Content -->
        <div class="content">
            <h2 style="color: #374151; margin-top: 0;">Você foi convidado!</h2>
            
            <!-- Mensagem de Convite -->
            <div class="invitation-message">
                <strong>🎉 Parabéns!</strong><br>
                Você foi convidado para fazer parte da equipe <strong>{{ $invitation->team->name }}</strong> no {{ config('app.name') }}.
            </div>

            <!-- Informações da Equipe -->
            <div class="team-info">
                <h3>👥 Detalhes do Convite</h3>
                <p style="margin: 15px 0; color: #6b7280;">
                    Equipe: <strong>{{ $invitation->team->name }}</strong><br>
                    Convidado por: <strong>{{ $invitation->team->owner->name }}</strong>
                </p>
            </div>

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::registration()))
                <!-- Instruções para Novos Usuários -->
                <div class="warning">
                    <strong>📝 Novo usuário?</strong><br>
                    Se você ainda não tem uma conta, crie uma primeiro e depois aceite o convite.
                </div>

                <div style="text-align: center; margin: 30px 0;">
                    <a href="{{ route('register') }}" class="button secondary">
                        Criar Conta
                    </a>
                    <a href="{{ $acceptUrl }}" class="button">
                        Aceitar Convite
                    </a>
                </div>

                <p style="text-align: center; color: #6b7280; font-size: 14px;">
                    Se você já tem uma conta, pode aceitar o convite diretamente.
                </p>
            @else
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{{ $acceptUrl }}" class="button">
                        Aceitar Convite
                    </a>
                </div>
            @endif

            <!-- Informações Adicionais -->
            <div class="info-tip">
                <p>
                    <strong>💡 Dica:</strong> Ao aceitar o convite, você terá acesso aos recursos e dados compartilhados da equipe.
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>{{ config('app.name') }}</strong></p>
            <p>Este é um email automático, não responda a esta mensagem.</p>
            <p>Data de envio: {{ now()->format('d/m/Y H:i') }}</p>
            <p style="margin-top: 15px; font-size: 11px;">
                Se você não esperava receber este convite, pode ignorar este email com segurança.
            </p>
        </div>
    </div>
</body>
</html>
