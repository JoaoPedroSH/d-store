<?php

namespace App\Services;

use App\Models\MovimentacaoFinanceira;
use Illuminate\Database\Eloquent\Model;

class MovimentacaoService
{
    public function registrar(string $tipo, string $descricao, float $valor, ?Model $origem = null): MovimentacaoFinanceira
    {
        return MovimentacaoFinanceira::query()->create([
            'tipo' => $tipo,
            'descricao' => $descricao,
            'valor' => $valor,
            'origem_type' => $origem?->getMorphClass(),
            'origem_id' => $origem?->getKey(),
            'usuario_id' => auth()->id(),
        ]);
    }
}
