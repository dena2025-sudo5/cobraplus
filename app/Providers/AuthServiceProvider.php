<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Policies\SalePolicy;
use App\Policies\ProductPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\FinancialTransactionPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        Sale::class => SalePolicy::class,
        Product::class => ProductPolicy::class,
        Category::class => CategoryPolicy::class,
        FinancialTransaction::class => FinancialTransactionPolicy::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
