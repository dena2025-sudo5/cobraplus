<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_usage_monthlies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->string('period_month');
            $table->integer('whatsapp_messages_sent')->default(0);
            $table->integer('transactions_count')->default(0);
            $table->timestamps();
            
            $table->foreign('team_id')
                ->references('id')
                ->on('teams')
                ->onDelete('cascade');
            
            $table->unique(['team_id', 'period_month']);
            $table->index('team_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_usage_monthlies');
    }
};
