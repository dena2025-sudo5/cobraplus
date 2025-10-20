<?php

namespace App\Jobs\Middleware;

use App\Services\TenantContext;
use Illuminate\Queue\SerializableClosure;

class SetTenantContextForQueue
{
    protected array $context;

    public function __construct(?array $context = null)
    {
        $this->context = $context ?? TenantContext::toArray();
    }

    public function handle($job, $next)
    {
        $previousContext = TenantContext::toArray();

        try {
            TenantContext::fromArray($this->context);
            
            return $next($job);
        } finally {
            TenantContext::fromArray($previousContext);
        }
    }
}
