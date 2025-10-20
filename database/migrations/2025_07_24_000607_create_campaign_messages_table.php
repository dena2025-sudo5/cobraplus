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
        Schema::create('campaign_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_execution_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('phone_number'); // Número do WhatsApp
            $table->text('message_content'); // Mensagem final enviada (com variáveis substituídas)
            $table->string('whatsapp_message_id')->nullable(); // ID da mensagem no WhatsApp
            $table->string('status')->default('enviada'); // enviada, entregue, lida, falhada
            $table->json('whatsapp_response')->nullable(); // Resposta completa da API WhatsApp
            $table->dateTime('sent_at');
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            // Índices para relatórios
            $table->index(['team_id', 'sent_at']);
            $table->index(['customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_messages');
    }
};
