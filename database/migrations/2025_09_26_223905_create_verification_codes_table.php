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
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('channel', ['whatsapp', 'email']);
            $table->string('code_hash'); // Hash do código para segurança
            $table->integer('resend_counter')->default(0); // Controle de reenvios
            $table->timestamp('expires_at'); // TTL configurável
            $table->timestamp('consumed_at')->nullable(); // Quando foi usado
            $table->json('metadata')->nullable(); // Para logs extras
            $table->timestamps();
            
            // Índice único para evitar múltiplos códigos ativos por usuário/canal
            $table->unique(['user_id', 'channel', 'consumed_at'], 'unique_active_code');
            
            // Índices para performance
            $table->index(['user_id', 'channel']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
    }
};
