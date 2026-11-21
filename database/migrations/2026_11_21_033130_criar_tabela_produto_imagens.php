<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produto_imagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('caminho');
            $table->string('alt')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('capa')->default(false);
            $table->timestamps();

            $table->index(['produto_id', 'ordem']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto_imagens');
    }
};
