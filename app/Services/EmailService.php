<?php

namespace App\Services;

use App\Models\SystemConfiguration;
use Exception;
use Illuminate\Support\Facades\Log;

class EmailService
{
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $fromEmail;
    private $fromName;
    private $teamId;

    public function __construct($teamId = null)
    {
        $this->teamId = $teamId;
        $this->loadConfiguration();
    }

    /**
     * Carrega as configurações SMTP do banco de dados
     */
    private function loadConfiguration()
    {
        try {
            $this->smtpHost = SystemConfiguration::get('smtp_host', '', $this->teamId);
            $this->smtpPort = SystemConfiguration::get('smtp_port', 587, $this->teamId);
            $this->smtpUsername = SystemConfiguration::get('smtp_username', '', $this->teamId);
            $this->smtpPassword = SystemConfiguration::get('smtp_password', '', $this->teamId);
            
            // Log das configurações carregadas (sem mostrar senha completa)
            \Log::info('EmailService::loadConfiguration - Configurações carregadas', [
                'team_id' => $this->teamId,
                'smtp_host' => $this->smtpHost,
                'smtp_port' => $this->smtpPort,
                'smtp_username' => $this->smtpUsername,
                'smtp_password' => $this->smtpPassword ? '***configurado***' : 'não configurado',
                'has_smtp_host' => !empty($this->smtpHost),
                'has_smtp_username' => !empty($this->smtpUsername),
                'has_smtp_password' => !empty($this->smtpPassword)
            ]);
            
            // Configurações padrão de remetente
            $this->fromEmail = $this->smtpUsername ?: config('mail.from.address');
            $this->fromName = SystemConfiguration::get('company_name', config('mail.from.name'), $this->teamId);
            
            \Log::info('EmailService::loadConfiguration - Configurações de remetente', [
                'from_email' => $this->fromEmail,
                'from_name' => $this->fromName
            ]);
            
        } catch (Exception $e) {
            Log::error('Erro ao carregar configurações de email: ' . $e->getMessage());
            throw new Exception('Erro ao carregar configurações de email');
        }
    }

