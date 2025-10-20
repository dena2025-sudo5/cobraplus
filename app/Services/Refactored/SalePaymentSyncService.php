<?php

namespace App\Services\Refactored;

use App\Models\Sale;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SalePaymentSyncService
{
    /**
     * Marca uma transação como paga e sincroniza com a venda
     * 
     * @param FinancialTransaction $transaction
     * @param string|null $paymentMethod
     * @param string|null $referenceNumber
     * @param Carbon|null $paidAt
     * @return bool
     */
    public function markTransactionPaid(
        FinancialTransaction $transaction, 
        ?string $paymentMethod = null, 
        ?string $referenceNumber = null,
        ?Carbon $paidAt = null
    ): bool {
        // Prevenir loop infinito - se já está paga, retornar true
        if ($transaction->status === 'paid') {
            return true;
        }

        DB::beginTransaction();
        try {
            // Atualizar a transação
            $transaction->update([
                'status' => 'paid',
                'paid_at' => $paidAt ?? Carbon::now(),
                'payment_method' => $paymentMethod ?? $transaction->payment_method,
                'reference_number' => $referenceNumber ?? $transaction->reference_number,
            ]);

            // Se a transação está vinculada a uma venda, verificar se deve marcar a venda como completa
            if ($transaction->sale_id) {
                $this->checkAndCompleteSaleIfAllPaid($transaction->sale_id);
            }

            DB::commit();

            Log::info("Transação {$transaction->id} marcada como paga via SalePaymentSyncService", [
                'transaction_id' => $transaction->id,
                'sale_id' => $transaction->sale_id,
                'payment_method' => $paymentMethod,
            ]);

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erro ao marcar transação {$transaction->id} como paga", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Marca uma venda como paga e sincroniza todas as transações pendentes
     * 
     * @param Sale $sale
     * @param string|null $paymentMethod
     * @param string|null $referenceNumber
     * @param Carbon|null $paidAt
     * @return bool
     */
    public function markSalePaid(
        Sale $sale, 
        ?string $paymentMethod = null, 
        ?string $referenceNumber = null,
        ?Carbon $paidAt = null
    ): bool {
        // Prevenir loop infinito - se já está completed, retornar true
        if ($sale->status === 'completed') {
            return true;
        }

        DB::beginTransaction();
        try {
            $paidAtDate = $paidAt ?? Carbon::now();

            // Marcar todas as transações não pagas como pagas (pending, overdue, etc)
            $pendingTransactions = $sale->financialTransactions()
                ->where('status', '!=', 'paid')
                ->get();

            foreach ($pendingTransactions as $transaction) {
                $transaction->update([
                    'status' => 'paid',
                    'paid_at' => $paidAtDate,
                    'payment_method' => $paymentMethod ?? $transaction->payment_method,
                    'reference_number' => $referenceNumber ?? $transaction->reference_number,
                ]);
            }

            // Marcar venda como completa
            $sale->update(['status' => 'completed']);

            DB::commit();

            Log::info("Venda {$sale->id} marcada como paga via SalePaymentSyncService", [
                'sale_id' => $sale->id,
                'transactions_updated' => $pendingTransactions->count(),
                'payment_method' => $paymentMethod,
            ]);

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erro ao marcar venda {$sale->id} como paga", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Verifica se todas as transações de uma venda estão pagas e, se sim, marca a venda como completa
     * 
     * @param int $saleId
     * @return void
     */
    private function checkAndCompleteSaleIfAllPaid(int $saleId): void
    {
        $sale = Sale::find($saleId);
        
        if (!$sale) {
            return;
        }

        // Se a venda já está completed, não fazer nada
        if ($sale->status === 'completed') {
            return;
        }

        // Verificar se há transações não pagas (pending, overdue, etc)
        $hasPendingTransactions = $sale->financialTransactions()
            ->where('status', '!=', 'paid')
            ->exists();

        // Se não há transações pendentes, marcar venda como completa
        if (!$hasPendingTransactions) {
            $sale->update(['status' => 'completed']);

            Log::info("Venda {$sale->id} marcada como completa automaticamente - todas transações pagas", [
                'sale_id' => $sale->id,
            ]);
        }
    }

    /**
     * Reverte o pagamento de uma transação e atualiza a venda se necessário
     * 
     * @param FinancialTransaction $transaction
     * @return bool
     */
    public function revertTransactionPayment(FinancialTransaction $transaction): bool
    {
        if ($transaction->status !== 'paid') {
            return true;
        }

        DB::beginTransaction();
        try {
            // Reverter transação para pendente
            $transaction->update([
                'status' => 'pending',
                'paid_at' => null,
            ]);

            // Se a transação está vinculada a uma venda completed, voltar para pending
            if ($transaction->sale_id) {
                $sale = Sale::find($transaction->sale_id);
                if ($sale && $sale->status === 'completed') {
                    $sale->update(['status' => 'pending']);
                    
                    Log::info("Venda {$sale->id} revertida para pendente após cancelamento de pagamento", [
                        'sale_id' => $sale->id,
                        'transaction_id' => $transaction->id,
                    ]);
                }
            }

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erro ao reverter pagamento da transação {$transaction->id}", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
