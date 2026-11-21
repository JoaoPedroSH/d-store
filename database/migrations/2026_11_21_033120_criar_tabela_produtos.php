<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->string('sku')->nullable()->unique();
            $table->text('descricao')->nullable();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->nullOnDelete();
            $table->string('tipo_aquisicao', 20)->default('proprio');
            $table->decimal('preco_custo', 10, 2)->default(0);
            $table->decimal('preco_venda', 10, 2)->default(0);
            $table->decimal('percentual_comissao', 5, 2)->nullable();
            $table->decimal('despesas_adicionais', 10, 2)->default(0);
            $table->unsignedInteger('estoque')->default(0);
            $table->boolean('destaque')->default(false);
            $table->boolean('publicado')->default(true);
            $table->string('status', 30)->default('disponivel');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['publicado', 'status']);
            $table->index(['categoria_id', 'publicado']);
            $table->index(['destaque', 'publicado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
