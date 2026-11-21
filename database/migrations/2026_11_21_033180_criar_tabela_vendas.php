<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negociacao_id')->nullable()->constrained('negociacoes')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->foreignId('variacao_id')->nullable()->constrained('produto_variacoes')->nullOnDelete();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->nullOnDelete();
            $table->foreignId('consignacao_id')->nullable()->constrained('consignacoes')->nullOnDelete();
            $table->string('tipo_aquisicao', 20);
            $table->decimal('preco_custo', 10, 2)->default(0);
            $table->decimal('preco_venda', 10, 2);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('valor_venda', 10, 2);
            $table->decimal('percentual_comissao', 5, 2)->nullable();
            $table->decimal('valor_comissao', 10, 2)->default(0);
            $table->decimal('repasse_consignante', 10, 2)->default(0);
            $table->decimal('despesas_adicionais', 10, 2)->default(0);
            $table->decimal('lucro', 10, 2)->default(0);
            $table->string('status_repasse', 20)->default('pendente');
            $table->timestamp('repasse_pago_em')->nullable();
            $table->text('observacoes_pagamento')->nullable();
            $table->timestamp('vendida_em');
            $table->timestamps();

            $table->index(['vendida_em', 'status_repasse']);
            $table->index(['cliente_id', 'vendida_em']);
            $table->index(['produto_id', 'vendida_em']);
            $table->index(['fornecedor_id', 'status_repasse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendas');
    }
};
