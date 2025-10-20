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
        Schema::create('accounts_payable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            
            // Informações da dívida
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->datetime('paid_at')->nullable();
            
            // Status da dívida
            $table->string('status')->default('pending'); // pending, paid, overdue, cancelled
            
            // Informações de pagamento
            $table->string('payment_method')->nullable(); // cash, bank_transfer, pix, check
            $table->string('reference_number')->nullable(); // número da nota fiscal, boleto, etc.
            
            // Categorização
            $table->string('category')->nullable(); // material, serviço, equipamento, etc.
            
            // Informações adicionais
            $table->text('notes')->nullable();
            $table->json('attachments')->nullable(); // URLs dos anexos (notas fiscais, etc.)
            
            // Campos para parcelamento
            $table->integer('installment_number')->nullable(); // número da parcela
            $table->integer('installments')->nullable(); // total de parcelas
            $table->unsignedBigInteger('parent_payable_id')->nullable(); // referência ao pagamento principal
            
            $table->timestamps();
            
            // Índices para performance
            $table->index(['team_id', 'supplier_id', 'status']);
            $table->index(['team_id', 'due_date']);
            $table->index(['team_id', 'status']);
            $table->index(['supplier_id', 'status']);
            
            // Foreign key para parcelamento
            $table->foreign('parent_payable_id')->references('id')->on('accounts_payable')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts_payable');
    }
};
