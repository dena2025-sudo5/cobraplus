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
        Schema::table('accounts_payable', function (Blueprint $table) {
            // Adicionar coluna installments se não existir
            if (!Schema::hasColumn('accounts_payable', 'installments')) {
                $table->integer('installments')->nullable();
            }
            
            // Alterar paid_at para datetime se for date
            $table->datetime('paid_at')->nullable()->change();
            
            // Remover total_installments se existir (será substituída por installments)
            if (Schema::hasColumn('accounts_payable', 'total_installments')) {
                $table->dropColumn('total_installments');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts_payable', function (Blueprint $table) {
            // Reverter as mudanças
            if (Schema::hasColumn('accounts_payable', 'installments')) {
                $table->dropColumn('installments');
            }
            
            // Reverter paid_at para date
            $table->date('paid_at')->nullable()->change();
            
            // Readicionar total_installments
            if (!Schema::hasColumn('accounts_payable', 'total_installments')) {
                $table->integer('total_installments')->nullable();
            }
        });
    }
};
