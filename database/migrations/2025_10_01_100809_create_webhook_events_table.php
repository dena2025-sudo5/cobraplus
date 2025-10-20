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
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('x_request_id')->unique();
            $table->string('payment_id')->nullable()->index();
            $table->string('event_type')->nullable();
            $table->enum('status', ['processing', 'processed', 'failed'])->default('processing')->index();
            $table->json('payload')->nullable();
            $table->json('headers')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            // Índices compostos para melhor performance
            $table->index(['payment_id', 'status']);
            $table->index(['x_request_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
