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
        Schema::create('campaign_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_execution_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained()->onDelete('cascade'); // Null se for contato importado
            $table->string('name'); // Nome do contato
            $table->string('phone'); // Telefone formatado
            $table->text('custom_message')->nullable(); // Mensagem personalizada (se importada do CSV)
            $table->json('variables')->nullable(); // Variáveis personalizadas para substituição
            $table->string('source')->default('customers'); // customers, csv_import - Origem do contato
            $table->string('status')->default('pending'); // pending, sending, sent, failed, delivered, read
            $table->text('error_message')->nullable(); // Mensagem de erro se falhou
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->json('whatsapp_response')->nullable(); // Resposta da API do WhatsApp
            $table->timestamps();

            // Índices para performance
            $table->index(['team_id', 'campaign_execution_id']);
            $table->index(['status']);
            $table->index(['source']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_contacts');
    }
};
