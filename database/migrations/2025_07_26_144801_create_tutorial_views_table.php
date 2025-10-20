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
        Schema::create('tutorial_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutorial_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->boolean('completed')->default(false); // Assistido completamente
            $table->integer('watch_time_seconds')->default(0); // Tempo assistido
            $table->string('reaction')->nullable(); // like, dislike - Reação
            $table->text('comment')->nullable(); // Comentário/dúvida
            $table->boolean('comment_resolved')->default(false); // Se comentário foi resolvido
            $table->timestamp('last_watched_at')->nullable();
            $table->timestamps();
            
            $table->unique(['tutorial_id', 'user_id']); // Um registro por usuário por tutorial
            $table->index(['team_id', 'tutorial_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutorial_views');
    }
};
