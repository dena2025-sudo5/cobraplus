<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use App\Models\User;

class VerificationController extends Controller
{
    public function __construct(
        private AccountVerificationService $verificationService
    ) {
        $this->middleware('auth');
    }

    /**
     * Mostra página de verificação WhatsApp
     */
    public function showWhatsApp(): InertiaResponse
    {
        /** @var User $user */
        $user = auth()->user();

        // Verificar rate limit para botão de reenvio
        $rateLimitKey = "whatsapp_verification:{$user->id}";
        $availableIn = \Illuminate\Support\Facades\RateLimiter::availableIn($rateLimitKey);
        $canResend = $availableIn <= 0;

        return Inertia::render('Auth/VerifyWhatsApp', [
            'phone' => $user->phone,
            'verification_status' => $user->verification_status,
            'can_resend' => $canResend,
            'resend_available_in' => $canResend ? 0 : $availableIn,
        ]);
    }

    /**
     * Confirma código WhatsApp
     */
    public function confirmWhatsApp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/']
        ]);

        /** @var User $user */
        $user = auth()->user();
        $result = $this->verificationService->verifyWhatsAppCode($user, $request->code);

        if ($result['success']) {
            return redirect(route('verification.email.show'))
                ->with('success', $result['message']);
        }

        return back()->withErrors(['code' => $result['message']]);
    }

    /**
     * Reenvia código WhatsApp
     */
    public function resendWhatsApp(): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $result = $this->verificationService->resendWhatsAppCode($user);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->withErrors(['resend' => $result['message']]);
    }

    /**
     * Mostra página de verificação email
     */
    public function showEmail(): InertiaResponse|RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        // Se WhatsApp não foi verificado, redirecionar
        if (!$user->whatsapp_verified_at) {
            return redirect()->route('verification.whatsapp.show')
                ->with('error', 'Verifique seu WhatsApp primeiro.');
        }

        // Verificar se o email já foi verificado
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard')
                ->with('success', 'Seu email já foi verificado!');
        }

        return Inertia::render('Auth/VerifyEmail', [
            'email' => $user->email,
            'verification_status' => $user->verification_status,
            'email_already_sent' => true, // Indica que email já foi enviado após WhatsApp
        ]);
    }

    /**
     * Reenvia email de verificação
     */
    public function resendEmail(): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        // Rate limiting específico: 3 tentativas por 10 minutos
        $rateLimitKey = "email_resend:{$user->id}";
        
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($rateLimitKey);
            $minutes = ceil($seconds / 60);
            
            return back()->withErrors([
                'resend' => "Muitas tentativas de reenvio de email. Tente novamente em {$minutes} minutos."
            ]);
        }

        if (!$user->whatsapp_verified_at) {
            return back()->withErrors([
                'resend' => 'Verifique seu WhatsApp primeiro.'
            ]);
        }

        try {
            $user->sendEmailVerificationNotification();
            
            // Incrementar rate limiter apenas em caso de sucesso
            \Illuminate\Support\Facades\RateLimiter::hit($rateLimitKey, 600); // 10 minutos

            return back()->with('success', 'Email de verificação reenviado!');

        } catch (\Exception $e) {
            return back()->withErrors([
                'resend' => 'Erro ao reenviar email. Tente novamente.'
            ]);
        }
    }

    /**
     * Status da verificação (para polling)
     */
    public function status(): \Illuminate\Http\JsonResponse
    {
        return $this->getVerificationStatus();
    }

    /**
     * Status da verificação de email (para polling da API)
     */
    public function emailVerificationStatus(): \Illuminate\Http\JsonResponse
    {
        return $this->getVerificationStatus();
    }

    /**
     * Retorna o status unificado da verificação
     */
    private function getVerificationStatus(): \Illuminate\Http\JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        return response()->json([
            'verification_status' => $user->verification_status,
            'whatsapp_verified' => !is_null($user->whatsapp_verified_at),
            'email_verified' => !is_null($user->email_verified_at),
            'email_verified_at' => $user->email_verified_at,
            'fully_verified' => $user->verification_status === 'verified',
            // Legacy field for backward compatibility
            'verified' => !is_null($user->email_verified_at),
        ]);
    }
}