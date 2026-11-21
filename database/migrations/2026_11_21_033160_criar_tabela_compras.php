<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->constrained('fornecedores')->restrictOnDelete();
            $table->foreignId('produto_id')->nullable()->constrained('produtos')->nullOnDelete();
            $table->foreignId('variacao_id')->nullable()->constrained('produto_variacoes')->nullOnDelete();
            $table->string('descricao')->nullable();
            $table->unsignedInteger('quantidade')->default(1);
            $table->decimal('custo_unitario', 10, 2);
            $table->decimal('custo_total', 10, 2);
            $table->decimal('despesas_adicionais', 10, 2)->default(0);
            $table->string('condicoes_pagamento')->nullable();
            $table->decimal('valor_pago', 10, 2)->default(0);
            $table->decimal('valor_pendente', 10, 2)->default(0);
            $table->string('status', 20)->default('pendente');
            $table->date('comprada_em');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['status', 'comprada_em']);
            $table->index(['fornecedor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
