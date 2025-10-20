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
        Schema::table('payments', function (Blueprint $table) {
            // Campos específicos para PIX
            $table->text('qr_code')->nullable()->after('mp_payment_data');
            $table->text('qr_code_base64')->nullable()->after('qr_code');
            $table->string('payer_document_type')->nullable()->after('payer_document');
            
            // Índices para melhor performance
            $table->index(['team_id', 'payment_method', 'status']);
            $table->index(['mp_payment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['team_id', 'payment_method', 'status']);
            $table->dropIndex(['mp_payment_id', 'status']);
            
            $table->dropColumn([
                'qr_code',
                'qr_code_base64', 
                'payer_document_type'
            ]);
        });
    }
};