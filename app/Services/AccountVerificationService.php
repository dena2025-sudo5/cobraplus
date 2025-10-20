<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerificationCode;
use App\Models\SystemConfiguration;
use App\Services\Refactored\WhatsAppManager;
use App\Services\Refactored\ConfigurationManager;
use App\Events\AccountVerificationStarted;
use App\Events\WhatsAppVerificationCompleted;
use App\Events\AccountVerificationCompleted;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Carbon\Carbon;

class AccountVerificationService
{
    private ConfigurationManager $configManager;
    
    public function __construct(ConfigurationManager $configManager)
    {
        $this->configManager = $configManager;
    }

    /**
     * Inicia verificação para novo usuário
     */
    public function initiateForNewUser(User $user): array
    {
        try {
            // Primeiro: verifica se já tem WhatsApp
            if (empty($user->phone)) {
                return [
                    'success' => false,
                    'message' => 'Número do WhatsApp é obrigatório'
                ];
            }

            // Gerar e enviar código WhatsApp
            $result = $this->generateAndSendWhatsAppCode($user);

            if ($result['success']) {
                // Atualizar status do usuário
                $user->update(['verification_status' => 'whatsapp_pending']);
                
                Log::info('AccountVerificationService: Verificação iniciada', [
                    'user_id' => $user->id,
                    'phone' => $this->maskPhoneNumber($user->phone),
                    'channel' => 'whatsapp'
                ]);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('AccountVerificationService: Erro ao iniciar verificação', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Erro interno do sistema. Tente novamente.'
            ];
        }
    }

    /**
     * Gera e envia código via WhatsApp
     */
    public function generateAndSendWhatsAppCode(User $user): array
    {
        // Rate limiting: 5 tentativas por 15 minutos
        $rateLimitKey = "whatsapp_verification:{$user->id}";
        
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            return [
                'success' => false,
                'message' => "Muitas tentativas. Tente novamente em " . ceil($seconds / 60) . " minutos."
            ];
        }

        try {
            // Proteção de aplicação: invalidar códigos anteriores ativos
            // Isto garante apenas um código ativo por usuário/canal sem constraint DB
            VerificationCode::forUser($user->id)
                ->forChannel(VerificationCode::CHANNEL_WHATSAPP)
                ->where('is_active', true)
                ->update([
                    'consumed_at' => now(),
                    'is_active' => false
                ]);

            // Gerar novo código
            $code = $this->generateSecureCode();
            $ttl = $this->getVerificationTTL();

            // Criar registro no banco
            $verificationCode = VerificationCode::create([
                'user_id' => $user->id,
                'channel' => VerificationCode::CHANNEL_WHATSAPP,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes($ttl),
                'is_active' => true,
                'metadata' => [
                    'phone' => $user->phone,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent()
                ]
            ]);

            // Enviar via WhatsApp usando instância super admin
            $sent = $this->sendWhatsAppMessage($user->phone, $code, $ttl);

            if ($sent) {
                RateLimiter::hit($rateLimitKey, 900); // 15 minutos

                // Disparar evento
                event(new AccountVerificationStarted($user, VerificationCode::CHANNEL_WHATSAPP, [
                    'verification_code_id' => $verificationCode->id,
                    'expires_at' => $verificationCode->expires_at
                ]));

                return [
                    'success' => true,
                    'message' => 'Código enviado via WhatsApp',
                    'expires_at' => $verificationCode->expires_at->format('Y-m-d H:i:s')
                ];
            } else {
                // Se falhar WhatsApp, deletar código e oferecer fallback
                $verificationCode->delete();

                return [
                    'success' => false,
                    'message' => 'Erro ao enviar WhatsApp. Tente verificação por email.',
                    'fallback_available' => true
                ];
            }

        } catch (\Exception $e) {
            Log::error('AccountVerificationService: Erro ao gerar código WhatsApp', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao enviar código. Tente novamente.'
            ];
        }
    }