    /**
     * Envia um email usando SMTP
     */
    public function sendEmailDirect($to, $subject, $body, $isHtml = true)
    {
        \Log::info('EmailService::sendEmail - Iniciando envio de email', [
            'to' => $to,
            'subject' => $subject,
            'is_html' => $isHtml,
            'body_length' => strlen($body)
        ]);
        
        try {
            \Log::info('EmailService::sendEmail - Validando configurações SMTP');
            // Validar configurações
            if (empty($this->smtpHost) || empty($this->smtpUsername) || empty($this->smtpPassword)) {
                throw new Exception('Configurações SMTP não estão completas');
            }

            \Log::info('EmailService::sendEmail - Criando conexão SMTP');
            // Criar conexão SMTP
            $socket = $this->createSmtpConnection();
            
            \Log::info('EmailService::sendEmail - Autenticando SMTP');
            // Autenticar
            $this->authenticateSmtp($socket);
            
            \Log::info('EmailService::sendEmail - Enviando email via SMTP');
            // Enviar email
            $this->sendSmtpEmail($socket, $to, $subject, $body, $isHtml);
            
            \Log::info('EmailService::sendEmail - Fechando conexão SMTP');
            // Fechar conexão
            fwrite($socket, "QUIT\r\n");
            fclose($socket);
            
            \Log::info("EmailService::sendEmail - Email enviado com sucesso para: {$to}");
            return true;
            
        } catch (Exception $e) {
            \Log::error('EmailService::sendEmail - Erro ao enviar email', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Cria conexão SMTP
     */
    private function createSmtpConnection()
    {
        \Log::info('EmailService::createSmtpConnection - Iniciando criação de conexão SMTP', [
            'host' => $this->smtpHost,
            'port' => $this->smtpPort
        ]);
        
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        \Log::info('EmailService::createSmtpConnection - Tentando conectar ao servidor SMTP');
        $socket = stream_socket_client(
            "tcp://{$this->smtpHost}:{$this->smtpPort}",
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$socket) {
            \Log::error('EmailService::createSmtpConnection - Falha na conexão', [
                'errno' => $errno,
                'errstr' => $errstr
            ]);
            throw new Exception("Não foi possível conectar ao servidor SMTP: {$errstr} ({$errno})");
        }

        \Log::info('EmailService::createSmtpConnection - Conexão estabelecida, lendo resposta inicial');
        // Ler resposta inicial
        $response = fgets($socket, 512);
        \Log::info('EmailService::createSmtpConnection - Resposta inicial do servidor', ['response' => trim($response)]);
        
        if (substr($response, 0, 3) !== '220') {
            \Log::error('EmailService::createSmtpConnection - Resposta inicial inválida', ['response' => trim($response)]);
            throw new Exception("Erro na conexão SMTP: {$response}");
        }

        \Log::info('EmailService::createSmtpConnection - Enviando comando EHLO');
        // EHLO
        fwrite($socket, "EHLO {$this->smtpHost}\r\n");
        $response = $this->readSmtpResponse($socket);
        \Log::info('EmailService::createSmtpConnection - Resposta do EHLO', ['response' => trim($response)]);
        
        // STARTTLS se necessário
        if ($this->smtpPort == 587) {
            \Log::info('EmailService::createSmtpConnection - Iniciando STARTTLS (porta 587)');
            fwrite($socket, "STARTTLS\r\n");
            $response = $this->readSmtpResponse($socket);
            \Log::info('EmailService::createSmtpConnection - Resposta do STARTTLS', ['response' => trim($response)]);
            
            if (substr($response, 0, 3) !== '220') {
                \Log::error('EmailService::createSmtpConnection - Erro no STARTTLS', ['response' => trim($response)]);
                throw new Exception("Erro ao iniciar TLS: {$response}");
            }
            
            \Log::info('EmailService::createSmtpConnection - Habilitando criptografia TLS');
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            
            \Log::info('EmailService::createSmtpConnection - Enviando EHLO novamente após TLS');
            // EHLO novamente após TLS
            fwrite($socket, "EHLO {$this->smtpHost}\r\n");
            $response = $this->readSmtpResponse($socket);
        }

        return $socket;
    }

    /**
     * Lê resposta SMTP completa (incluindo respostas multi-linha)
     */
    private function readSmtpResponse($socket)
    {
        $response = '';
        while (true) {
            $line = fgets($socket, 512);
            if ($line === false) {
                break;
            }
            $response .= $line;
            
            // Se a linha não termina com '-', é a última linha da resposta
            if (strlen($line) >= 4 && $line[3] !== '-') {
                break;
            }
        }
        return $response;
    }

    /**
     * Autentica no servidor SMTP
     */
    private function authenticateSmtp($socket)
    {
        // AUTH LOGIN
        fwrite($socket, "AUTH LOGIN\r\n");
        $response = fgets($socket, 512);
        
        if (substr($response, 0, 3) !== '334') {
            throw new Exception("Erro na autenticação SMTP: {$response}");
        }

        // Username
        fwrite($socket, base64_encode($this->smtpUsername) . "\r\n");
        $response = fgets($socket, 512);
        
        if (substr($response, 0, 3) !== '334') {
            throw new Exception("Erro no username SMTP: {$response}");
        }

        // Password
        fwrite($socket, base64_encode($this->smtpPassword) . "\r\n");
        $response = fgets($socket, 512);
        
        if (substr($response, 0, 3) !== '235') {
            throw new Exception("Erro na senha SMTP: {$response}");
        }
    }

    /**
     * Envia o email via SMTP
     */
    private function sendSmtpEmail($socket, $to, $subject, $body, $isHtml)
    {
        \Log::info('EmailService::sendSmtpEmail - Iniciando envio SMTP', [
            'to' => $to,
            'subject' => $subject,
            'from_email' => $this->fromEmail
        ]);
        
        // MAIL FROM
        \Log::info('EmailService::sendSmtpEmail - Enviando MAIL FROM');
        fwrite($socket, "MAIL FROM:<{$this->fromEmail}>\r\n");
        $response = fgets($socket, 512);
        \Log::info('EmailService::sendSmtpEmail - Resposta MAIL FROM', ['response' => trim($response)]);
        
        if (substr($response, 0, 3) !== '250') {
            \Log::error('EmailService::sendSmtpEmail - Erro no MAIL FROM', ['response' => trim($response)]);
            throw new Exception("Erro no MAIL FROM: {$response}");
        }

        // RCPT TO
        \Log::info('EmailService::sendSmtpEmail - Enviando RCPT TO');
        fwrite($socket, "RCPT TO:<{$to}>\r\n");
        $response = fgets($socket, 512);
        \Log::info('EmailService::sendSmtpEmail - Resposta RCPT TO', ['response' => trim($response)]);
        
        if (substr($response, 0, 3) !== '250') {
            \Log::error('EmailService::sendSmtpEmail - Erro no RCPT TO', ['response' => trim($response)]);
            throw new Exception("Erro no RCPT TO: {$response}");
        }

        // DATA
        \Log::info('EmailService::sendSmtpEmail - Enviando comando DATA');
        fwrite($socket, "DATA\r\n");
        $response = fgets($socket, 512);
        \Log::info('EmailService::sendSmtpEmail - Resposta DATA', ['response' => trim($response)]);
        
        if (substr($response, 0, 3) !== '354') {
            \Log::error('EmailService::sendSmtpEmail - Erro no DATA', ['response' => trim($response)]);
            throw new Exception("Erro no DATA: {$response}");
        }

        // Headers e corpo do email
        \Log::info('EmailService::sendSmtpEmail - Construindo headers e enviando conteúdo');
        $headers = $this->buildEmailHeaders($to, $subject, $isHtml);
        $message = $headers . "\r\n" . $body . "\r\n.\r\n";
        
        \Log::info('EmailService::sendSmtpEmail - Enviando conteúdo do email', [
            'message_length' => strlen($message),
            'headers' => $headers
        ]);
        
        fwrite($socket, $message);
        $response = fgets($socket, 512);
        \Log::info('EmailService::sendSmtpEmail - Resposta final do envio', ['response' => trim($response)]);
        
        if (substr($response, 0, 3) !== '250') {
            \Log::error('EmailService::sendSmtpEmail - Erro no envio final', ['response' => trim($response)]);
            throw new Exception("Erro ao enviar email: {$response}");
        }
        
        \Log::info('EmailService::sendSmtpEmail - Email enviado com sucesso via SMTP');
    }

    /**
     * Constrói os headers do email
     */
    private function buildEmailHeaders($to, $subject, $isHtml)
    {
        $headers = [];
        $headers[] = "From: {$this->fromName} <{$this->fromEmail}>";
        $headers[] = "To: {$to}";
        $headers[] = "Subject: {$subject}";
        $headers[] = "Date: " . date('r');
        $headers[] = "Message-ID: <" . uniqid() . "@{$this->smtpHost}>";
        
        if ($isHtml) {
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-Type: text/html; charset=UTF-8";
            $headers[] = "Content-Transfer-Encoding: 8bit";
        } else {
            $headers[] = "Content-Type: text/plain; charset=UTF-8";
        }
        
        return implode("\r\n", $headers);
    }

    /**
     * Testa a conexão SMTP
     */
    public function testConnection()
    {
        \Log::info('EmailService::testConnection - Iniciando teste de conexão SMTP', [
            'team_id' => $this->teamId,
            'smtp_host' => $this->smtpHost,
            'smtp_port' => $this->smtpPort,
            'smtp_username' => $this->smtpUsername ? '***configurado***' : 'não configurado'
        ]);
        
        try {
            \Log::info('EmailService::testConnection - Criando conexão SMTP');
            $socket = $this->createSmtpConnection();
            
            \Log::info('EmailService::testConnection - Autenticando SMTP');
            $this->authenticateSmtp($socket);
            
            \Log::info('EmailService::testConnection - Enviando comando QUIT');
            fwrite($socket, "QUIT\r\n");
            fclose($socket);
            
            \Log::info('EmailService::testConnection - Teste concluído com sucesso');
            return [
                'success' => true,
                'message' => 'Conexão SMTP testada com sucesso!'
            ];
            
        } catch (Exception $e) {
            \Log::error('EmailService::testConnection - Erro no teste', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro na conexão SMTP: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Envia email de teste
     */
    public function sendTestEmail($testEmail)
    {
        \Log::info('EmailService::sendTestEmail - Iniciando envio de email de teste', [
            'team_id' => $this->teamId,
            'test_email' => $testEmail,
            'smtp_host' => $this->smtpHost,
            'smtp_port' => $this->smtpPort
        ]);
        
        try {
            \Log::info('EmailService::sendTestEmail - Preparando conteúdo do email');
            $subject = 'Teste de Configuração de Email - ' . config('app.name');
            $body = $this->getTestEmailTemplate();
            
            \Log::info('EmailService::sendTestEmail - Chamando sendEmailDirect()', [
                'subject' => $subject,
                'body_length' => strlen($body)
            ]);
            
            $this->sendEmailDirect($testEmail, $subject, $body, true);
            
            \Log::info('EmailService::sendTestEmail - Email enviado com sucesso');
            return [
                'success' => true,
                'message' => 'Email de teste enviado com sucesso!'
            ];
            
        } catch (Exception $e) {
            \Log::error('EmailService::sendTestEmail - Erro no envio', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Erro ao enviar email de teste: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Template do email de teste
     */
    private function getTestEmailTemplate()
    {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Teste de Email</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                <h2 style="color: #10b981;">✅ Teste de Configuração de Email</h2>
                
                <p>Parabéns! Sua configuração de email está funcionando corretamente.</p>
                
                <div style="background-color: #f3f4f6; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h3>Detalhes da Configuração:</h3>
                    <ul>
                        <li><strong>Servidor SMTP:</strong> ' . $this->smtpHost . '</li>
                        <li><strong>Porta:</strong> ' . $this->smtpPort . '</li>
                        <li><strong>Usuário:</strong> ' . $this->smtpUsername . '</li>
                        <li><strong>Data/Hora:</strong> ' . date('d/m/Y H:i:s') . '</li>
                    </ul>
                </div>
                
                <p>Este é um email de teste automático gerado pelo sistema <strong>' . config('app.name') . '</strong>.</p>
                
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;">
                
                <p style="font-size: 12px; color: #6b7280;">
                    Se você recebeu este email por engano, pode ignorá-lo com segurança.
                </p>
            </div>
        </body>
        </html>
        ';
    }

    /**
     * Alias para testConnection() - compatibilidade com scripts de teste
     */
    public function testSmtpConnection($teamId = null)
    {
        if ($teamId && $teamId !== $this->teamId) {
            $this->teamId = $teamId;
            $this->loadConfiguration();
        }
        
        return $this->testConnection();
    }

    /**
     * Método sendEmail que aceita array como parâmetro - compatibilidade com scripts de teste
     */
    public function sendEmail($emailData, $teamId = null)
    {
        if (is_array($emailData)) {
            // Se for array, extrair os dados
            $to = $emailData['to'] ?? '';
            $subject = $emailData['subject'] ?? '';
            $body = $emailData['body'] ?? '';
            $isHtml = $emailData['is_html'] ?? true;
            
            if ($teamId && $teamId !== $this->teamId) {
                $this->teamId = $teamId;
                $this->loadConfiguration();
            }
            
            try {
                $result = $this->sendEmailDirect($to, $subject, $body, $isHtml);
                return [
                    'success' => true,
                    'message' => 'Email enviado com sucesso!'
                ];
            } catch (Exception $e) {
                return [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'debug_info' => [$e->getTraceAsString()]
                ];
            }
        } else {
            // Compatibilidade com chamadas diretas (parâmetros individuais)
            $to = $emailData;
            $subject = $teamId; // Na verdade é o subject
            $body = func_get_arg(2) ?? '';
            $isHtml = func_get_arg(3) ?? true;
            
            return $this->sendEmailDirect($to, $subject, $body, $isHtml);
        }
    }
}