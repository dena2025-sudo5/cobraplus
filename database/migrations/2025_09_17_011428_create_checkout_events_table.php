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
        Schema::create('checkout_events', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->index();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index(); 
            $table->unsignedBigInteger('plan_id')->nullable()->index();
            $table->string('payment_method', 20)->nullable(); // pix, credit_card
            $table->string('status', 20)->nullable(); // pending, approved, rejected, cancelled
            $table->string('step', 50)->index(); // checkout_view, method_select, pix_qr_generated, payment_initiated, payment_approved, payment_failed, abandoned
            $table->string('error_code', 100)->nullable();
            $table->json('metadata')->nullable(); // Additional context data
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkout_events');
    }
};
