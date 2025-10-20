<?php

namespace App\Mail;

use App\Models\Customer;
use App\Models\FinancialTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $customer;
    public $transaction;
    public $customSubject;
    public $customMessage;
    public $messageType;

    /**
     * Create a new message instance.
     */
    public function __construct(
        Customer $customer, 
        $customSubject, 
        $customMessage, 
        $messageType = 'notification',
        FinancialTransaction $transaction = null
    ) {
        $this->customer = $customer;
        $this->transaction = $transaction;
        $this->customSubject = $customSubject;
        $this->customMessage = $customMessage;
        $this->messageType = $messageType;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $personalizedSubject = $this->personalizeMessage($this->customSubject);
        $personalizedMessage = $this->personalizeMessage($this->customMessage);

        return $this->subject($personalizedSubject)
                    ->view('emails.customer-notification')
                    ->with([
                        'customer' => $this->customer,
                        'transaction' => $this->transaction,
                        'personalizedMessage' => $personalizedMessage,
                        'messageType' => $this->messageType,
                        'companyName' => config('app.name')
                    ]);
    }

    /**
     * Personaliza a mensagem com variáveis do cliente e transação
     */
    private function personalizeMessage($message)
    {
        $replacements = [
            '{nome}' => $this->customer->name,
            '{email}' => $this->customer->email,
            '{telefone}' => $this->customer->phone,
            '{documento}' => $this->customer->document,
            '{endereco}' => $this->customer->address,
            '{cidade}' => $this->customer->city,
            '{estado}' => $this->customer->state,
            '{cep}' => $this->customer->zip_code,
            '{data_atual}' => now()->format('d/m/Y'),
            '{hora_atual}' => now()->format('H:i'),
        ];

        // Adicionar variáveis da transação se disponível
        if ($this->transaction) {
            $replacements = array_merge($replacements, [
                '{valor}' => 'R$ ' . number_format($this->transaction->amount, 2, ',', '.'),
                '{tipo_transacao}' => $this->transaction->type === 'income' ? 'Receita' : 'Despesa',
                '{descricao}' => $this->transaction->description,
                '{data_transacao}' => $this->transaction->created_at->format('d/m/Y'),
                '{categoria}' => $this->transaction->category ?? 'Não informada',
                '{status}' => $this->getTransactionStatus(),
                '{vencimento}' => $this->transaction->due_date ? $this->transaction->due_date->format('d/m/Y') : 'Não informado',
            ]);
        }

        return str_replace(array_keys($replacements), array_values($replacements), $message);
    }

    /**
     * Retorna o status da transação em português
     */
    private function getTransactionStatus()
    {
        if (!$this->transaction) {
            return 'Não informado';
        }

        $statusMap = [
            'pending' => 'Pendente',
            'paid' => 'Pago',
            'overdue' => 'Vencido',
            'cancelled' => 'Cancelado',
            'partial' => 'Parcial'
        ];

        return $statusMap[$this->transaction->status] ?? 'Não informado';
    }
}