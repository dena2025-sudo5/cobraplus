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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('document', 20)->nullable()->unique(); // CPF/CNPJ
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->json('address')->nullable(); // endereço completo
            $table->string('status')->default('active'); // active, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Indexes para performance
            $table->index(['team_id', 'status']);
            $table->index(['team_id', 'name']);
            $table->index(['team_id', 'document']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
