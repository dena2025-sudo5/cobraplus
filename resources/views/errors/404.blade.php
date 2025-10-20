<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Página Não Encontrada</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Figtree', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            width: 100%;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: linear-gradient(135deg, #10b981 0%, #22c55e 50%, #16a34a 75%, #059669 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.5;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .error-icon {
            font-size: 64px;
            margin-bottom: 15px;
            animation: rotate 4s linear infinite;
            display: inline-block;
        }

        @keyframes rotate {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }

        .error-code {
            font-size: 72px;
            font-weight: 700;
            margin: 10px 0;
            letter-spacing: -2px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .error-title {
            font-size: 28px;
            font-weight: 600;
            margin: 10px 0 0 0;
            opacity: 0.95;
        }

        .content {
            padding: 40px 30px;
        }

        .message-box {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-left: 4px solid #10b981;
            padding: 20px;
            margin: 0 0 30px 0;
            border-radius: 0 8px 8px 0;
            animation: slideIn 0.5s ease-out 0.2s both;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .message-box p {
            color: #065f46;
            font-size: 16px;
            line-height: 1.8;
            margin: 0;
        }

        .message-box strong {
            color: #047857;
        }

        .info-box {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 20px;
            border-radius: 8px;
            margin: 0 0 30px 0;
            animation: slideIn 0.5s ease-out 0.3s both;
        }

        .info-box p {
            color: #0c4a6e;
            font-size: 14px;
            margin: 0;
            display: flex;
            align-items: flex-start;
        }

        .info-box i {
            margin-right: 10px;
            margin-top: 3px;
            color: #0ea5e9;
        }

        .suggestions-list {
            list-style: none;
            padding: 0;
            margin: 15px 0 0 0;
        }

        .suggestions-list li {
            display: flex;
            align-items: flex-start;
            margin-bottom: 10px;
            color: #0c4a6e;
            font-size: 14px;
        }

        .suggestions-list li i {
            margin-right: 10px;
            margin-top: 3px;
            color: #10b981;
            flex-shrink: 0;
        }

        .button-container {
            display: flex;
            gap: 15px;
            margin: 30px 0;
            animation: slideIn 0.5s ease-out 0.4s both;
        }

        .button {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 16px 24px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .button::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .button:hover::before {
            width: 300px;
            height: 300px;
        }

        .button i {
            margin-right: 8px;
            position: relative;
            z-index: 1;
        }

        .button span {
            position: relative;
            z-index: 1;
        }

        .button-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .button-primary:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
        }

        .button-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }

        .button-secondary:hover {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(107, 114, 128, 0.3);
        }

        .footer {
            background-color: #f9fafb;
            padding: 25px 30px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }

        .footer p {
            margin: 5px 0;
            font-size: 13px;
            color: #6b7280;
        }

        .footer strong {
            color: #374151;
        }

        @media (max-width: 600px) {
            .container {
                margin: 10px;
                border-radius: 8px;
            }

            .header {
                padding: 30px 20px;
            }

            .error-code {
                font-size: 56px;
            }

            .error-title {
                font-size: 24px;
            }

            .error-icon {
                font-size: 48px;
            }

            .content {
                padding: 30px 20px;
            }

            .button-container {
                flex-direction: column;
            }

            .button {
                width: 100%;
            }

            .message-box {
                padding: 15px;
            }

            .message-box p {
                font-size: 15px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }

            .header {
                padding: 25px 15px;
            }

            .error-code {
                font-size: 48px;
            }

            .error-title {
                font-size: 20px;
            }

            .content {
                padding: 25px 15px;
            }

            .footer {
                padding: 20px 15px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <div class="error-icon">
                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                </div>
                <div class="error-code">404</div>
                <div class="error-title">Página Não Encontrada</div>
            </div>
        </div>

        <div class="content">
            <div class="message-box">
                <p>
                    <strong>🔍 Ops!</strong> A página que você está procurando não existe ou foi movida. 
                    Não se preocupe, isso acontece às vezes.
                </p>
            </div>

            <div class="info-box">
                <p>
                    <i class="fa-solid fa-lightbulb" aria-hidden="true"></i>
                    <span><strong>Sugestões para você:</strong></span>
                </p>
                <ul class="suggestions-list">
                    <li>
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>Verifique se o endereço foi digitado corretamente</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>Use o menu de navegação para encontrar o que procura</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span>Volte para a página inicial e tente novamente</span>
                    </li>
                </ul>
            </div>

            <div class="button-container">
                <a href="/" class="button button-primary">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                    <span>Voltar ao Início</span>
                </a>
                <button onclick="window.history.back()" class="button button-secondary">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Voltar</span>
                </button>
            </div>
        </div>

        <div class="footer">
            <p><strong>{{ config('app.name', 'Laravel') }}</strong></p>
            <p>Se você acredita que isso é um erro, entre em contato com o suporte.</p>
            <p style="margin-top: 10px; font-size: 11px; opacity: 0.7;">
                {{ now()->format('d/m/Y H:i') }}
            </p>
        </div>
    </div>
</body>
</html>
