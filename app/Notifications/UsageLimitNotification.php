<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UsageLimitNotification extends Notification implements ShouldQueue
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
        $percentage = $this->data['percentage'];
        $current = $this->data['current'];
        $limit = $this->data['limit'];

        $subject = $threshold >= 100 
            ? "⚠️ Limite de {$resource} atingido!" 
            : "⚠️ Você está próximo do limite de {$resource}";

        $greeting = $threshold >= 100
            ? "Limite Atingido!"
            : "Atenção!";

        $message = $threshold >= 100
            ? "Você atingiu o limite de {$resource} do seu plano."
            : "Você está usando {$percentage}% do seu limite de {$resource}.";

        return (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($message)
            ->line("Uso atual: {$current} de {$limit} {$resource}")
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
        
        return [
            'type' => 'usage_limit',
            'threshold' => $threshold,
            'title' => $threshold >= 100 
                ? "Limite de {$resource} atingido" 
                : "Limite de {$resource} em {$threshold}%",
            'message' => $threshold >= 100
                ? "Você atingiu o limite de {$resource} do seu plano. Faça upgrade para continuar."
                : "Você está usando {$this->data['percentage']}% do seu limite de {$resource}.",
            'data' => $this->data,
            'action_url' => url('/admin/my-plan'),
            'action_text' => 'Ver Plano'
        ];
    }
}
