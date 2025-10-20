<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class DebugController extends Controller
{
    public static function logUserAction($action, $additionalData = [])
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            $baseData = [
                'action' => $action,
                'user_email' => $user->email,
                'user_id' => $user->id,
                'team_id' => $user->currentTeam->id ?? 'null',
                'team_name' => $user->currentTeam->name ?? 'null',
                'timestamp' => now()->toISOString()
            ];
            
            $logData = array_merge($baseData, $additionalData);
            
            // Log especial para usuário com problemas
            if ($user->email === 'duckworthestefanas.f.y.r.n.467@gmail.com') {
                debug_log("🔍 DEBUG ESPECIAL - {$action}", $logData);
            } else {
                debug_log($action, $logData);
            }
        }
    }
    
    public static function logError($error, $context = [])
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            $errorData = [
                'user_email' => $user->email,
                'error_message' => $error->getMessage(),
                'error_file' => $error->getFile(),
                'error_line' => $error->getLine(),
                'team_id' => $user->currentTeam->id ?? 'null',
                'timestamp' => now()->toISOString()
            ];
            
            $logData = array_merge($errorData, $context);
            
            // Log especial para usuário com problemas
            if ($user->email === 'duckworthestefanas.f.y.r.n.467@gmail.com') {
                Log::error("🚨🔍 ERRO CRÍTICO - Usuário específico", $logData);
                Log::error("🚨🔍 STACK TRACE COMPLETO", [
                    'user_email' => $user->email,
                    'stack_trace' => $error->getTraceAsString()
                ]);
            } else {
                Log::error('Erro capturado', $logData);
            }
        }
    }
}