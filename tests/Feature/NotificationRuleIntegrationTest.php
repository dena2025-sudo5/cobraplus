<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\NotificationRule;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class NotificationRuleIntegrationTest extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Test that replaceVariables works correctly in full integration with real models.
     */
    public function test_replace_variables_integration_with_overdue_transaction(): void
    {
        // Criar usuário e team
        $user = User::factory()->create();
        $team = Team::factory()->create();
        $user->teams()->attach($team);

        // Criar customer
        $customer = Customer::create([
            'name' => 'João Silva',
            'phone' => '11999999999',
            'email' => 'joao@test.com',
            'team_id' => $team->id
        ]);

        // Criar produto
        $product = Product::create([
            'name' => 'Produto Teste',
            'description' => 'Produto para teste',
            'price' => 150.50,
            'team_id' => $team->id
        ]);

        // Criar transação vencida há 3 dias
        $dueDate = Carbon::now()->subDays(3);
        $transaction = FinancialTransaction::create([
            'customer_id' => $customer->id,
            'team_id' => $team->id,
            'product_id' => $product->id,
            'amount' => 150.50,
            'due_date' => $dueDate,
            'description' => 'Mensalidade Teste',
            'status' => 'pending'
        ]);

        // Criar regra de notificação real
        $rule = NotificationRule::create([
            'team_id' => $team->id,
            'name' => 'Teste Cobrança Atraso',
            'trigger_type' => 'after_due',
            'days_offset' => 3,
            'frequency' => 'once',
            'message_template' => 'Olá {{nome}}! Sua fatura de {{valor}} referente a {{produto}} venceu há {{dias_atraso}} dias em {{vencimento}}. Entre em contato com {{empresa}} pelo {{telefone}}.',
            'is_active' => true,
            'template_category' => 'cobranca_apos',
            'template_description' => 'Mensagem de cobrança para faturas vencidas'
        ]);

        // TESTE REAL: chamar o método replaceVariables do modelo real
        $message = $rule->replaceVariables($customer, $transaction);

        // Validar que todas as variáveis foram substituídas corretamente
        $this->assertStringContainsString('Olá João Silva!', $message);
        $this->assertStringContainsString('R$ 150,50', $message);
        $this->assertStringContainsString('Produto Teste', $message);
        $this->assertStringContainsString('3 dias', $message); // CRÍTICO: deve mostrar 3, não 0!
        $this->assertStringContainsString($dueDate->format('d/m/Y'), $message);
        $this->assertStringContainsString('11999999999', $message);

        // Verificar que não há placeholders não substituídos
        $this->assertStringNotContainsString('{{', $message);
        $this->assertStringNotContainsString('}}', $message);

        // Validar que a mensagem está completamente formada
        $this->assertStringContainsString('venceu há 3 dias em', $message);
    }

    /**
     * Test edge case: future transaction should have 0 overdue days.
     */
    public function test_replace_variables_integration_with_future_transaction(): void
    {
        // Criar usuário e team
        $user = User::factory()->create();
        $team = Team::factory()->create();
        $user->teams()->attach($team);

        // Criar customer
        $customer = Customer::create([
            'name' => 'Maria Silva',
            'phone' => '11888888888',
            'email' => 'maria@test.com',
            'team_id' => $team->id
        ]);

        // Criar produto
        $product = Product::create([
            'name' => 'Produto Futuro',
            'description' => 'Produto futuro',
            'price' => 200.00,
            'team_id' => $team->id
        ]);

        // Criar transação futura (5 dias no futuro)
        $dueDate = Carbon::now()->addDays(5);
        $transaction = FinancialTransaction::create([
            'customer_id' => $customer->id,
            'team_id' => $team->id,
            'product_id' => $product->id,
            'amount' => 200.00,
            'due_date' => $dueDate,
            'description' => 'Mensalidade Futura',
            'status' => 'pending'
        ]);

        // Criar regra de notificação real
        $rule = NotificationRule::create([
            'team_id' => $team->id,
            'name' => 'Teste Cobrança Prévia',
            'trigger_type' => 'before_due',
            'days_offset' => 5,
            'frequency' => 'once',
            'message_template' => 'Olá {{nome}}! Sua fatura de {{valor}} vence em {{vencimento}}. Dias de atraso: {{dias_atraso}}.',
            'is_active' => true,
            'template_category' => 'cobranca_antes',
            'template_description' => 'Lembrete de vencimento'
        ]);

        // TESTE REAL: chamar o método replaceVariables do modelo real
        $message = $rule->replaceVariables($customer, $transaction);

        // Validar que transações futuras mostram 0 dias de atraso
        $this->assertStringContainsString('Olá Maria Silva!', $message);
        $this->assertStringContainsString('R$ 200,00', $message);
        $this->assertStringContainsString('Dias de atraso: 0', $message);
        $this->assertStringContainsString($dueDate->format('d/m/Y'), $message);

        // Verificar que não há placeholders não substituídos
        $this->assertStringNotContainsString('{{', $message);
        $this->assertStringNotContainsString('}}', $message);
    }

    /**
     * Test that the system handles templates with all available variable types.
     */
    public function test_all_template_variables_are_replaced(): void
    {
        // Criar setup completo
        $user = User::factory()->create();
        $team = Team::factory()->create(['name' => 'Empresa Completa']);
        $user->teams()->attach($team);

        $customer = Customer::create([
            'name' => 'Cliente Completo',
            'phone' => '11777777777',
            'email' => 'completo@test.com',
            'team_id' => $team->id
        ]);

        $product = Product::create([
            'name' => 'Produto Completo',
            'description' => 'Produto completo',
            'price' => 300.00,
            'team_id' => $team->id
        ]);

        $dueDate = Carbon::now()->subDays(7);
        $transaction = FinancialTransaction::create([
            'customer_id' => $customer->id,
            'team_id' => $team->id,
            'product_id' => $product->id,
            'amount' => 300.00,
            'due_date' => $dueDate,
            'description' => 'Fatura Completa',
            'status' => 'pending'
        ]);

        // Template que usa TODAS as variáveis disponíveis
        $rule = NotificationRule::create([
            'team_id' => $team->id,
            'name' => 'Teste Completo',
            'trigger_type' => 'after_due',
            'days_offset' => 7,
            'frequency' => 'once',
            'message_template' => 'Cliente: {{nome}}, Telefone: {{telefone}}, Empresa: {{empresa}}, Produto: {{produto}}, Valor: {{valor}}, Vencimento: {{vencimento}}, Atraso: {{dias_atraso}} dias.',
            'is_active' => true
        ]);

        // TESTE REAL: verificar TODAS as variáveis
        $message = $rule->replaceVariables($customer, $transaction);

        // Validar cada variável individualmente
        $this->assertStringContainsString('Cliente: Cliente Completo', $message);
        $this->assertStringContainsString('Telefone: 11777777777', $message);
        $this->assertStringContainsString('Empresa: Empresa Completa', $message);
        $this->assertStringContainsString('Produto: Produto Completo', $message);
        $this->assertStringContainsString('Valor: R$ 300,00', $message);
        $this->assertStringContainsString('Vencimento: ' . $dueDate->format('d/m/Y'), $message);
        $this->assertStringContainsString('Atraso: 7 dias', $message); // CRÍTICO: deve ser 7, confirmando bug fix

        // Garantir que nenhuma variável ficou sem substituição
        $this->assertStringNotContainsString('{{', $message);
        $this->assertStringNotContainsString('}}', $message);
    }
}