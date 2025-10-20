<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Índices para busca na tabela customers
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['team_id', 'name'], 'customers_team_name_index');
            $table->index(['team_id', 'email'], 'customers_team_email_index');
            $table->index(['team_id', 'document'], 'customers_team_document_index');
            $table->index(['team_id', 'phone'], 'customers_team_phone_index');
        });

        // Índices para busca na tabela products
        Schema::table('products', function (Blueprint $table) {
            $table->index(['team_id', 'name'], 'products_team_name_index');
            $table->index(['team_id', 'sku'], 'products_team_sku_index');
        });
        
        // Índice de texto para MySQL (não compatível com SQLite)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('CREATE INDEX products_team_description_index ON products (team_id, description(191))');
        }

        // Índices para busca na tabela categories
        Schema::table('categories', function (Blueprint $table) {
            $table->index(['team_id', 'name'], 'categories_team_name_index');
        });
        
        // Índice de texto para MySQL (não compatível com SQLite)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('CREATE INDEX categories_team_description_index ON categories (team_id, description(191))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove índices da tabela customers
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_team_name_index');
            $table->dropIndex('customers_team_email_index');
            $table->dropIndex('customers_team_document_index');
            $table->dropIndex('customers_team_phone_index');
        });

        // Remove índices da tabela products
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_team_name_index');
            $table->dropIndex('products_team_sku_index');
        });
        
        if (DB::getDriverName() === 'mysql') {
            DB::statement('DROP INDEX products_team_description_index ON products');
        }

        // Remove índices da tabela categories
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_team_name_index');
        });
        
        if (DB::getDriverName() === 'mysql') {
            DB::statement('DROP INDEX categories_team_description_index ON categories');
        }
    }
};
