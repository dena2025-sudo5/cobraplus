<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Email - {{ config('app.name') }}</title>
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
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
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
        .welcome-message {
            background-color: #f0fdf4;
            border-left: 4px solid #22c55e;
            padding: 20px;
            margin: 20px 0;
            border-radius: 0 6px 6px 0;
        }
        .verification-info {
            background-color: #f3f4f6;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
        }
        .verification-info h3 {
            margin-top: 0;
            color: #374151;
            font-size: 16px;
        }
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            padding: 16px 32px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
            margin: 20px 0;
            transition: all 0.3s ease;
        }
        .button:hover {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            transform: translateY(-1px);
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
        .link-fallback {
            margin-top: 30px;
            padding: 15px;
            background-color: #f9fafb;
            border-radius: 6px;
            font-size: 14px;
            color: #6b7280;
        }
        .link-fallback a {
            color: #22c55e;
            word-break: break-all;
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
        /* Responsividade para Mobile */
        @media (max-width: 600px) {
            .container {
                margin: 5px;
                border-radius: 0;
                box-shadow: none;
            }
            .header {
                padding: 20px 15px;
            }
            .header h1 {
                font-size: 20px;
            }
            .content {
                padding: 20px 15px;
            }
            .welcome-message {
                padding: 15px;
                margin: 15px 0;
            }
            .verification-info {
                padding: 15px;
                margin: 15px 0;
            }
            .button {
                padding: 14px 24px;
                font-size: 14px;
                width: 100%;
                text-align: center;
                box-sizing: border-box;
            }
            .warning {
                padding: 12px;
                margin: 15px 0;
                font-size: 13px;
            }
            .link-fallback {
                padding: 12px;
                margin: 20px 0;
                font-size: 13px;
            }
            .info-tip {
                padding: 12px;
                margin: 20px 0;
            }
            .info-tip p {
                font-size: 13px;
            }
            .footer {
                padding: 15px;
            }
            .footer p {
                font-size: 11px;
            }
        }
        
        /* Responsividade para Tablets */
        @media (min-width: 601px) and (max-width: 768px) {
            .container {
                margin: 15px;
            }
            .content {
                padding: 25px 20px;
            }
            .button {
                padding: 15px 28px;
            }
        }
        
        /* Melhorias para Desktop */
        @media (min-width: 769px) {
            .container {
                margin: 20px auto;
            }
            .button:hover {
                box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
            }
        }
        
        /* Ajustes para telas muito pequenas */
        @media (max-width: 480px) {
            body {
                font-size: 14px;
            }
            .header h1 {
                font-size: 18px;
            }
            .content h2 {
                font-size: 18px;
            }
            .verification-info h3 {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>{{ config('app.name') }}</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">📧 Verificação de Email</p>
        </div>

        <!-- Content -->
        <div class="content">
            <h2 style="color: #374151; margin-top: 0;">Olá, {{ $user->name }}!</h2>
            
            <!-- Mensagem de Boas-vindas -->
            <div class="welcome-message">
                <strong>🎉 Bem-vindo ao {{ config('app.name') }}!</strong><br>
                Para garantir a segurança da sua conta e ativar todos os recursos, precisamos verificar seu endereço de email.
            </div>

            <!-- Informações de Verificação -->
            <div class="verification-info">
                <h3>✅ Verificar Email</h3>
                <p style="margin: 15px 0; color: #6b7280;">
                    Clique no botão abaixo para confirmar seu endereço de email e ativar sua conta:
                </p>
                
                <a href="{{ $verificationUrl }}" class="button">
                    Verificar Meu Email
                </a>
            </div>

            <!-- Aviso de Expiração -->
            <div class="warning">
                <strong>⚠️ Importante:</strong> Este link de verificação expira em 60 minutos por motivos de segurança.
            </div>

            <!-- Link Alternativo -->
            <div class="link-fallback">
                <p style="margin: 0 0 10px 0; font-weight: 600; color: #374151;">
                    💡 Problemas com o botão?
                </p>
                <p style="margin: 0;">
                    Copie e cole este link no seu navegador:<br>
                    <a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a>
                </p>
            </div>

            <!-- Informações Adicionais -->
            <div class="info-tip">
                <p>
                    <strong>💡 Dica:</strong> Após a verificação, você terá acesso completo a todos os recursos da plataforma.
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>{{ config('app.name') }}</strong></p>
            <p>Este é um email automático, não responda a esta mensagem.</p>
            <p>Data de envio: {{ now()->format('d/m/Y H:i') }}</p>
            <p style="margin-top: 15px; font-size: 11px;">
                Se você não criou uma conta no {{ config('app.name') }}, pode ignorar este email com segurança.
            </p>
        </div>
    </div>
</body>
</html>