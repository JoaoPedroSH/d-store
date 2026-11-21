<?php

namespace App\Models;

use App\Enums\StatusCompra;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'fornecedor_id',
    'produto_id',
    'variacao_id',
    'descricao',
    'quantidade',
    'custo_unitario',
    'custo_total',
    'despesas_adicionais',
    'condicoes_pagamento',
    'valor_pago',
    'valor_pendente',
    'status',
    'comprada_em',
    'observacoes',
])]
class Compra extends Model
{
    protected function casts(): array
    {
        return [
            'status' => StatusCompra::class,
            'quantidade' => 'integer',
            'custo_unitario' => 'decimal:2',
            'custo_total' => 'decimal:2',
            'despesas_adicionais' => 'decimal:2',
            'valor_pago' => 'decimal:2',
            'valor_pendente' => 'decimal:2',
            'comprada_em' => 'date',
        ];
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function variacao(): BelongsTo
    {
        return $this->belongsTo(ProdutoVariacao::class, 'variacao_id');
    }

    public function movimentacoes(): MorphMany
    {
        return $this->morphMany(MovimentacaoFinanceira::class, 'origem');
    }
}
