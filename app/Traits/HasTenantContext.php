<?php

namespace App\Traits;

use App\Jobs\Middleware\SetTenantContextForQueue;
use App\Services\TenantContext;

/**
 * Trait para jobs que precisam de contexto de tenant.
 * 
 * IMPORTANTE: Você DEVE chamar $this->captureTenantContext() no construtor do job
 * ANTES de serializar o job para a queue, caso contrário o contexto será perdido.
 * 
 * Exemplo de uso:
 * 
 * class MinhaJob implements ShouldQueue
 * {
 *     use HasTenantContext;
 * 
 *     public function __construct(public MyModel $model)
 *     {
 *         $this->captureTenantContext(); // OBRIGATÓRIO
 *     }
 * 
 *     public function handle(): void
 *     {
 *         // Aqui TenantContext estará disponível automaticamente
 *         $tickets = SupportTicket::all(); // Respeitará o tenant
 *     }
 * }
 */
trait HasTenantContext
{
    protected array $tenantContext = [];

    /**
     * Captura o contexto de tenant atual.
     * DEVE ser chamado no construtor do job.
     */
    protected function captureTenantContext(): void
    {
        $this->tenantContext = TenantContext::toArray();
    }

    /**
     * Middleware que restaura o contexto de tenant no worker.
     */
    public function middleware(): array
    {
        return [new SetTenantContextForQueue($this->tenantContext)];
    }
}
