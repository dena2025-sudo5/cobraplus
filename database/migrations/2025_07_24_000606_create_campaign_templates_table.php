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
        Schema::create('campaign_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('subject')->nullable(); // Para futuras integrações de email
            $table->text('message'); // Template da mensagem com variáveis {{nome}}, {{valor}}, etc
            $table->string('message_type')->default('text'); // text, media
            $table->string('media_url')->nullable(); // URL da imagem/video/audio
            $table->json('variables')->nullable(); // Variáveis disponíveis para o template
            $table->integer('attempt_number')->default(1); // 1ª tentativa, 2ª tentativa, etc
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_templates');
    }
};
