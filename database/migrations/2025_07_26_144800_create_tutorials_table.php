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
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('type')->default('upload'); // upload, youtube, vimeo
            $table->string('video_url')->nullable(); // Para uploads locais ou links externos
            $table->string('video_path')->nullable(); // Para uploads locais
            $table->string('thumbnail_path')->nullable(); // Thumbnail do vídeo
            $table->string('category')->nullable();
            $table->integer('sort_order')->default(0);
            $table->string('status')->default('active'); // active, inactive
            $table->integer('views_count')->default(0);
            $table->integer('duration_seconds')->nullable(); // Duração do vídeo em segundos
            $table->timestamps();
            
            $table->index(['status', 'sort_order']);
            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
