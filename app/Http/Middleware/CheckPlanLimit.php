<?php

namespace App\Http\Middleware;

use App\Services\PlanContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlanLimit
{
    protected PlanContext $planContext;

    public function __construct(PlanContext $planContext)
    {
        $this->planContext = $planContext;
    }

    public function handle(Request $request, Closure $next, string $resource): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        $team = $user->currentTeam;

        if (!$team) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhuma equipe selecionada.',
                ], 400);
            }
            
            return redirect()->route('dashboard')
                ->with('error', 'Nenhuma equipe selecionada.');
        }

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

        if (!$this->planContext->canPerformAction($team, $resource)) {
            $upgradeUrl = route('admin.my-plan');
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Limite do plano atingido. Faça upgrade para continuar.',
                    'upgrade_url' => $upgradeUrl,
                ], 429);
            }
            
            return redirect()->back()
                ->with('error', 'Limite do plano atingido. Faça upgrade para continuar.')
                ->with('upgrade_url', $upgradeUrl);
        }

        return $next($request);
    }
}
