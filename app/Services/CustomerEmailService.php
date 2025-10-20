<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\SystemConfiguration;
use App\Mail\CustomerNotificationMail;
use App\Services\EmailService;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CustomerEmailService
{
    private $emailService;
    private $teamId;

    public function __construct($teamId = null)
    {
        $this->teamId = $teamId;
        $this->emailService = new EmailService($teamId);
    }

    /**
     * Envia email personalizado para um cliente
     */
    public function sendCustomerEmail(
        Customer $customer, 
        string $subject, 
        string $message, 
        string $messageType = 'notification',
        FinancialTransaction $transaction = null
    ) {
        try {
            // Verificar se o cliente tem email
            if (empty($customer->email)) {
                throw new Exception('Cliente não possui email cadastrado');
            }

            // Verificar se as configurações de email estão completas
            if (!$this->isEmailConfigured()) {
                throw new Exception('Configurações de email não estão completas');
            }

            // Personalizar mensagem
            $personalizedSubject = $this->personalizeMessage($subject, $customer, $transaction);
            $personalizedMessage = $this->personalizeMessage($message, $customer, $transaction);

            // Gerar HTML do email usando o template
            $htmlContent = $this->generateEmailHtml(
                $customer, 
                $personalizedSubject, 
                $personalizedMessage, 
                $messageType, 
                $transaction
            );

            // Enviar email
            $result = $this->emailService->sendEmailDirect(
                $customer->email,
                $personalizedSubject,
                $htmlContent,
                true
            );
            
            $result = [
                'success' => true,
                'message' => 'Email enviado com sucesso'
            ];

            // Log do envio
            Log::info("Email enviado para cliente", [
                'customer_id' => $customer->id,
                'customer_email' => $customer->email,
                'subject' => $personalizedSubject,
                'message_type' => $messageType,
                'transaction_id' => $transaction?->id
            ]);

            return [
                'success' => true,
                'message' => 'Email enviado com sucesso para ' . $customer->name
            ];

        } catch (Exception $e) {
            Log::error('Erro ao enviar email para cliente: ' . $e->getMessage(), [
                'customer_id' => $customer->id,
                'customer_email' => $customer->email ?? 'N/A',
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar email: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Envia email para múltiplos clientes
     */
    public function sendBulkEmails(
        array $customers, 
        string $subject, 
        string $message, 
        string $messageType = 'notification'
    ) {
        $results = [
            'total' => count($customers),
            'sent' => 0,
            'failed' => 0,
            'errors' => []
        ];

        foreach ($customers as $customer) {
            $result = $this->sendCustomerEmail($customer, $subject, $message, $messageType);
            
            if ($result['success']) {
                $results['sent']++;
            } else {
                $results['failed']++;
                $results['errors'][] = [
                    'customer' => $customer->name,
                    'email' => $customer->email,
                    'error' => $result['message']
                ];
            }

            // Pequeno delay entre envios para evitar spam
            usleep(500000); // 0.5 segundos
        }

        return $results;
    }

    /**
     * Envia lembrete de pagamento
     */
    public function sendPaymentReminder(FinancialTransaction $transaction)
    {
        $customer = $transaction->customer;
        
        if (!$customer) {
            throw new Exception('Transação não possui cliente associado');
        }

        $subject = 'Lembrete de Pagamento - {empresa}';
        $message = "Olá {nome},\n\n" .
                  "Este é um lembrete sobre o pagamento pendente:\n\n" .
                  "• Valor: {valor}\n" .
                  "• Descrição: {descricao}\n" .
                  "• Vencimento: {vencimento}\n\n" .
                  "Por favor, efetue o pagamento o mais breve possível.\n\n" .
                  "Atenciosamente,\n{empresa}";

        return $this->sendCustomerEmail(
            $customer, 
            $subject, 
            $message, 
            'payment_reminder', 
            $transaction
        );
    }

    /**
     * Envia confirmação de pagamento
     */
    public function sendPaymentConfirmation(FinancialTransaction $transaction)
    {
        $customer = $transaction->customer;
        
        if (!$customer) {
            throw new Exception('Transação não possui cliente associado');
        }

        $subject = 'Confirmação de Pagamento - {empresa}';
        $message = "Olá {nome},\n\n" .
                  "Confirmamos o recebimento do seu pagamento:\n\n" .
                  "• Valor: {valor}\n" .
                  "• Descrição: {descricao}\n" .
                  "• Data do Pagamento: {data_transacao}\n\n" .
                  "Obrigado pela sua preferência!\n\n" .
                  "Atenciosamente,\n{empresa}";

        return $this->sendCustomerEmail(
            $customer, 
            $subject, 
            $message, 
            'payment_confirmation', 
            $transaction
        );
    }

    /**
     * Envia aviso de vencimento
     */
    public function sendOverdueNotice(FinancialTransaction $transaction)
    {
        $customer = $transaction->customer;
        
        if (!$customer) {
            throw new Exception('Transação não possui cliente associado');
        }

        $subject = 'Aviso de Vencimento - {empresa}';
        $message = "Olá {nome},\n\n" .
                  "Informamos que o pagamento abaixo está em atraso:\n\n" .
                  "• Valor: {valor}\n" .
                  "• Descrição: {descricao}\n" .
                  "• Vencimento: {vencimento}\n\n" .
                  "Por favor, regularize sua situação o mais breve possível.\n\n" .
                  "Atenciosamente,\n{empresa}";

        return $this->sendCustomerEmail(
            $customer, 
            $subject, 
            $message, 
            'overdue_notice', 
            $transaction
        );
    }

    /**
     * Personaliza mensagem com variáveis
     */
    private function personalizeMessage($message, Customer $customer, FinancialTransaction $transaction = null)
    {
        $companyName = SystemConfiguration::getForTeam($this->teamId, 'company_name', config('app.name'));
        
        // Tratar endereço que pode ser um array JSON
        $address = $customer->address;
        if (is_array($address)) {
            $addressString = implode(', ', array_filter([
                $address['street'] ?? '',
                $address['number'] ?? '',
                $address['complement'] ?? '',
                $address['neighborhood'] ?? '',
            ]));
            $city = $address['city'] ?? '';
            $state = $address['state'] ?? '';
            $zipcode = $address['zipcode'] ?? '';
        } else {
            $addressString = $address ?? '';
            $city = $customer->city ?? '';
            $state = $customer->state ?? '';
            $zipcode = $customer->zip_code ?? '';
        }
        
        $replacements = [
            '{nome}' => $customer->name ?? '',
            '{email}' => $customer->email ?? '',
            '{telefone}' => $customer->phone ?? '',
            '{documento}' => $customer->document ?? '',
            '{endereco}' => $addressString,
            '{cidade}' => $city,
            '{estado}' => $state,
            '{cep}' => $zipcode,
            '{empresa}' => $companyName ?? '',
            '{data_atual}' => now()->format('d/m/Y'),
            '{hora_atual}' => now()->format('H:i'),
        ];

        // Adicionar variáveis da transação se disponível
        if ($transaction) {
            $dueDate = $transaction->due_date ? \Carbon\Carbon::parse($transaction->due_date) : null;
            $replacements = array_merge($replacements, [
                '{valor}' => 'R$ ' . number_format($transaction->amount, 2, ',', '.'),
                '{tipo_transacao}' => $transaction->type === 'income' ? 'Receita' : 'Despesa',
                '{descricao}' => $transaction->description,
                '{data_transacao}' => $transaction->created_at->format('d/m/Y'),
                '{categoria}' => $transaction->category ?? 'Não informada',
                '{status}' => $this->getTransactionStatus($transaction),
                '{vencimento}' => $dueDate ? $dueDate->format('d/m/Y') : 'Não informado',
            ]);
        }

        return str_replace(array_keys($replacements), array_values($replacements), $message);
    }

    /**
     * Gera HTML do email usando o template Blade
     */
    private function generateEmailHtml(
        Customer $customer, 
        string $subject, 
        string $message, 
        string $messageType, 
        FinancialTransaction $transaction = null
    ) {
        $companyName = SystemConfiguration::getForTeam($this->teamId, 'company_name', config('app.name'));
        
        return view('emails.customer-notification', [
            'customer' => $customer,
            'transaction' => $transaction,
            'personalizedMessage' => $message,
            'messageType' => $messageType,
            'companyName' => $companyName
        ])->render();
    }

    /**
     * Verifica se as configurações de email estão completas
     */
    private function isEmailConfigured()
    {
        $smtpHost = SystemConfiguration::get('smtp_host', '', $this->teamId);
        $smtpUsername = SystemConfiguration::get('smtp_username', '', $this->teamId);
        $smtpPassword = SystemConfiguration::get('smtp_password', '', $this->teamId);

        return !empty($smtpHost) && !empty($smtpUsername) && !empty($smtpPassword);
    }

    /**
     * Retorna o status da transação em português
     */
    private function getTransactionStatus(FinancialTransaction $transaction)
    {
        $statusMap = [
            'pending' => 'Pendente',
            'paid' => 'Pago',
            'overdue' => 'Vencido',
            'cancelled' => 'Cancelado',
            'partial' => 'Parcial'
        ];

        return $statusMap[$transaction->status] ?? 'Não informado';
    }

    /**
     * Lista de variáveis disponíveis para personalização
     */
    public static function getAvailableVariables()
    {
        return [
            'cliente' => [
                '{nome}' => 'Nome do cliente',
                '{email}' => 'Email do cliente',
                '{telefone}' => 'Telefone do cliente',
                '{documento}' => 'CPF/CNPJ do cliente',
                '{endereco}' => 'Endereço do cliente',
                '{cidade}' => 'Cidade do cliente',
                '{estado}' => 'Estado do cliente',
                '{cep}' => 'CEP do cliente',
            ],
            'empresa' => [
                '{empresa}' => 'Nome da empresa',
                '{data_atual}' => 'Data atual (dd/mm/aaaa)',
                '{hora_atual}' => 'Hora atual (hh:mm)',
            ],
            'transacao' => [
                '{valor}' => 'Valor da transação',
                '{tipo_transacao}' => 'Tipo da transação (Receita/Despesa)',
                '{descricao}' => 'Descrição da transação',
                '{data_transacao}' => 'Data da transação',
                '{categoria}' => 'Categoria da transação',
                '{status}' => 'Status da transação',
                '{vencimento}' => 'Data de vencimento',
            ]
        ];
    }
}