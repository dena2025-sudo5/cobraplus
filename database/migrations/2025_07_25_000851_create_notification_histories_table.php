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
        Schema::create('notification_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('notification_rule_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('financial_transaction_id')->constrained()->onDelete('cascade');
            $table->text('message_sent'); // Mensagem que foi enviada
            $table->string('phone'); // Telefone do destinatário
            $table->string('status')->default('sent'); // sent, delivered, read, failed - Status do envio
            $table->text('error_message')->nullable(); // Mensagem de erro se falhou
            $table->json('whatsapp_response')->nullable(); // Resposta da API WhatsApp
            $table->timestamp('sent_at'); // Data/hora do envio
            $table->timestamps();
            
            // Índices para performance
            $table->index(['team_id', 'customer_id']);
            $table->index(['notification_rule_id', 'sent_at']);
            $table->index(['financial_transaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_histories');
    }
};
