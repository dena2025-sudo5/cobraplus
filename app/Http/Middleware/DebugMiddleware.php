<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DebugMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log da requisição para usuário específico
        if (Auth::check()) {
            $user = Auth::user();
            
            // Log especial para o usuário com problemas
            if ($user->email === 'duckworthestefanas.f.y.r.n.467@gmail.com') {
                debug_log('🔍 DEBUG ESPECIAL - Requisição do usuário com problemas', [
                    'email' => $user->email,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'route_name' => $request->route()?->getName(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'headers' => $request->headers->all(),
                    'session_id' => $request->session()->getId(),
                    'csrf_token' => $request->session()->token(),
                    'team_id' => $user->currentTeam->id ?? 'null',
                    'team_name' => $user->currentTeam->name ?? 'null'
                ]);
            }
        }

        try {
            $response = $next($request);
            
            // Log da resposta para usuário específico
            if (Auth::check()) {
                $user = Auth::user();
                
                if ($user->email === 'duckworthestefanas.f.y.r.n.467@gmail.com') {
                    debug_log('🔍 DEBUG ESPECIAL - Resposta para usuário com problemas', [
                        'email' => $user->email,
                        'url' => $request->fullUrl(),
                        'status_code' => $response->getStatusCode(),
                        'response_type' => get_class($response),
                        'response_size' => strlen($response->getContent())
                    ]);
                }
            }
            
            return $response;
            
        } catch (\Exception $e) {
            // Log de erro detalhado
            if (Auth::check()) {
                $user = Auth::user();
                
                Log::error('🚨 ERRO CAPTURADO NO MIDDLEWARE', [
                    'email' => $user->email,
                    'url' => $request->fullUrl(),
                    'error_message' => $e->getMessage(),
                    'error_file' => $e->getFile(),
                    'error_line' => $e->getLine(),
                    'error_trace' => $e->getTraceAsString(),
                    'team_id' => $user->currentTeam->id ?? 'null'
                ]);
                
                // Log extra para usuário específico
                if ($user->email === 'duckworthestefanas.f.y.r.n.467@gmail.com') {
                    Log::critical('🚨🔍 ERRO CRÍTICO - Usuário com problemas', [
                        'email' => $user->email,
                        'error_details' => [
                            'message' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'code' => $e->getCode()
                        ],
                        'request_details' => [
                            'url' => $request->fullUrl(),
                            'method' => $request->method(),
                            'route' => $request->route()?->getName(),
                            'params' => $request->all()
                        ]
                    ]);
                }
            }
            
            throw $e;
        }
    }
}