    /**
     * Verifica código WhatsApp
     */
    public function verifyWhatsAppCode(User $user, string $code): array
    {
        try {
            $verificationCode = VerificationCode::forUser($user->id)
                ->forChannel(VerificationCode::CHANNEL_WHATSAPP)
                ->valid()
                ->first();

            if (!$verificationCode) {
                return [
                    'success' => false,
                    'message' => 'Código inválido ou expirado'
                ];
            }

            // Verificação constant-time
            if (!$verificationCode->verifyCode($code)) {
                return [
                    'success' => false,
                    'message' => 'Código incorreto'
                ];
            }

            // Marcar como consumido
            $verificationCode->markAsConsumed();

            // Atualizar usuário
            $user->update([
                'whatsapp_verified_at' => now(),
                'verification_status' => 'email_pending'
            ]);

            // Disparar evento de WhatsApp verificado
            event(new WhatsAppVerificationCompleted($user, $verificationCode, [
                'verified_at' => now(),
                'phone' => $this->maskPhoneNumber($user->phone)
            ]));

            // Enviar email de verificação APENAS se ainda não foi enviado
            if (is_null($user->email_verified_at)) {
                $this->sendEmailVerification($user);
                
                Log::info('AccountVerificationService: Email de verificação enviado após WhatsApp', [
                    'user_id' => $user->id,
                    'email' => $user->email
                ]);
            }

            Log::info('AccountVerificationService: WhatsApp verificado', [
                'user_id' => $user->id,
                'phone' => $this->maskPhoneNumber($user->phone)
            ]);

            return [
                'success' => true,
                'message' => 'WhatsApp verificado! Verifique seu email agora.',
                'next_step' => 'email'
            ];

        } catch (\Exception $e) {
            Log::error('AccountVerificationService: Erro ao verificar código', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Erro interno. Tente novamente.'
            ];
        }
    }

    /**
     * Reenvia código WhatsApp
     */
    public function resendWhatsAppCode(User $user): array
    {
        $verificationCode = VerificationCode::forUser($user->id)
            ->forChannel(VerificationCode::CHANNEL_WHATSAPP)
            ->valid()
            ->first();

        if ($verificationCode && $verificationCode->resend_counter >= 3) {
            return [
                'success' => false,
                'message' => 'Limite de reenvios atingido. Tente verificação por email.'
            ];
        }

        if ($verificationCode) {
            $verificationCode->incrementResendCounter();
        }

        return $this->generateAndSendWhatsAppCode($user);
    }

    /**
     * Completa verificação após email
     */
    public function completeEmailVerification(User $user): void
    {
        $user->update([
            'verification_status' => 'verified',
            'email_verified_at' => now()
        ]);

        // Disparar evento de verificação completa
        event(new AccountVerificationCompleted($user, [
            'completed_at' => now(),
            'verification_method' => 'whatsapp_and_email',
            'phone' => $this->maskPhoneNumber($user->phone),
            'email' => $user->email
        ]));

        Log::info('AccountVerificationService: Verificação completa', [
            'user_id' => $user->id,
            'completed_at' => now()
        ]);
    }

    /**
     * Gera código seguro de 6 dígitos
     */
    private function generateSecureCode(): string
    {
        return str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Obtém TTL de verificação das configurações
     */
    private function getVerificationTTL(): int
    {
        return (int) SystemConfiguration::getForTeam(1, 'verification_ttl_minutes', 10);
    }

    /**
     * Envia mensagem via WhatsApp usando instância super admin
     */
    private function sendWhatsAppMessage(string $phone, string $code, int $ttl): bool
    {
        try {
            // Usar instância do super admin (team_id 1)
            $superAdminTeam = \App\Models\Team::find(1);
            if (!$superAdminTeam) {
                Log::error('AccountVerificationService: Super admin team não encontrado');
                return false;
            }

            $whatsAppManager = app()->makeWith(WhatsAppManager::class, [
                'team' => $superAdminTeam
            ]);

            // Template configurável
            $template = SystemConfiguration::getForTeam(1, 'verification_whatsapp_template', 
                "🔐 *CobraPLus* - Código de Verificação\n\nSeu código: *{code}*\n\nExpira em {expires} minutos.\n\nNão compartilhe este código!"
            );

            $message = str_replace(
                ['{code}', '{expires}'], 
                [$code, $ttl], 
                $template
            );

            $result = $whatsAppManager->sendTextMessage($phone, $message);

            return $result['success'] ?? false;

        } catch (\Exception $e) {
            Log::error('AccountVerificationService: Erro ao enviar WhatsApp', [
                'phone' => $this->maskPhoneNumber($phone),
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    /**
     * Envia email de verificação
     */
    private function sendEmailVerification(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Exception $e) {
            Log::error('AccountVerificationService: Erro ao enviar email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Mascara número de telefone para logs
     */
    private function maskPhoneNumber(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        
        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }
}