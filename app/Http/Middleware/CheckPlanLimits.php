<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\PlanQuotaService;
use Illuminate\Support\Facades\Log;

class CheckPlanLimits
{
    protected PlanQuotaService $quotaService;
    
    public function __construct(PlanQuotaService $quotaService)
    {
        $this->quotaService = $quotaService;
    }

    public function handle(Request $request, Closure $next, string $resource): Response
    {
        $user = $request->user();
        
        if (!$user || !$user->currentTeam) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Equipe não encontrada',
                    'error' => 'no_team'
                ], 403);
            }
            
            return redirect()->route('dashboard')
                ->with('error', 'Nenhuma equipe selecionada.');
        }

        $team = $user->currentTeam;
        
        // Super admins têm acesso ilimitado
        $isSuperAdmin = $user->hasRole('super-admin');
        if ($isSuperAdmin) {
            $response = $next($request);
            if ($response instanceof Response) {
                $response->headers->set('X-RateLimit-Limit', 'unlimited');
                $response->headers->set('X-RateLimit-Remaining', 'unlimited');
            }
            return $response;
        }
        
        $check = $this->quotaService->canPerformAction($team, $resource);
        
        if (!$check['allowed']) {
            Log::warning('CheckPlanLimits: Ação bloqueada', [
                'team_id' => $team->id,
                'user_id' => $user->id,
                'resource' => $resource,
                'error' => $check['error'],
                'current' => $check['current'] ?? null,
                'limit' => $check['limit'] ?? null
            ]);
            
            $upgradeUrl = route('admin.my-plan');
            
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $check['message'] ?? 'Limite do plano excedido',
                    'error' => $check['error'],
                    'quota' => [
                        'current' => $check['current'] ?? 0,
                        'limit' => $check['limit'] ?? 0,
                        'remaining' => $check['remaining'] ?? 0
                    ],
                    'upgrade_url' => $upgradeUrl
                ], 429);
            }
            
            return redirect()->back()
                ->with('error', $check['message'] ?? 'Limite do plano atingido. Faça upgrade para continuar.')
                ->with('upgrade_url', $upgradeUrl);
        }

        $response = $next($request);
        
        if ($response instanceof Response) {
            if (isset($check['remaining']) && $check['remaining'] !== null) {
                $response->headers->set('X-RateLimit-Limit', $check['limit']);
                $response->headers->set('X-RateLimit-Remaining', $check['remaining']);
            }
            
            if (isset($check['unlimited']) && $check['unlimited']) {
                $response->headers->set('X-RateLimit-Limit', 'unlimited');
            }
        }
        
        return $response;
    }
}
