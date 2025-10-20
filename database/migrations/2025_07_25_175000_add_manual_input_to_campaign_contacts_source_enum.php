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
        // Para SQLite, vamos recriar a coluna
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('campaign_contacts', function (Blueprint $table) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            });
            Schema::table('campaign_contacts', function (Blueprint $table) {
                $table->string('source')->default('customers')->after('id'); // customers, csv_import, manual_input
            });
        } else {
            // Para MySQL
            DB::statement("ALTER TABLE campaign_contacts MODIFY COLUMN source ENUM('customers', 'csv_import', 'manual_input') DEFAULT 'customers'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('campaign_contacts', function (Blueprint $table) {
                $table->dropIndex(['source']);
                $table->dropColumn('source');
            });
            Schema::table('campaign_contacts', function (Blueprint $table) {
                $table->string('source')->default('customers')->after('id'); // customers, csv_import
            });
        } else {
            // Para MySQL
            DB::statement("ALTER TABLE campaign_contacts MODIFY COLUMN source ENUM('customers', 'csv_import') DEFAULT 'customers'");
        }
    }
};