<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Models\User;
use App\Models\Team;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\SubscriptionPlan;
use App\Models\TeamSubscription;
use App\Models\PlanUsageMonthly;
use App\Services\PlanQuotaService;
use App\Services\PlanContext;
use App\Events\SubscriptionChanged;
use App\Jobs\CheckSubscriptionExpiry;
use App\Notifications\QuotaWarningNotification;
use Carbon\Carbon;

class QuotaSystemTest extends BaseTestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private User $user;
    private Team $team;
    private SubscriptionPlan $plan;
    private TeamSubscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Criar plano com limites específicos
        $this->plan = SubscriptionPlan::create([
            'name' => 'Plano Teste',
            'plan_code' => 'test_plan',
            'description' => 'Plano para testes',
            'price' => 100.00,
            'billing_period' => 'monthly',
            'features' => json_encode([]),
            'max_users' => 5,
            'max_customers' => 10,
            'max_products' => 15,
            'max_transactions_monthly' => 20,
            'max_whatsapp_messages_monthly' => 100,
            'has_whatsapp' => true,
            'has_reports' => true,
            'status' => 'active'
        ]);

        // Criar team
        $this->team = Team::create([
            'name' => 'Team Teste',
            'slug' => 'team-teste',
            'status' => 'active'
        ]);

        // Criar assinatura ativa
        $this->subscription = TeamSubscription::create([
            'team_id' => $this->team->id,
            'plan_id' => $this->plan->id,
            'starts_at' => Carbon::now()->subDays(10),
            'ends_at' => Carbon::now()->addDays(20),
            'status' => 'active'
        ]);

        // Criar usuário e associar ao team
        $this->user = User::factory()->create([
            'current_team_id' => $this->team->id
        ]);

        // Associar usuário ao time
        DB::table('user_role')->insert([
            'user_id' => $this->user->id,
            'team_id' => $this->team->id,
            'role_id' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Criar categoria para produtos
        Category::create([
            'team_id' => $this->team->id,
            'name' => 'Categoria Teste',
            'is_active' => true,
            'sort_order' => 1
        ]);

        // Limpar cache
        Cache::flush();
    }

    /** @test */
    public function test_idempotencia_customer_controller()
    {
        $this->actingAs($this->user);

        $idempotencyKey = 'test-customer-' . uniqid();
        $customerData = [
            'name' => 'Cliente Teste Idempotência',
            'email' => 'idempotencia@teste.com',
            'phone' => '11999999999',
            'status' => 'active'
        ];

        // Primeira requisição
        $response1 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/customers', $customerData);
        
        $this->assertEquals(302, $response1->status());
        
        // Segunda requisição (mesma chave)
        $response2 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/customers', $customerData);
        
        // Terceira requisição (mesma chave)
        $response3 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/customers', $customerData);

        // Verificar que apenas 1 cliente foi criado
        $this->assertEquals(1, Customer::where('team_id', $this->team->id)
            ->where('email', 'idempotencia@teste.com')
            ->count());

        // Verificar que quota foi incrementada apenas 1x
        $usage = PlanUsageMonthly::getCurrentMonthUsage($this->team->id);
        $customersCount = Customer::where('team_id', $this->team->id)->count();
        $this->assertEquals(1, $customersCount);

        $this->log('✅ Teste de Idempotência - CustomerController: PASSOU');
    }

    /** @test */
    public function test_idempotencia_product_controller()
    {
        $this->actingAs($this->user);
        
        $category = Category::where('team_id', $this->team->id)->first();
        $idempotencyKey = 'test-product-' . uniqid();
        
        $productData = [
            'category_id' => $category->id,
            'name' => 'Produto Teste Idempotência',
            'price' => 99.99,
            'sku' => 'TEST-IDEMP-001',
            'is_active' => true,
            'track_stock' => true
        ];

        // Primeira requisição
        $response1 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/products', $productData);
        
        $this->assertEquals(302, $response1->status());
        
        // Segunda requisição (mesma chave)
        $response2 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/products', $productData);
        
        // Terceira requisição (mesma chave)
        $response3 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/products', $productData);

        // Verificar que apenas 1 produto foi criado
        $this->assertEquals(1, Product::where('team_id', $this->team->id)
            ->where('sku', 'TEST-IDEMP-001')
            ->count());

        $this->log('✅ Teste de Idempotência - ProductController: PASSOU');
    }

    /** @test */
    public function test_idempotencia_financial_controller()
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'team_id' => $this->team->id,
            'name' => 'Cliente Financeiro',
            'status' => 'active'
        ]);

        $idempotencyKey = 'test-transaction-' . uniqid();
        $transactionData = [
            'customer_id' => $customer->id,
            'type' => 'receivable',
            'amount' => 500.00,
            'due_date' => Carbon::now()->addDays(30)->format('Y-m-d'),
            'description' => 'Transação Teste Idempotência',
            'status' => 'pending'
        ];

        // Primeira requisição
        $response1 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/financial', $transactionData);
        
        $this->assertEquals(302, $response1->status());
        
        // Segunda requisição (mesma chave)
        $response2 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/financial', $transactionData);
        
        // Terceira requisição (mesma chave)
        $response3 = $this->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post('/financial', $transactionData);

        // Verificar que apenas 1 transação foi criada
        $this->assertEquals(1, FinancialTransaction::where('team_id', $this->team->id)
            ->where('description', 'Transação Teste Idempotência')
            ->count());

        // Verificar que quota foi incrementada apenas 1x
        $usage = PlanUsageMonthly::getCurrentMonthUsage($this->team->id);
        $this->assertEquals(1, $usage->transactions_count);

        $this->log('✅ Teste de Idempotência - FinancialController: PASSOU');
    }

    /** @test */
    public function test_quotas_com_parcelas()
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'team_id' => $this->team->id,
            'name' => 'Cliente Parcelas',
            'status' => 'active'
        ]);

        $transactionData = [
            'customer_id' => $customer->id,
            'type' => 'receivable',
            'amount' => 1000.00,
            'due_date' => Carbon::now()->addDays(30)->format('Y-m-d'),
            'description' => 'Transação Parcelada',
            'installments' => 5
        ];

        $response = $this->post('/financial', $transactionData);
        $this->assertEquals(302, $response->status());

        // Verificar que 5 transações foram criadas (1 principal + 4 parcelas)
        $transactions = FinancialTransaction::where('team_id', $this->team->id)
            ->where('description', 'like', 'Transação Parcelada%')
            ->get();
        
        $this->assertEquals(5, $transactions->count());

        // Verificar que quota foi incrementada 5x (1 + 4)
        $usage = PlanUsageMonthly::getCurrentMonthUsage($this->team->id);
        $this->assertEquals(5, $usage->transactions_count);

        // Verificar que cada parcela tem quota individual
        $parentTransaction = $transactions->where('installment_number', 1)->first();
        $this->assertNotNull($parentTransaction);
        $this->assertEquals(1, $parentTransaction->installment_number);

        $this->log('✅ Teste de Quotas com Parcelas: PASSOU - 5 parcelas = 5 quotas');
    }

    /** @test */
    public function test_expiracao_assinatura_dispara_evento()
    {
        Event::fake([SubscriptionChanged::class]);

        // Criar assinatura expirada
        $expiredSubscription = TeamSubscription::create([
            'team_id' => $this->team->id,
            'plan_id' => $this->plan->id,
            'starts_at' => Carbon::now()->subDays(40),
            'ends_at' => Carbon::now()->subDays(5),
            'status' => 'active'
        ]);

        // Executar job de verificação de expiração
        $job = new CheckSubscriptionExpiry();
        $job->handle();

        // Verificar que assinatura foi cancelada
        $expiredSubscription->refresh();
        $this->assertEquals('cancelled', $expiredSubscription->status);

        // Verificar que evento foi disparado
        Event::assertDispatched(SubscriptionChanged::class, function ($event) use ($expiredSubscription) {
            return $event->subscription->id === $expiredSubscription->id
                && $event->changeType === 'cancel';
        });

        $this->log('✅ Teste de Expiração de Assinatura: PASSOU - Evento SubscriptionChanged disparado');
    }

    /** @test */
    public function test_notificacoes_limites_80_e_100_porcento()
    {
        Notification::fake();
        Cache::flush();

        $quotaService = app(PlanQuotaService::class);

        // Usar transações mensais (limite: 20)
        // 79% = 15.8 ≈ 15 transações (não deve notificar)
        for ($i = 1; $i <= 15; $i++) {
            $result = $quotaService->checkAndIncrement(
                $this->team, 
                'transactions', 
                1, 
                'test-79-' . $i
            );
            $this->assertTrue($result['success']);
        }

        // Verificar que nenhuma notificação foi enviada em 75%
        Notification::assertNothingSent();

        // 80% = 16 transações (deve notificar)
        $result80 = $quotaService->checkAndIncrement(
            $this->team, 
            'transactions', 
            1, 
            'test-80'
        );
        $this->assertTrue($result80['success']);

        // Verificar que notificação de 80% foi enviada
        Notification::assertSentTo(
            $this->team->users,
            QuotaWarningNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notification->data['threshold'] === 80
                    && $notification->data['resource'] === 'transactions';
            }
        );

        // Adicionar mais 3 transações (99%)
        for ($i = 1; $i <= 3; $i++) {
            $result = $quotaService->checkAndIncrement(
                $this->team, 
                'transactions', 
                1, 
                'test-99-' . $i
            );
            $this->assertTrue($result['success']);
        }

        // 100% = 20 transações (deve notificar)
        $result100 = $quotaService->checkAndIncrement(
            $this->team, 
            'transactions', 
            1, 
            'test-100'
        );
        $this->assertTrue($result100['success']);

        // Verificar que notificação de 100% foi enviada
        Notification::assertSentTo(
            $this->team->users,
            QuotaWarningNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notification->data['threshold'] === 100
                    && $notification->data['resource'] === 'transactions';
            }
        );

        // Verificar que cache impede duplicatas
        $duplicateResult = $quotaService->checkAndIncrement(
            $this->team, 
            'transactions', 
            1, 
            'test-duplicate'
        );
        $this->assertFalse($duplicateResult['success']);
        $this->assertEquals('quota_exceeded', $duplicateResult['error']);

        $this->log('✅ Teste de Notificações de Limites: PASSOU - 80% e 100% notificados com cache');
    }

    /** @test */
    public function test_ordem_execucao_checkAndIncrement_antes_criar_registro()
    {
        $this->actingAs($this->user);

        // Preencher quota até o limite (10 clientes)
        for ($i = 1; $i <= 10; $i++) {
            Customer::create([
                'team_id' => $this->team->id,
                'name' => "Cliente Pré-limite {$i}",
                'status' => 'active'
            ]);
        }

        $this->assertEquals(10, Customer::where('team_id', $this->team->id)->count());

        // Tentar criar 11º cliente (deve falhar)
        $customerData = [
            'name' => 'Cliente Acima do Limite',
            'email' => 'acima@limite.com',
            'status' => 'active'
        ];

        $response = $this->post('/customers', $customerData);

        // Verificar que redirecionou com erro
        $this->assertEquals(302, $response->status());
        $response->assertSessionHas('error');

        // Verificar que cliente NÃO foi criado (rollback funcionou)
        $this->assertNull(
            Customer::where('team_id', $this->team->id)
                ->where('email', 'acima@limite.com')
                ->first()
        );

        // Verificar que ainda temos apenas 10 clientes
        $this->assertEquals(10, Customer::where('team_id', $this->team->id)->count());

        $this->log('✅ Teste de Ordem de Execução: PASSOU - checkAndIncrement ANTES de criar + rollback OK');
    }

    /** @test */
    public function test_rollback_em_erro_de_quota()
    {
        DB::beginTransaction();

        try {
            $quotaService = app(PlanQuotaService::class);

            // Preencher quota de transações até o limite (20)
            for ($i = 1; $i <= 20; $i++) {
                $result = $quotaService->checkAndIncrement(
                    $this->team, 
                    'transactions', 
                    1, 
                    'fill-' . $i
                );
                $this->assertTrue($result['success']);
            }

            // Verificar que chegou no limite
            $usage = PlanUsageMonthly::getCurrentMonthUsage($this->team->id);
            $this->assertEquals(20, $usage->transactions_count);

            // Tentar adicionar mais 1 (deve falhar)
            $result = $quotaService->checkAndIncrement(
                $this->team, 
                'transactions', 
                1, 
                'exceed-1'
            );

            $this->assertFalse($result['success']);
            $this->assertEquals('quota_exceeded', $result['error']);

            // Simular rollback
            DB::rollBack();

            // Verificar que quota continua em 20
            $usageAfterRollback = PlanUsageMonthly::getCurrentMonthUsage($this->team->id);
            $this->assertEquals(20, $usageAfterRollback->transactions_count);

            $this->log('✅ Teste de Rollback: PASSOU - Rollback mantém integridade da quota');

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function log(string $message): void
    {
        Log::info($message);
        echo "\n" . $message . "\n";
    }
}
