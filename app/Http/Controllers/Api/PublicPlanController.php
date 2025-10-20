<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class PublicPlanController extends Controller
{
    /**
     * Lista planos de assinatura públicos
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            // Tentar buscar do cache primeiro
            $plans = Cache::remember('plans_public', 600, function () { // 600 seconds = 10 minutes
                /** @var \Illuminate\Database\Eloquent\Collection $plans */
                return SubscriptionPlan::query()->where('status', 'active')
                    ->orderBy('price', 'asc')
                    ->get()
                    ->map(function ($plan) {
                        return [
                            'id' => $plan->id,
                            'name' => $plan->name,
                            'description' => $plan->description,
                            'formatted_price' => $plan->formatted_price,
                            'billing_period_text' => $plan->billing_period_text,
                            'features' => $plan->features,
                            'price' => (float) $plan->price, // Valor numérico
                        ];
                    });
            });

            // Verificar se existem planos ativos
            if ($plans->isEmpty()) {
                return Response::json([
                    'success' => true,
                    'message' => 'Nenhum plano ativo encontrado',
                    'data' => []
                ], 200);
            }

            return Response::json([
                'success' => true,
                'data' => $plans,
                'meta' => [
                    'total' => $plans->count(),
                    'cached' => true
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('PublicPlanController: Erro ao buscar planos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return Response::json([
                'success' => false,
                'message' => 'Erro interno ao buscar planos'
            ], 500);
        }
    }
}