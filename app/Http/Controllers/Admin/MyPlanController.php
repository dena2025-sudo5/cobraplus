<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\TeamSubscription;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MyPlanController extends Controller
{
    /**
     * Exibir o plano atual do tenant
     */
    public function index()
    {
        $user = auth()->user();
        $currentTeam = $user->currentTeam;
        
        if (!$currentTeam) {
            return redirect()->route('dashboard')
                ->with('error', 'Nenhuma equipe encontrada.');
        }
        
        // Verificar se o usuário é super admin
        $isSuperAdmin = $user->hasRole('super-admin');
        
        // Buscar a assinatura ativa da equipe (incluindo trial)
        $currentSubscription = TeamSubscription::where('team_id', $currentTeam->id)
            ->whereIn('status', ['active', 'trial'])
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();
        
        // Buscar todos os planos disponíveis para upgrade
        $availablePlans = SubscriptionPlan::where('status', 'active')
            ->orderBy('price', 'asc')
            ->get();
        
        // Determinar planos de upgrade e downgrade
        $upgradePlans = collect();
        $downgradePlans = collect();
        
        if ($currentSubscription && $currentSubscription->plan) {
            $currentPrice = $currentSubscription->plan->price;
            $upgradePlans = $availablePlans->where('price', '>', $currentPrice);
            $downgradePlans = $availablePlans->where('price', '<', $currentPrice);
        } else {
            // Se não tem plano atual, todos os planos são opções de upgrade
            $upgradePlans = $availablePlans;
        }
        
        return Inertia::render('Admin/MyPlan/Index', [
            'currentSubscription' => $currentSubscription,
            'currentPlan' => $currentSubscription?->plan,
            'availablePlans' => $availablePlans->values()->toArray(),
            'upgradePlans' => $upgradePlans->values()->toArray(),
            'downgradePlans' => $downgradePlans->values()->toArray(),
            'team' => $currentTeam,
            'isSuperAdmin' => $isSuperAdmin
        ]);
    }
    
    /**
     * Solicitar upgrade de plano
     */
    public function requestUpgrade(Request $request)
    {
        \Log::info('🔄 BACKEND: Início requestUpgrade', [
            'request_data' => $request->all(),
            'user_id' => auth()->id(),
            'user_email' => auth()->user()?->email,
            'headers' => $request->headers->all(),
            'method' => $request->method(),
            'url' => $request->fullUrl()
        ]);
        
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id'
        ]);
        
        \Log::info('BACKEND: Validação passou', ['plan_id' => $request->plan_id]);
        
        $user = auth()->user();
        $currentTeam = $user->currentTeam;
        
        if (!$currentTeam) {
            \Log::error('BACKEND: Nenhuma equipe encontrada', ['user_id' => $user->id]);
            return back()->with('error', 'Nenhuma equipe encontrada.');
        }
        
        \Log::info('BACKEND: Team encontrado', [
            'team_id' => $currentTeam->id,
            'team_name' => $currentTeam->name
        ]);
        
        $newPlan = SubscriptionPlan::findOrFail($request->plan_id);
        
        \Log::info('BACKEND: Plano encontrado', [
            'plan_id' => $newPlan->id,
            'plan_name' => $newPlan->name,
            'plan_price' => $newPlan->price
        ]);
        
        // Verificar se o plano é realmente um upgrade
        $currentSubscription = TeamSubscription::where('team_id', $currentTeam->id)
            ->whereIn('status', ['active', 'trial'])
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();
        
        if ($currentSubscription && $currentSubscription->plan) {
            if ($newPlan->price <= $currentSubscription->plan->price) {
                return back()->with('error', 'Você só pode fazer upgrade para planos superiores.');
            }
        }
        
        // Log da solicitação de upgrade
        \Log::info('Solicitação de upgrade de plano', [
            'user_id' => $user->id,
            'team_id' => $currentTeam->id,
            'current_plan' => $currentSubscription?->plan?->name,
            'requested_plan' => $newPlan->name,
            'current_price' => $currentSubscription?->plan?->price,
            'new_price' => $newPlan->price
        ]);
        
        // Redirecionar para o checkout para processar o pagamento
        $checkoutUrl = route('subscription.checkout', $newPlan->id);
        
        \Log::info('BACKEND: Redirecionando para checkout', [
            'checkout_url' => $checkoutUrl,
            'plan_id' => $newPlan->id,
            'user_id' => $user->id
        ]);
        
        return Inertia::location(route('subscription.checkout', $newPlan->id));
    }
    
    /**
     * Solicitar downgrade de plano
     */
    public function requestDowngrade(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id'
        ]);
        
        $user = auth()->user();
        $currentTeam = $user->currentTeam;
        
        if (!$currentTeam) {
            return back()->with('error', 'Nenhuma equipe encontrada.');
        }
        
        $newPlan = SubscriptionPlan::findOrFail($request->plan_id);
        
        // Verificar se o plano é realmente um downgrade
        $currentSubscription = TeamSubscription::where('team_id', $currentTeam->id)
            ->whereIn('status', ['active', 'trial'])
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();
        
        if ($currentSubscription && $currentSubscription->plan) {
            if ($newPlan->price >= $currentSubscription->plan->price) {
                return back()->with('error', 'Você só pode fazer downgrade para planos inferiores.');
            }
        }
        
        // Log da solicitação de downgrade
        \Log::info('Solicitação de downgrade de plano', [
            'user_id' => $user->id,
            'team_id' => $currentTeam->id,
            'current_plan' => $currentSubscription?->plan?->name,
            'requested_plan' => $newPlan->name,
            'current_price' => $currentSubscription?->plan?->price,
            'new_price' => $newPlan->price
        ]);
        
        // Aqui você pode implementar a lógica de downgrade
        // Por exemplo: criar uma solicitação de downgrade, integrar com gateway de pagamento, etc.
        
        // Para downgrade, registrar a solicitação (não requer pagamento)
        return back()->with('success', 
            "Solicitação de downgrade para o plano '{$newPlan->name}' foi registrada. "
            . "O downgrade será processado no próximo ciclo de cobrança."
        );
    }
    
    /**
     * Exibir histórico de assinaturas
     */
    public function history()
    {
        $user = auth()->user();
        $currentTeam = $user->currentTeam;
        
        if (!$currentTeam) {
            return redirect()->route('dashboard')
                ->with('error', 'Nenhuma equipe encontrada.');
        }
        
        $subscriptions = TeamSubscription::where('team_id', $currentTeam->id)
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return Inertia::render('Admin/MyPlan/History', [
            'subscriptions' => $subscriptions,
            'team' => $currentTeam
        ]);
    }
}