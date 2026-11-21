<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'fornecedor_id',
    'produto_id',
    'variacao_id',
    'descricao',
    'quantidade_entregue',
    'quantidade_vendida',
    'quantidade_devolvida',
    'percentual_comissao',
    'entregue_em',
    'observacoes',
])]
class Consignacao extends Model
{
    protected $table = 'consignacoes';

    protected function casts(): array
    {
        return [
            'quantidade_entregue' => 'integer',
            'quantidade_vendida' => 'integer',
            'quantidade_devolvida' => 'integer',
            'percentual_comissao' => 'decimal:2',
            'entregue_em' => 'date',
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

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }

    public function quantidadeDisponivel(): int
    {
        return max(0, $this->quantidade_entregue - $this->quantidade_vendida - $this->quantidade_devolvida);
    }
}
