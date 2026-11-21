<?php

namespace App\Models;

use App\Enums\StatusRepasse;
use App\Enums\TipoAquisicao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'negociacao_id',
    'cliente_id',
    'produto_id',
    'variacao_id',
    'fornecedor_id',
    'consignacao_id',
    'tipo_aquisicao',
    'preco_custo',
    'preco_venda',
    'desconto',
    'valor_venda',
    'percentual_comissao',
    'valor_comissao',
    'repasse_consignante',
    'despesas_adicionais',
    'lucro',
    'status_repasse',
    'repasse_pago_em',
    'observacoes_pagamento',
    'vendida_em',
])]
class Venda extends Model
{
    protected function casts(): array
    {
        return [
            'tipo_aquisicao' => TipoAquisicao::class,
            'status_repasse' => StatusRepasse::class,
            'preco_custo' => 'decimal:2',
            'preco_venda' => 'decimal:2',
            'desconto' => 'decimal:2',
            'valor_venda' => 'decimal:2',
            'percentual_comissao' => 'decimal:2',
            'valor_comissao' => 'decimal:2',
            'repasse_consignante' => 'decimal:2',
            'despesas_adicionais' => 'decimal:2',
            'lucro' => 'decimal:2',
            'repasse_pago_em' => 'datetime',
            'vendida_em' => 'datetime',
        ];
    }

    public function negociacao(): BelongsTo
    {
        return $this->belongsTo(Negociacao::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function variacao(): BelongsTo
    {
        return $this->belongsTo(ProdutoVariacao::class, 'variacao_id');
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    public function consignacao(): BelongsTo
    {
        return $this->belongsTo(Consignacao::class);
    }

    public function movimentacoes(): MorphMany
    {
        return $this->morphMany(MovimentacaoFinanceira::class, 'origem');
    }

    public function ehConsignada(): bool
    {
        return $this->tipo_aquisicao === TipoAquisicao::Consignado;
    }

    public function repassePendente(): bool
    {
        return $this->ehConsignada() && $this->status_repasse === StatusRepasse::Pendente;
    }

    #[Scope]
    protected function consignadas(Builder $query): Builder
    {
        return $query->where('tipo_aquisicao', TipoAquisicao::Consignado->value);
    }

    #[Scope]
    protected function comRepassePendente(Builder $query): Builder
    {
        return $query->consignadas()->where('status_repasse', StatusRepasse::Pendente->value);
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
                ->orWhereRaw('LOWER(observacoes_pagamento) LIKE ?', [$termoNormalizado]);
        });
    }
}
