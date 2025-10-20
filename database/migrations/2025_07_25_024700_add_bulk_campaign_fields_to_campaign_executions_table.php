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
        Schema::table('campaign_executions', function (Blueprint $table) {
            // Campos específicos para campanhas em massa
            $table->unsignedBigInteger('user_id')->nullable()->after('team_id');
            $table->string('campaign_name')->nullable()->after('campaign_id');
            $table->string('message_type')->nullable()->after('campaign_name'); // text, image, document
            $table->text('message_template')->nullable()->after('message_type');
            $table->string('media_path')->nullable()->after('message_template');
            $table->integer('total_messages')->default(0)->after('total_contacts');
            $table->integer('pending_count')->default(0)->after('messages_failed');
            $table->integer('success_count')->default(0)->after('pending_count');
            $table->integer('failed_count')->default(0)->after('success_count');
            $table->integer('delay_between_messages')->default(2)->after('failed_count');
            $table->integer('max_retries')->default(3)->after('delay_between_messages');

            // Permitir campaign_id e customer_id serem opcionais para campanhas em massa
            $table->unsignedBigInteger('campaign_id')->nullable()->change();
            $table->unsignedBigInteger('customer_id')->nullable()->change();

            // Adicionar índices
            $table->index('user_id');
            $table->index(['team_id', 'status']);
            $table->index(['team_id', 'execution_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaign_executions', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['team_id', 'execution_type']);
            
            $table->dropColumn([
                'user_id',
                'campaign_name',
                'message_type',
                'message_template',
                'media_path',
                'total_messages',
                'pending_count',
                'success_count',
                'failed_count',
                'delay_between_messages',
                'max_retries'
            ]);
        });
    }
};