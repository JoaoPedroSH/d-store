<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produto_variacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('tamanho', 30)->nullable();
            $table->string('cor', 60)->nullable();
            $table->string('sku')->nullable();
            $table->unsignedInteger('estoque')->default(0);
            $table->string('status', 30)->default('disponivel');
            $table->timestamps();

            $table->index(['produto_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_variacoes');
    }
};
