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
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->string('notification_id')->index(); // ID da notificação (ex: 'overdue_123')
            $table->string('type')->index(); // error, warning, info
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable(); // Dados extras (ex: transaction_id)
            $table->boolean('read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            // Índices compostos para performance
            $table->index(['team_id', 'read']);
            $table->index(['user_id', 'read']);
            $table->unique(['user_id', 'team_id', 'notification_id']); // Evitar duplicatas por team
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
