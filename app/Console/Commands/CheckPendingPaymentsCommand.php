<?php

namespace App\Console\Commands;

use App\Jobs\CheckPendingPayments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckPendingPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:check-pending
                            {--force : Force execution even if disabled}
                            {--sync : Execute synchronously instead of dispatching job}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica o status de pagamentos pendentes no Mercado Pago';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Iniciando verificação de pagamentos pendentes...');
        
        try {
            if ($this->option('sync')) {
                // Executa de forma síncrona
                $this->info('Executando verificação de forma síncrona...');
                $job = new CheckPendingPayments();
                $job->handle();
                $this->info('Verificação concluída com sucesso!');
            } else {
                // Despacha o job para a fila
                $this->info('Despachando job para a fila...');
                CheckPendingPayments::dispatch()->onQueue('payments');
                $this->info('Job despachado com sucesso!');
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Erro ao executar verificação: ' . $e->getMessage());
            Log::error('CheckPendingPaymentsCommand: Erro na execução', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return self::FAILURE;
        }
    }
}