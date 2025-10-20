<?php

namespace App\Providers;

use App\Actions\Jetstream\DeleteUser;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Jetstream\Jetstream;

class JetstreamServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePermissions();

        Jetstream::deleteUsersUsing(DeleteUser::class);

        Vite::prefetch(concurrency: 3);

        $this->configureJetstreamMiddleware();
    }

    /**
     * Configure middleware for Jetstream routes to ensure account verification.
     * We override Jetstream's route registration to add our middleware.
     */
    protected function configureJetstreamMiddleware(): void
    {
        // Disable default Jetstream routes, we'll register them ourselves
        Jetstream::$registersRoutes = false;

        // Register Jetstream routes with our account.verified middleware
        Route::group([
            'middleware' => ['web', 'account.verified'],
            'namespace' => 'Laravel\Jetstream\Http\Controllers',
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../../vendor/laravel/jetstream/routes/'.config('jetstream.stack').'.php');
        });
    }

    /**
     * Configure the permissions that are available within the application.
     */
    protected function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions(['read']);

        Jetstream::permissions([
            'create',
            'read',
            'update',
            'delete',
        ]);
    }
}
