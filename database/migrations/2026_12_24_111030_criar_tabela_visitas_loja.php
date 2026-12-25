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
        Schema::create('visitas_loja', function (Blueprint $table) {
            $table->date('dia');
            $table->string('pagina', 32);
            $table->string('slug')->default('');
            $table->unsignedBigInteger('visualizacoes');
            $table->primary(['dia', 'pagina', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitas_loja');
    }
};
