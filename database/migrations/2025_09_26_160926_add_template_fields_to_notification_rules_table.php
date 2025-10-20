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
        Schema::table('notification_rules', function (Blueprint $table) {
            $table->string('template_category')->default('cobranca')->after('message_template'); // cobranca, confirmacao, lembrete
            $table->string('template_description')->nullable()->after('template_category'); // Descrição do template
            $table->boolean('is_system_template')->default(false)->after('template_description'); // Template padrão do sistema
            $table->json('template_variables')->nullable()->after('is_system_template'); // Variáveis personalizadas
            $table->integer('sort_order')->default(0)->after('template_variables'); // Ordem de exibição
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_rules', function (Blueprint $table) {
            $table->dropColumn([
                'template_category',
                'template_description', 
                'is_system_template',
                'template_variables',
                'sort_order'
            ]);
        });
    }
};
