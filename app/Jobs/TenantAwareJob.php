<?php

namespace App\Jobs;

use App\Jobs\Middleware\SetTenantContextForQueue;
use App\Services\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Base Job que automaticamente captura e restaura o contexto de tenant.
 * 
 * Todos os jobs que acessam dados multi-tenant devem estender esta classe
 * ao invés de implementar ShouldQueue diretamente.
 * 
 * Exemplo:
 * 
 * class ProcessSupportTickets extends TenantAwareJob
 * {
 *     public function __construct(public int $ticketId)
 *     {
 *         parent::__construct(); // Captura contexto automaticamente
 *     }
 * 
 *     public function handle(): void
 *     {
 *         // TenantContext estará disponível automaticamente
 *         $ticket = SupportTicket::find($this->ticketId);
 *     }
 * }
 */
abstract class TenantAwareJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $tenantContext = [];

    public function __construct()
    {
        $this->tenantContext = TenantContext::toArray();
    }

    public function middleware(): array
    {
        return [new SetTenantContextForQueue($this->tenantContext)];
    }
}
