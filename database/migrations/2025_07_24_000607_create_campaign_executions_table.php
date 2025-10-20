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
        Schema::create('campaign_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('financial_transaction_id')->nullable()->constrained()->onDelete('cascade');
            $table->dateTime('scheduled_at'); // Quando deve ser executada
            $table->dateTime('executed_at')->nullable(); // Quando foi realmente executada
            $table->string('status')->default('agendada'); // agendada, executada, falhada, cancelada
            $table->integer('attempt_number')->default(1);
            $table->text('error_message')->nullable(); // Mensagem de erro se falhou
            $table->json('execution_data')->nullable(); // Dados da execução (template usado, variáveis, etc)
            $table->timestamps();

            // Índices para performance
            $table->index(['scheduled_at', 'status']);
            $table->index(['campaign_id', 'customer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_executions');
    }
};
