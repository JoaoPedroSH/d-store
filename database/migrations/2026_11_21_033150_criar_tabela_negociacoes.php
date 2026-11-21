<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negociacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->foreignId('variacao_id')->nullable()->constrained('produto_variacoes')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->string('status', 30)->default('interessado');
            $table->text('observacoes')->nullable();
            $table->decimal('preco_venda', 10, 2)->nullable();
            $table->decimal('desconto', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['produto_id', 'status']);
            $table->index(['cliente_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('negociacoes');
    }
};
