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
        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Nome da regra (ex: "Lembrete 3 dias antes")
            $table->string('trigger_type'); // before_due, on_due, after_due - Tipo do gatilho
            $table->integer('days_offset'); // Dias antes/depois (0 para no dia)
            $table->text('message_template'); // Template da mensagem com variáveis
            $table->boolean('is_active')->default(true); // Ativa/inativa
            $table->string('frequency')->default('once'); // daily, once - Frequência de envio
            $table->json('target_conditions')->nullable(); // Condições adicionais (ex: valor mínimo)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_rules');
    }
};
