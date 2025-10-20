<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use App\Services\AccountVerificationService;
use App\Models\User;

class EmailVerifiedListener implements ShouldQueue
{
    use InteractsWithQueue;

    private AccountVerificationService $accountVerificationService;

    /**
     * Create the event listener.
     */
    public function __construct(AccountVerificationService $accountVerificationService)
    {
        $this->accountVerificationService = $accountVerificationService;
    }

    /**
     * Handle the event.
     */
    public function handle(Verified $event): void
    {
        try {
            $user = $event->user;

            Log::info('EmailVerifiedListener: Iniciando processamento de verificação de email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'current_verification_status' => $user->verification_status,
                'timestamp' => now()->toISOString()
            ]);

            // Verificar se usuário existe e está em estado válido para completar verificação
            if (!$user) {
                Log::error('EmailVerifiedListener: Usuário não encontrado no evento Verified', [
                    'event_class' => get_class($event),
                    'timestamp' => now()->toISOString()
                ]);
                return;
            }

            // Verificar se email ainda não foi verificado anteriormente
            if ($user->verification_status === 'verified') {
                Log::info('EmailVerifiedListener: Usuário já possui verificação completa', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'verification_status' => $user->verification_status,
                    'timestamp' => now()->toISOString()
                ]);
                return;
            }

            // Salvar status anterior para log
            $previousStatus = $user->verification_status ?? 'unknown';

            // Usar serviço centralizado para completar verificação
            $this->accountVerificationService->completeEmailVerification($user);

            // Recarregar usuário para obter dados atualizados
            $userModel = $user instanceof User ? $user->fresh() : User::find($user->id);

            Log::info('EmailVerifiedListener: Verificação de email completada com sucesso', [
                'user_id' => $user->id,
                'email' => $user->email,
                'previous_status' => $previousStatus,
                'new_status' => $userModel?->verification_status ?? 'verified',
                'email_verified_at' => $userModel?->email_verified_at?->toISOString() ?? now()->toISOString(),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('EmailVerifiedListener: Erro ao processar verificação de email', [
                'user_id' => $event->user?->id ?? 'unknown',
                'email' => $event->user?->email ?? 'unknown',
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'stack_trace' => $e->getTraceAsString(),
                'timestamp' => now()->toISOString()
            ]);

            // Re-throw a exceção para que o job possa ser tentado novamente se estiver na queue
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Verified $event, \Throwable $exception): void
    {
        Log::critical('EmailVerifiedListener: Falha definitiva no processamento da verificação de email', [
            'user_id' => $event->user?->id ?? 'unknown',
            'email' => $event->user?->email ?? 'unknown',
            'exception_message' => $exception->getMessage(),
            'exception_class' => get_class($exception),
            'timestamp' => now()->toISOString(),
            'attempts' => 'final_failure'
        ]);
    }
}