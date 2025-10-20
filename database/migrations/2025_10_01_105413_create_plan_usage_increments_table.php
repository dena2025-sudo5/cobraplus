<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plan_usage_increments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->string('period_month');
            $table->string('resource');
            $table->string('idempotency_key');
            $table->text('result')->nullable();
            $table->timestamps();
            
            $table->foreign('team_id')
                ->references('id')
                ->on('teams')
                ->onDelete('cascade');
            
            $table->unique(['team_id', 'period_month', 'resource', 'idempotency_key'], 'unique_usage_increment');
            $table->index(['team_id', 'period_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_usage_increments');
    }
};
