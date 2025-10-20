<?php

namespace App\Services\Refactored;

use App\Models\Sale;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SaleReceivablesService
{
    /**
     * Cria contas a receber automaticamente a partir de uma venda
     *
     * @param Sale $sale A venda criada
     * @param array $requestData Dados da requisição original (incluindo installments se houver)
     * @return array Retorna array com as transações criadas
     */
    public function createReceivablesFromSale(Sale $sale, array $requestData): array
    {
        $createdTransactions = [];

        try {
            // Verificar se a venda tem cliente
            if (!$sale->customer_id) {
                Log::warning("Venda {$sale->id} criada sem cliente - não será gerado conta a receber");
                return [];
            }

            // Determinar o tipo de venda e criar as contas a receber apropriadas
            if ($this->isInstallmentSale($requestData)) {
                // Venda parcelada - criar múltiplas contas a receber
                $createdTransactions = $this->createInstallmentReceivables($sale, $requestData);
            } else {
                // Venda simples (à vista ou a prazo)
                $createdTransactions = [$this->createSingleReceivable($sale, $requestData)];
            }

            Log::info("Contas a receber criadas para venda {$sale->id}", [
                'sale_id' => $sale->id,
                'transactions_count' => count($createdTransactions),
                'transaction_ids' => array_column($createdTransactions, 'id')
            ]);

            return $createdTransactions;

        } catch (\Exception $e) {
            Log::error("Erro ao criar contas a receber para venda {$sale->id}", [
                'sale_id' => $sale->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Verifica se é uma venda parcelada
     */
    private function isInstallmentSale(array $requestData): bool
    {
        return $requestData['payment_method'] === 'installment' 
            && isset($requestData['installments']) 
            && $requestData['installments'] > 1;
    }

    /**
     * Cria uma única conta a receber (venda à vista ou a prazo)
     */
    private function createSingleReceivable(Sale $sale, array $requestData): FinancialTransaction
    {
        $isPaidAtSale = $this->isPaidAtSale($requestData);
        
        // Calcular due_date: se "a prazo", usar sale_date + days_until_due
        $dueDate = $sale->due_date ?? $sale->sale_date;
        if ($requestData['payment_method'] === 'credit' && isset($requestData['days_until_due'])) {
            $dueDate = Carbon::parse($sale->sale_date)->addDays($requestData['days_until_due'])->toDateString();
        }
        
        $transaction = FinancialTransaction::create([
            'team_id' => $sale->team_id,
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'type' => 'receivable',
            'amount' => $sale->total,
            'due_date' => $dueDate,
            'description' => $this->generateDescription($sale),
            'payment_method' => $sale->payment_method,
            'status' => $isPaidAtSale ? 'paid' : 'pending',
            'paid_at' => $isPaidAtSale ? Carbon::now() : null,
            'notes' => "Gerado automaticamente pela venda {$sale->sale_number}",
            'reference_number' => $sale->sale_number,
        ]);

        // Se foi paga à vista, marcar a venda como concluída
        if ($isPaidAtSale) {
            $sale->update(['status' => 'completed']);
        }

        return $transaction;
    }

    /**
     * Cria múltiplas contas a receber (venda parcelada)
     */
    private function createInstallmentReceivables(Sale $sale, array $requestData): array
    {
        $installments = (int) $requestData['installments'];
        $installmentAmount = round($sale->total / $installments, 2);
        
        // Ajustar última parcela para cobrir diferenças de arredondamento
        $totalInstallments = $installmentAmount * $installments;
        $difference = round($sale->total - $totalInstallments, 2);
        
        $transactions = [];
        $baseDate = $sale->due_date ?? $sale->sale_date;
        
        // Usar ciclo customizado ou padrão de 30 dias
        $cycleDays = isset($requestData['installment_cycle_days']) ? (int) $requestData['installment_cycle_days'] : 30;

        for ($i = 1; $i <= $installments; $i++) {
            $isLastInstallment = ($i === $installments);
            $amount = $isLastInstallment ? ($installmentAmount + $difference) : $installmentAmount;
            
            // Calcular data de vencimento usando ciclo de dias customizado
            // Primeira parcela na data base, demais somando ciclo_dias * (parcela - 1)
            $daysToAdd = $cycleDays * ($i - 1);
            $dueDate = Carbon::parse($baseDate)->addDays($daysToAdd);

            $transaction = FinancialTransaction::create([
                'team_id' => $sale->team_id,
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'type' => 'receivable',
                'amount' => $amount,
                'due_date' => $dueDate->toDateString(),
                'description' => $this->generateDescription($sale, $i, $installments),
                'payment_method' => $sale->payment_method,
                'status' => 'pending',
                'installment_number' => $i,
                'installments' => $installments,
                'notes' => "Parcela {$i}/{$installments} da venda {$sale->sale_number}",
                'reference_number' => $sale->sale_number,
            ]);

            $transactions[] = $transaction;
        }

        return $transactions;
    }

    /**
     * Verifica se a venda foi paga no ato (à vista)
     */
    private function isPaidAtSale(array $requestData): bool
    {
        $cashMethods = ['cash', 'pix', 'card'];
        return in_array($requestData['payment_method'], $cashMethods);
    }

    /**
     * Gera descrição para a transação financeira
     */
    private function generateDescription(Sale $sale, ?int $installmentNumber = null, ?int $totalInstallments = null): string
    {
        $customerName = $sale->customer->name ?? 'Cliente';
        
        if ($installmentNumber && $totalInstallments) {
            return "Parcela {$installmentNumber}/{$totalInstallments} - Venda {$sale->sale_number} - {$customerName}";
        }
        
        return "Venda {$sale->sale_number} - {$customerName}";
    }

    /**
     * Atualiza contas a receber quando uma venda é editada
     */
    public function updateReceivablesFromSale(Sale $sale, array $requestData): void
    {
        // Buscar transações pagas e pendentes
        $paidTransactions = $sale->financialTransactions()
            ->where('status', 'paid')
            ->orderBy('installment_number')
            ->get();
        
        $paidCount = $paidTransactions->count();
        $paidAmount = $paidTransactions->sum('amount');

        // Se houver parcelas pagas, validar se a edição é possível
        if ($paidCount > 0) {
            // Verificar se está tentando mudar para um tipo incompatível
            $isInstallment = $this->isInstallmentSale($requestData);
            $wasInstallment = $paidTransactions->where('installment_number', '>', 0)->count() > 0;

            if ($wasInstallment && !$isInstallment) {
                throw new \Exception('Não é possível converter uma venda parcelada com parcelas pagas em venda simples. Estorne as parcelas pagas primeiro.');
            }

            if ($isInstallment) {
                $newInstallments = (int) $requestData['installments'];
                
                // Validar se o número de parcelas é suficiente
                if ($newInstallments < $paidCount) {
                    throw new \Exception("Não é possível reduzir para {$newInstallments} parcelas pois já existem {$paidCount} parcelas pagas.");
                }

                // Calcular valor restante e parcelas restantes
                $remainingAmount = $sale->total - $paidAmount;
                $remainingInstallments = $newInstallments - $paidCount;

                // Validar se o total da venda cobre o valor já pago
                if ($remainingAmount < 0) {
                    throw new \Exception("Não é possível reduzir o valor total para R$ " . number_format($sale->total, 2, ',', '.') . " pois já foram pagas R$ " . number_format($paidAmount, 2, ',', '.') . ". O total deve ser maior ou igual ao valor já pago.");
                }

                // Validar se há parcelas suficientes para o saldo restante
                if ($remainingInstallments <= 0 && $remainingAmount > 0) {
                    throw new \Exception("Não é possível reduzir para {$newInstallments} parcelas pois já existem {$paidCount} parcelas pagas e ainda há saldo de R$ " . number_format($remainingAmount, 2, ',', '.') . " a receber. Aumente o número de parcelas.");
                }

                // Validar se está tentando criar parcelas com valor zero
                if ($remainingInstallments > 0 && $remainingAmount == 0) {
                    throw new \Exception("Não é possível criar {$remainingInstallments} parcelas adicionais pois o valor total da venda já foi totalmente pago. Reduza o número de parcelas para {$paidCount}.");
                }

                // Deletar apenas parcelas pendentes
                $sale->financialTransactions()
                    ->where('status', 'pending')
                    ->delete();

                // Se ainda há saldo e parcelas a criar
                if ($remainingInstallments > 0 && $remainingAmount > 0) {
                    $this->createRemainingInstallments($sale, $paidCount, $remainingInstallments, $remainingAmount, $requestData);
                }

                return;
            }
        }

        // Se não tem parcelas pagas, pode atualizar normalmente
        if ($paidCount === 0) {
            $sale->financialTransactions()
                ->where('status', 'pending')
                ->delete();

            $this->createReceivablesFromSale($sale, $requestData);
        } else {
            // Se tem parcelas pagas mas não é parcelamento, impedir edição
            throw new \Exception('Não é possível alterar uma venda que já possui pagamento confirmado. Para fazer alterações, primeiro estorne o pagamento.');
        }
    }

    /**
     * Cria parcelas restantes após parcelas já pagas
     */
    private function createRemainingInstallments(Sale $sale, int $paidCount, int $remainingInstallments, float $remainingAmount, array $requestData): void
    {
        $installmentAmount = round($remainingAmount / $remainingInstallments, 2);
        
        // Ajustar última parcela para cobrir diferenças de arredondamento
        $totalInstallments = $installmentAmount * $remainingInstallments;
        $difference = round($remainingAmount - $totalInstallments, 2);
        
        $baseDate = $sale->due_date ?? $sale->sale_date;
        $totalInstallmentsCount = (int) $requestData['installments'];
        
        // Usar ciclo customizado ou padrão de 30 dias
        $cycleDays = isset($requestData['installment_cycle_days']) ? (int) $requestData['installment_cycle_days'] : 30;

        for ($i = 1; $i <= $remainingInstallments; $i++) {
            $installmentNumber = $paidCount + $i;
            $isLastInstallment = ($i === $remainingInstallments);
            $amount = $isLastInstallment ? ($installmentAmount + $difference) : $installmentAmount;
            
            // Calcular data de vencimento usando ciclo de dias customizado
            $daysToAdd = $cycleDays * ($installmentNumber - 1);
            $dueDate = Carbon::parse($baseDate)->addDays($daysToAdd);

            FinancialTransaction::create([
                'team_id' => $sale->team_id,
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'type' => 'receivable',
                'amount' => $amount,
                'due_date' => $dueDate->toDateString(),
                'description' => $this->generateDescription($sale, $installmentNumber, $totalInstallmentsCount),
                'payment_method' => $sale->payment_method,
                'status' => 'pending',
                'installment_number' => $installmentNumber,
                'installments' => $totalInstallmentsCount,
                'notes' => "Parcela {$installmentNumber}/{$totalInstallmentsCount} da venda {$sale->sale_number}",
                'reference_number' => $sale->sale_number,
            ]);
        }

        Log::info("Parcelas restantes criadas para venda {$sale->id}", [
            'paid_count' => $paidCount,
            'remaining_count' => $remainingInstallments,
            'remaining_amount' => $remainingAmount
        ]);
    }

    /**
     * Remove contas a receber quando uma venda é excluída
     */
    public function deleteReceivablesFromSale(Sale $sale): void
    {
        // Verificar se há transações pagas
        $paidTransactions = $sale->financialTransactions()
            ->where('status', 'paid')
            ->count();

        if ($paidTransactions > 0) {
            throw new \Exception('Não é possível excluir uma venda com contas a receber já pagas. Cancele as transações primeiro.');
        }

        // Excluir contas a receber pendentes (cascade já faz isso, mas deixamos explícito)
        $sale->financialTransactions()
            ->where('status', 'pending')
            ->delete();

        Log::info("Contas a receber removidas da venda {$sale->id}");
    }
}
