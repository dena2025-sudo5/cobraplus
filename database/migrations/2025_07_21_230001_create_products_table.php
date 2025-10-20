<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('sku')->unique(); // Código único do produto
            $table->decimal('price', 12, 2); // Preço de venda
            $table->decimal('cost_price', 12, 2)->nullable(); // Preço de custo
            $table->integer('stock_quantity')->default(0);
            $table->integer('min_stock')->default(0); // Estoque mínimo
            $table->string('unit')->default('UN'); // Unidade de medida
            $table->string('barcode')->nullable();
            $table->json('images')->nullable(); // Array de URLs das imagens
            $table->boolean('is_active')->default(true);
            $table->boolean('track_stock')->default(true);
            $table->decimal('weight', 8, 3)->nullable(); // Peso em kg
            $table->json('dimensions')->nullable(); // {height, width, depth} em cm
            $table->timestamps();

            $table->index(['team_id', 'category_id', 'is_active']);
            $table->index(['team_id', 'sku']);
            $table->unique(['team_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};