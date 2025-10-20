<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adiciona a coluna se ainda não existir
        if (!Schema::hasColumn('subscription_plans', 'max_whatsapp_messages_monthly')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->integer('max_whatsapp_messages_monthly')->nullable()->after('has_whatsapp');
            });
        }

        // Renomeia a coluna somente se a coluna de origem existir
        if (Schema::hasColumn('subscription_plans', 'max_sales_monthly') && !Schema::hasColumn('subscription_plans', 'max_transactions_monthly')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->renameColumn('max_sales_monthly', 'max_transactions_monthly');
            });
        }

        // Remove a coluna apenas se existir
        if (Schema::hasColumn('subscription_plans', 'has_api_access')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->dropColumn('has_api_access');
            });
        }
    }

    public function down(): void
    {
        // Reverte remoção de has_api_access se não existir
        if (!Schema::hasColumn('subscription_plans', 'has_api_access')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->boolean('has_api_access')->default(false)->after('has_reports');
            });
        }

        // Renomeia de volta apenas se a coluna atual existir
        if (Schema::hasColumn('subscription_plans', 'max_transactions_monthly') && !Schema::hasColumn('subscription_plans', 'max_sales_monthly')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->renameColumn('max_transactions_monthly', 'max_sales_monthly');
            });
        }

        // Remove a coluna adicionada apenas se existir
        if (Schema::hasColumn('subscription_plans', 'max_whatsapp_messages_monthly')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->dropColumn('max_whatsapp_messages_monthly');
            });
        }
    }
};
