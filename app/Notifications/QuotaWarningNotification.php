<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuotaWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $threshold = $this->data['threshold'];
        $resource = $this->data['resource'];
        $current = $this->data['current'];
        $limit = $this->data['limit'];
        $planName = $this->data['plan_name'] ?? 'Plano atual';

        $resourceNames = [
            'whatsapp' => 'mensagens WhatsApp',
            'transactions' => 'transações',
            'customers' => 'clientes',
            'products' => 'produtos',
            'users' => 'usuários'
        ];

        $resourceName = $resourceNames[$resource] ?? $resource;

        $subject = $threshold >= 100 
            ? "⚠️ Limite de {$resourceName} atingido no plano {$planName}" 
            : "⚠️ Você está próximo do limite de {$resourceName}";

        $greeting = $threshold >= 100
            ? "Limite Atingido!"
            : "Atenção!";

        $percentage = $limit > 0 ? round(($current / $limit) * 100, 1) : 0;

        $message = $threshold >= 100
            ? "Você atingiu 100% do limite de {$resourceName} do seu plano {$planName}."
            : "Você está usando {$percentage}% do seu limite de {$resourceName} no plano {$planName}.";

        return (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($message)
            ->line("Uso atual: {$current} de {$limit} {$resourceName}")
            ->line($threshold >= 100 
                ? 'Para continuar utilizando este recurso, faça upgrade do seu plano.'
                : 'Considere fazer upgrade do seu plano para ter mais recursos disponíveis.')
            ->action('Ver Meu Plano', url('/admin/my-plan'))
            ->line('Obrigado por usar nossa plataforma!');
    }

    public function toArray($notifiable): array
    {
        $threshold = $this->data['threshold'];
        $resource = $this->data['resource'];
        $current = $this->data['current'];
        $limit = $this->data['limit'];

        $resourceNames = [
            'whatsapp' => 'mensagens WhatsApp',
            'transactions' => 'transações',
            'customers' => 'clientes',
            'products' => 'produtos',
            'users' => 'usuários'
        ];

        $resourceName = $resourceNames[$resource] ?? $resource;
        $percentage = $limit > 0 ? round(($current / $limit) * 100, 1) : 0;
        
        return [
            'type' => 'quota_warning',
            'threshold' => $threshold,
            'title' => $threshold >= 100 
                ? "Limite de {$resourceName} atingido" 
                : "Limite de {$resourceName} em {$threshold}%",
            'message' => $threshold >= 100
                ? "Você atingiu o limite de {$resourceName} do seu plano. Faça upgrade para continuar."
                : "Você está usando {$percentage}% do seu limite de {$resourceName}.",
            'data' => $this->data,
            'action_url' => url('/admin/my-plan'),
            'action_text' => 'Ver Plano'
        ];
    }
}
