<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Trial Gratuito',
                'plan_code' => 'trial',
                'description' => 'Período de teste de 7 dias com funcionalidades limitadas',
                'price' => 0.00,
                'billing_period' => 'monthly',
                'features' => [],
                'max_users' => 2,
                'max_customers' => 50,
                'max_products' => 20,
                'max_transactions_monthly' => 50,
                'max_whatsapp_messages_monthly' => 100,
                'has_whatsapp' => true,
                'has_reports' => false,
                'status' => 'active',
            ],
            [
                'name' => 'Básico',
                'plan_code' => 'basic',
                'description' => 'Ideal para pequenos negócios iniciando a gestão de cobranças',
                'price' => 49.00,
                'billing_period' => 'monthly',
                'features' => [],
                'max_users' => 3,
                'max_customers' => 200,
                'max_products' => 50,
                'max_transactions_monthly' => 200,
                'max_whatsapp_messages_monthly' => 500,
                'has_whatsapp' => true,
                'has_reports' => true,
                'status' => 'active',
            ],
            [
                'name' => 'Profissional',
                'plan_code' => 'professional',
                'description' => 'Para empresas em crescimento com maior volume de operações',
                'price' => 99.00,
                'billing_period' => 'monthly',
                'features' => [],
                'max_users' => 10,
                'max_customers' => 1000,
                'max_products' => 200,
                'max_transactions_monthly' => 1000,
                'max_whatsapp_messages_monthly' => 2000,
                'has_whatsapp' => true,
                'has_reports' => true,
                'status' => 'active',
            ],
            [
                'name' => 'Empresarial',
                'plan_code' => 'enterprise',
                'description' => 'Solução completa para empresas com alto volume de cobranças',
                'price' => 199.00,
                'billing_period' => 'monthly',
                'features' => [],
                'max_users' => null,
                'max_customers' => null,
                'max_products' => null,
                'max_transactions_monthly' => null,
                'max_whatsapp_messages_monthly' => 10000,
                'has_whatsapp' => true,
                'has_reports' => true,
                'status' => 'active',
            ],
        ];

        foreach ($plans as $planData) {
            SubscriptionPlan::updateOrCreate(
                ['plan_code' => $planData['plan_code']],
                $planData
            );

            Log::info('SubscriptionPlanSeeder: Plano criado/atualizado', [
                'plan_name' => $planData['name'],
                'plan_code' => $planData['plan_code'],
            ]);
        }
    }
}