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
            // Adicionar campos de verificação conforme especificação do architect
            $table->timestamp('whatsapp_verified_at')->nullable()->after('email_verified_at');
            $table->enum('verification_status', ['unverified', 'whatsapp_pending', 'email_pending', 'verified'])
                  ->default('unverified')->after('whatsapp_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_verified_at', 'verification_status']);
        });
    }
};
