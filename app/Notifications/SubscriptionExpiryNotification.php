<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiryNotification extends Notification implements ShouldQueue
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
        $days = $this->data['days_to_expiry'];
        $planName = $this->data['plan_name'];
        $endsAt = $this->data['ends_at'];

        if ($days > 0) {
            $subject = "⏰ Sua assinatura {$planName} expira em {$days} " . ($days === 1 ? 'dia' : 'dias');
            $greeting = "Atenção!";
            $message = "Sua assinatura do plano {$planName} expira em {$days} " . ($days === 1 ? 'dia' : 'dias') . " ({$endsAt}).";
            $action = 'Renovar Assinatura';
        } elseif ($days == 0) {
            $subject = "⚠️ Sua assinatura {$planName} expira HOJE";
            $greeting = "Urgente!";
            $message = "Sua assinatura do plano {$planName} expira HOJE ({$endsAt}).";
            $action = 'Renovar Agora';
        } else {
            $daysExpired = abs($days);
            $subject = "❌ Sua assinatura {$planName} expirou há {$daysExpired} " . ($daysExpired === 1 ? 'dia' : 'dias');
            $greeting = "Assinatura Expirada!";
            $message = "Sua assinatura do plano {$planName} expirou há {$daysExpired} " . ($daysExpired === 1 ? 'dia' : 'dias') . " ({$endsAt}).";
            $action = 'Reativar Assinatura';
        }

        return (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($message)
            ->line($days <= 0 
                ? 'Suas funcionalidades premium foram desativadas. Renove agora para continuar usando.' 
                : 'Renove sua assinatura para continuar aproveitando todos os recursos.')
            ->action($action, url('/admin/my-plan'))
            ->line('Obrigado por usar nossa plataforma!');
    }

    public function toArray($notifiable): array
    {
        $days = $this->data['days_to_expiry'];
        $planName = $this->data['plan_name'];
        
        if ($days > 0) {
            $title = "Assinatura expira em {$days} " . ($days === 1 ? 'dia' : 'dias');
            $message = "Sua assinatura do plano {$planName} expira em {$days} " . ($days === 1 ? 'dia' : 'dias') . ". Renove para continuar.";
        } elseif ($days == 0) {
            $title = "Assinatura expira HOJE";
            $message = "Sua assinatura do plano {$planName} expira HOJE. Renove agora para não perder acesso.";
        } else {
            $daysExpired = abs($days);
            $title = "Assinatura expirada";
            $message = "Sua assinatura do plano {$planName} expirou há {$daysExpired} " . ($daysExpired === 1 ? 'dia' : 'dias') . ". Reative agora.";
        }

        return [
            'type' => 'subscription_expiry',
            'days_to_expiry' => $days,
            'title' => $title,
            'message' => $message,
            'data' => $this->data,
            'action_url' => url('/admin/my-plan'),
            'action_text' => $days <= 0 ? 'Reativar' : 'Renovar'
        ];
    }
}
