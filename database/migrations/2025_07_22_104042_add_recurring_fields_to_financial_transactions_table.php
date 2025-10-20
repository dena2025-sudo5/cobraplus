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
            $table->integer('quantidade_mensalidades')->nullable()->after('notes');
            $table->string('ciclo_cobranca')->nullable()->after('quantidade_mensalidades'); // dias, meses, anos
            $table->integer('intervalo_cobranca')->nullable()->after('ciclo_cobranca');
            $table->boolean('is_recurring')->default(false)->after('intervalo_cobranca');
            $table->unsignedBigInteger('parent_transaction_id')->nullable()->after('is_recurring');
            $table->integer('installment_number')->nullable()->after('parent_transaction_id');
            
            $table->foreign('parent_transaction_id')->references('id')->on('financial_transactions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropForeign(['parent_transaction_id']);
            $table->dropColumn([
                'quantidade_mensalidades',
                'ciclo_cobranca', 
                'intervalo_cobranca',
                'is_recurring',
                'parent_transaction_id',
                'installment_number'
            ]);
        });
    }
};
