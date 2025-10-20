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
        Schema::table('financial_transactions', function (Blueprint $table) {
            // Primeiro remove a foreign key constraint
            $table->dropForeign(['customer_id']);
            
            // Torna a coluna nullable
            $table->foreignId('customer_id')->nullable()->change();
            
            // Recria a foreign key constraint com nullable
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            // Remove a foreign key constraint
            $table->dropForeign(['customer_id']);
            
            // Reverte para não nullable
            $table->foreignId('customer_id')->nullable(false)->change();
            
            // Recria a foreign key constraint sem nullable
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });
    }
};
