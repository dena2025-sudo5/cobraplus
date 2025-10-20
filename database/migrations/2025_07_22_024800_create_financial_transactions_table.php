<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('set null');
            
            // Tipo de transação
            $table->string('type')->default('receivable'); // receivable, payable
            
            // Informações financeiras
            $table->decimal('amount', 10, 2);
            $table->date('due_date');
            $table->date('paid_at')->nullable();
            
            // Status automático baseado em lógica
            $table->string('status')->default('pending'); // pending, paid, overdue
            
            // Informações adicionais
            $table->string('description')->nullable();
            $table->text('notes')->nullable();
            
            // Informações de pagamento
            $table->string('payment_method')->nullable();
            $table->string('reference_number')->nullable();
            
            // Categorização
            $table->string('category')->nullable(); // serviço, produto_fisico, produto_digital
            
            $table->timestamps();
            
            // Índices para performance
            $table->index(['team_id', 'type', 'status']);
            $table->index(['team_id', 'due_date']);
            $table->index(['team_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};