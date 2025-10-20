<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExtendSessionLifetime
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->user()) {
            config(['session.lifetime' => 480]);
            
            $lastActivity = $request->session()->get('last_activity', time());
            $inactiveTime = time() - $lastActivity;
            
            if ($inactiveTime > 28800) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return redirect()->route('login')->with('message', 'Sua sessão expirou por inatividade.');
            }
            
            $request->session()->put('last_activity', time());
        }
        
        return $next($request);
    }
}
