<?php

namespace App\Providers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Verified::class => [
            \App\Listeners\EmailVerifiedListener::class,
        ],
        // Registered::class removido - Fortify emailVerification desabilitado
        \App\Events\AccountVerificationCompleted::class => [
            // Aqui podem ser adicionados listeners futuros se necessário
        ],
        \App\Events\SubscriptionChanged::class => [
            \App\Listeners\HandleSubscriptionChange::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // Email verification desabilitado no Fortify config
        // Nosso fluxo personalizado controla quando enviar
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}