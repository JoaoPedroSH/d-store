<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consignacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->constrained('fornecedores')->restrictOnDelete();
            $table->foreignId('produto_id')->nullable()->constrained('produtos')->nullOnDelete();
            $table->foreignId('variacao_id')->nullable()->constrained('produto_variacoes')->nullOnDelete();
            $table->string('descricao')->nullable();
            $table->unsignedInteger('quantidade_entregue')->default(0);
            $table->unsignedInteger('quantidade_vendida')->default(0);
            $table->unsignedInteger('quantidade_devolvida')->default(0);
            $table->decimal('percentual_comissao', 5, 2);
            $table->date('entregue_em');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['fornecedor_id', 'entregue_em']);
            $table->index(['produto_id', 'entregue_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consignacoes');
    }
};
