<?php

namespace App\Models;

use App\Enums\StatusNegociacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'produto_id',
    'variacao_id',
    'cliente_id',
    'status',
    'observacoes',
    'preco_venda',
    'desconto',
])]
class Negociacao extends Model
{
    protected $table = 'negociacoes';

    protected function casts(): array
    {
        return [
            'status' => StatusNegociacao::class,
            'preco_venda' => 'decimal:2',
            'desconto' => 'decimal:2',
        ];
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function variacao(): BelongsTo
    {
        return $this->belongsTo(ProdutoVariacao::class, 'variacao_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function venda(): HasOne
    {
        return $this->hasOne(Venda::class);
    }

    public function historicos(): HasMany
    {
        return $this->hasMany(HistoricoStatusNegociacao::class)->latest('id');
    }

    public function estaAberta(): bool
    {
        return in_array($this->status, [
            StatusNegociacao::Interessado,
            StatusNegociacao::EmNegociacao,
            StatusNegociacao::Reservado,
        ], true);
    }

    #[Scope]
    protected function abertas(Builder $query): Builder
    {
        return $query->whereIn('status', [
            StatusNegociacao::Interessado->value,
            StatusNegociacao::EmNegociacao->value,
            StatusNegociacao::Reservado->value,
        ]);
    }

    #[Scope]
    protected function busca(Builder $query, ?string $termo): Builder
    {
        if (blank($termo)) {
            return $query;
        }

        $termoNormalizado = '%'.mb_strtolower($termo).'%';

        return $query->where(function (Builder $consulta) use ($termoNormalizado): void {
            $consulta->whereHas('produto', fn (Builder $produto) => $produto->whereRaw('LOWER(nome) LIKE ?', [$termoNormalizado]))
                ->orWhereHas('cliente', fn (Builder $cliente) => $cliente->whereRaw('LOWER(nome) LIKE ?', [$termoNormalizado]))
                ->orWhereRaw('LOWER(observacoes) LIKE ?', [$termoNormalizado]);
        });
    }
}
