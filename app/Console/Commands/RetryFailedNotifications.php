<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RetryFailedNotifications extends Command
{
    protected $signature = 'notifications:retry-failed 
                            {--id= : Retry specific failed job by ID}
                            {--all : Retry all failed notification jobs}
                            {--clean : Clean old failed jobs (older than 30 days)}';

    protected $description = 'Retry failed notification queue jobs or clean old failures';

    public function handle()
    {
        $jobId = $this->option('id');
        $all = $this->option('all');
        $clean = $this->option('clean');

        if ($clean) {
            return $this->cleanOldFailures();
        }

        if ($jobId) {
            return $this->retrySpecificJob($jobId);
        }

        if ($all) {
            return $this->retryAllNotificationJobs();
        }

        $this->error('❌ Por favor, especifique --id=X, --all ou --clean');
        return 1;
    }

    private function retrySpecificJob(string $jobId): int
    {
        $this->info("🔄 Tentando reprocessar job ID: {$jobId}");

        $exitCode = Artisan::call('queue:retry', ['id' => [$jobId]]);

        if ($exitCode === 0) {
            $this->info("✅ Job {$jobId} reenfileirado com sucesso");
            
            Log::info('Job falhado reprocessado manualmente', [
                'job_id' => $jobId,
                'command' => 'notifications:retry-failed'
            ]);
            
            return 0;
        }

        $this->error("❌ Erro ao reprocessar job {$jobId}");
        return 1;
    }

    private function retryAllNotificationJobs(): int
    {
        $failedJobs = DB::table('failed_jobs')
            ->where(function($query) {
                $query->where('payload', 'like', '%SendNotificationMessage%')
                      ->orWhere('payload', 'like', '%DispatchNotificationBatch%');
            })
            ->get();

        if ($failedJobs->isEmpty()) {
            $this->info('✅ Nenhum job de notificação falhado encontrado');
            return 0;
        }

        $this->info("📋 Encontrados {$failedJobs->count()} jobs falhados de notificação");

        $confirm = $this->confirm("Deseja realmente reprocessar {$failedJobs->count()} jobs?");

        if (!$confirm) {
            $this->warn('⚠️  Operação cancelada');
            return 0;
        }

        $reprocessed = 0;
        $errors = 0;

        foreach ($failedJobs as $job) {
            try {
                Artisan::call('queue:retry', ['id' => [$job->uuid]]);
                $reprocessed++;
                $this->line("✅ Job {$job->uuid} reenfileirado");
            } catch (\Exception $e) {
                $errors++;
                $this->error("❌ Erro ao reprocessar {$job->uuid}: {$e->getMessage()}");
            }
        }

        $this->info("📊 Resumo:");
        $this->info("   Reprocessados: {$reprocessed}");
        
        if ($errors > 0) {
            $this->error("   Erros: {$errors}");
        }

        Log::info('Jobs de notificação falhados reprocessados em lote', [
            'total' => $failedJobs->count(),
            'reprocessed' => $reprocessed,
            'errors' => $errors
        ]);

        return 0;
    }

    private function cleanOldFailures(): int
    {
        $this->info('🧹 Limpando jobs falhados antigos (> 30 dias)...');

        $cutoffDate = now()->subDays(30);

        $deleted = DB::table('failed_jobs')
            ->where('failed_at', '<', $cutoffDate)
            ->delete();

        $this->info("✅ {$deleted} jobs antigos removidos");

        Log::info('Jobs falhados antigos limpos', [
            'deleted' => $deleted,
            'cutoff_date' => $cutoffDate->toDateTimeString()
        ]);

        return 0;
    }
}
