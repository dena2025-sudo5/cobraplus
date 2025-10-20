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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type')->default('cobranca'); // cobranca, marketing, lembrete, follow_up
            $table->string('trigger_type')->default('manual'); // manual, vencimento, atraso, agendado
            $table->integer('trigger_days')->nullable(); // Ex: 3 dias antes do vencimento (-3), 5 dias após vencimento (+5)
            $table->time('trigger_time')->default('09:00:00'); // Horário de disparo
            $table->string('status')->default('ativa'); // ativa, inativa, pausada
            $table->json('target_filters')->nullable(); // Filtros para segmentação (clientes, planos, etc)
            $table->boolean('send_to_overdue')->default(false); // Enviar para contas vencidas
            $table->boolean('send_to_pending')->default(true); // Enviar para contas pendentes
            $table->integer('max_attempts')->default(3); // Máximo de tentativas por cliente
            $table->integer('interval_hours')->default(24); // Intervalo entre tentativas em horas
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
