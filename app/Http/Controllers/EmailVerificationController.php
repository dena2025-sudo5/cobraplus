<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    /**
     * Verificar email através do link com login automático
     */
    public function verify(Request $request, $id, $hash)
    {
        // Encontrar o usuário pelo ID
        $user = User::find($id);
        
        if (!$user) {
            abort(404, 'Usuário não encontrado.');
        }
        
        // Verificar se o hash é válido
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Link de verificação inválido.');
        }
        
        // Verificar se o link ainda é válido (não expirou)
        if (!URL::hasValidSignature($request)) {
            abort(403, 'Link de verificação expirado.');
        }
        
        // Se o email já foi verificado, fazer login e mostrar página de sucesso
        if ($user->hasVerifiedEmail()) {
            Auth::login($user);
            $request->session()->regenerate();
            
            // Atualizar dados do usuário na sessão para evitar cache antigo
            $user = $user->fresh(); // Força reload dos dados do banco
            
            // Mostrar página de sucesso mesmo se já verificado para consistência de UX
            return Inertia::render('Auth/EmailVerified', [
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'redirect_to' => route('dashboard'),
            ]);
        }
        
        // Marcar email como verificado (atualiza email_verified_at E verification_status)
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }
        
        // Fazer login automático do usuário
        Auth::login($user);
        
        // Regenerar sessão para segurança (evitar session fixation)
        $request->session()->regenerate();
        
        // Forçar atualização dos dados na sessão
        $user = $user->fresh();
        Auth::setUser($user); // Força atualização na sessão
        
        // Mostrar página de sucesso com redirecionamento automático
        return Inertia::render('Auth/EmailVerified', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'redirect_to' => route('dashboard'),
        ]);
    }
}