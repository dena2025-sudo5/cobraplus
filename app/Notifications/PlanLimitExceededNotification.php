<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanLimitExceededNotification extends Notification implements ShouldQueue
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
        $resource = $this->data['resource'];
        $current = $this->data['current'];
        $limit = $this->data['limit'];
        $planName = $this->data['plan_name'];

        $resourceNames = [
            'whatsapp' => 'mensagens WhatsApp',
            'transactions' => 'transações financeiras',
            'customers' => 'clientes',
            'products' => 'produtos',
            'users' => 'usuários'
        ];

        $resourceName = $resourceNames[$resource] ?? $resource;

        return (new MailMessage)
            ->subject("⚠️ Limite de {$resourceName} excedido no plano {$planName}")
            ->greeting("Atenção!")
            ->line("Você está usando {$current} {$resourceName}, mas seu plano {$planName} permite apenas {$limit}.")
            ->line("Algumas funcionalidades podem estar bloqueadas até você ajustar o uso ou fazer upgrade do plano.")
            ->action('Gerenciar Plano', url('/admin/my-plan'))
            ->line('Obrigado por usar nossa plataforma!');
    }

    public function toArray($notifiable): array
    {
        $resource = $this->data['resource'];
        $current = $this->data['current'];
        $limit = $this->data['limit'];

        $resourceNames = [
            'whatsapp' => 'mensagens WhatsApp',
            'transactions' => 'transações financeiras',
            'customers' => 'clientes',
            'products' => 'produtos',
            'users' => 'usuários'
        ];

        $resourceName = $resourceNames[$resource] ?? $resource;

        return [
            'type' => 'plan_limit_exceeded',
            'resource' => $resource,
            'title' => "Limite de {$resourceName} excedido",
            'message' => "Você está usando {$current} {$resourceName}, mas seu plano permite apenas {$limit}. Faça upgrade para continuar.",
            'data' => $this->data,
            'action_url' => url('/admin/my-plan'),
            'action_text' => 'Ver Plano'
        ];
    }
}
