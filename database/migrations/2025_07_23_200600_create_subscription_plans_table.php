<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('billing_period'); // monthly, yearly
            $table->json('features'); // recursos do plano
            $table->integer('max_users')->nullable();
            $table->integer('max_customers')->nullable();
            $table->integer('max_products')->nullable();
            $table->integer('max_sales_monthly')->nullable();
            $table->boolean('has_whatsapp')->default(false);
            $table->boolean('has_reports')->default(false);
            $table->boolean('has_api_access')->default(false);
            $table->string('status')->default('active'); // active, inactive
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};