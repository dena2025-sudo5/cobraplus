<?php

namespace App\Notifications;

use App\Services\EmailService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Gerar URL de verificação personalizada para nossa rota de auto-login
     */
    protected function verificationUrl($notifiable)
    {
        return URL::temporarySignedRoute(
            'verification.auto',
            now()->addMinutes(60), // Link expira em 60 minutos
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);
        
        // Para verificação de email do sistema, sempre usar configurações do Team 1 (super admin)
        $systemTeamId = 1;
        $emailService = new EmailService($systemTeamId);
        
        // Gerar o HTML do email usando sempre o template Blade personalizado
        $htmlContent = $this->generateEmailHtml($notifiable, $verificationUrl);
        
        // Verificar se as configurações de email do sistema estão disponíveis
        if (!$this->isEmailConfigured($systemTeamId)) {
            // Se não há configuração SMTP no Team 1, usar o mailer padrão mas com template personalizado
            \Log::warning('Configurações SMTP do Team 1 (sistema) não encontradas. Usando mailer padrão com template personalizado.', [
                'user_id' => $notifiable->id,
                'user_team_id' => $notifiable->current_team_id
            ]);
            return $this->buildCustomMailMessage($notifiable, $verificationUrl);
        }
        
        // Enviar usando o EmailService com configurações do sistema (Team 1)
        try {
            \Log::info('Enviando email de verificação usando configurações do sistema (Team 1)', [
                'user_id' => $notifiable->id,
                'user_email' => $notifiable->email,
                'user_team_id' => $notifiable->current_team_id,
                'system_team_id' => $systemTeamId
            ]);
            
            $emailService->sendEmailDirect(
                $notifiable->email,
                'Verificar Endereço de Email - ' . config('app.name'),
                $htmlContent,
                true
            );
            
            // Retornar uma mensagem vazia já que o email foi enviado pelo EmailService
            return (new MailMessage)->view('emails.empty');
        } catch (\Exception $e) {
            \Log::error('Erro ao enviar email de verificação via SMTP do sistema', [
                'error' => $e->getMessage(),
                'user_id' => $notifiable->id,
                'user_email' => $notifiable->email
            ]);
            // Em caso de erro, usar o mailer padrão mas com template personalizado
            return $this->buildCustomMailMessage($notifiable, $verificationUrl);
        }
    }
    
    /**
     * Verificar se as configurações de email estão completas para um team específico
     */
    private function isEmailConfigured($teamId)
    {
        $smtpHost = \App\Models\SystemConfiguration::get('smtp_host', '', $teamId);
        $smtpUsername = \App\Models\SystemConfiguration::get('smtp_username', '', $teamId);
        $smtpPassword = \App\Models\SystemConfiguration::get('smtp_password', '', $teamId);
        
        $isConfigured = !empty($smtpHost) && !empty($smtpUsername) && !empty($smtpPassword);
        
        \Log::debug('Verificação de configuração SMTP', [
            'team_id' => $teamId,
            'has_smtp_host' => !empty($smtpHost),
            'has_smtp_username' => !empty($smtpUsername),
            'has_smtp_password' => !empty($smtpPassword),
            'is_configured' => $isConfigured
        ]);
        
        return $isConfigured;
    }
    
    /**
     * Construir mensagem usando template Blade personalizado
     */
    private function buildCustomMailMessage($notifiable, $verificationUrl)
    {
        return (new MailMessage)
            ->subject('Verificar Endereço de Email - ' . config('app.name'))
            ->view('emails.verify-email', [
                'user' => $notifiable,
                'verificationUrl' => $verificationUrl
            ]);
    }
    
    /**
     * Gerar HTML personalizado para o email de verificação
     */
    private function generateEmailHtml($user, $verificationUrl)
    {
        \Log::info('Gerando HTML do email de verificação usando template Blade', [
            'user_name' => $user->name,
            'user_email' => $user->email
        ]);
        
        // Usar o template Blade personalizado
        return view('emails.verify-email', [
            'user' => $user,
            'verificationUrl' => $verificationUrl
        ])->render();
    }
}