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
        Schema::table('users', function (Blueprint $table) {
            // Adicionar constraint à coluna current_team_id existente
            $table->foreign('current_team_id')->references('id')->on('teams')->onDelete('set null');
            
            // Adicionar apenas campos que não existem
            $table->string('phone')->nullable();
            $table->string('status')->default('active'); // active, inactive, suspended
            $table->timestamp('last_login_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_team_id']);
            $table->dropColumn(['phone', 'status', 'last_login_at']);
        });
    }
};
