<?php

namespace App\Console\Commands;

use App\Jobs\ExpireExpiredPixPayments;
use Illuminate\Console\Command;

class ExpirePixPayments extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'payments:expire-pix 
                           {--force : Forçar execução mesmo sem PIX expirados}';

    /**
     * The console command description.
     */
    protected $description = 'Expira pagamentos PIX pendentes que já passaram do tempo limite';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Verificando PIX expirados...');

        // Verificar quantos PIX expirados existem
        $expiredCount = \App\Models\Payment::query()
            ->where('payment_method', 'pix')
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->whereNotNull('expires_at')
            ->count();

        if ($expiredCount === 0 && !$this->option('force')) {
            $this->info('✅ Nenhum PIX expirado encontrado.');
            return self::SUCCESS;
        }

        if ($expiredCount > 0) {
            $this->warn("⚠️  Encontrados {$expiredCount} PIX expirados.");
        }

        // Executar o job
        $this->info('🚀 Executando job de expiração...');
        
        try {
            ExpireExpiredPixPayments::dispatchSync();
            $this->info('✅ Job de expiração executado com sucesso!');
            
            // Verificar quantos foram processados
            $remainingExpired = \App\Models\Payment::query()
                ->where('payment_method', 'pix')
                ->where('status', 'pending')
                ->where('expires_at', '<', now())
                ->whereNotNull('expires_at')
                ->count();
                
            if ($remainingExpired === 0) {
                $this->info('✅ Todos os PIX expirados foram processados!');
            } else {
                $this->warn("⚠️  Ainda restam {$remainingExpired} PIX expirados não processados.");
            }
            
            $this->info('📋 Verifique os logs para detalhes do processamento.');
        } catch (\Exception $e) {
            $this->error('❌ Erro ao executar job: ' . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}