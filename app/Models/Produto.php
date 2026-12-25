<?php

namespace App\Models;

use App\Enums\StatusProduto;
use App\Enums\TipoAquisicao;
use App\Models\Concerns\TemSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nome',
    'slug',
    'sku',
    'descricao',
    'categoria_id',
    'fornecedor_id',
    'tipo_aquisicao',
    'preco_custo',
    'preco_venda',
    'preco_promocional',
    'imagem_provador',
    'percentual_comissao',
    'despesas_adicionais',
    'estoque',
    'destaque',
    'publicado',
    'status',
    'observacoes',
])]
class Produto extends Model
{
    use TemSlug;

    protected function casts(): array
    {
        return [
            'tipo_aquisicao' => TipoAquisicao::class,
            'status' => StatusProduto::class,
            'preco_custo' => 'decimal:2',
            'preco_venda' => 'decimal:2',
            'preco_promocional' => 'decimal:2',
            'percentual_comissao' => 'decimal:2',
            'despesas_adicionais' => 'decimal:2',
            'estoque' => 'integer',
            'destaque' => 'boolean',
            'publicado' => 'boolean',
        ];
    }

    public function precoAtual(): float
    {
        return (float) ($this->preco_promocional ?? $this->preco_venda);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(ProdutoImagem::class)->orderBy('ordem')->orderBy('id');
    }

    public function variacoes(): HasMany
    {
        return $this->hasMany(ProdutoVariacao::class)->orderBy('id');
    }

    public function negociacoes(): HasMany
    {
        return $this->hasMany(Negociacao::class);
    }

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    public function consignacoes(): HasMany
    {
        return $this->hasMany(Consignacao::class);
    }

    public function temVariacoes(): bool
    {
        if ($this->relationLoaded('variacoes')) {
            return $this->variacoes->isNotEmpty();
        }

        return $this->variacoes()->exists();
    }

    public function estoqueTotal(): int
    {
        if ($this->relationLoaded('variacoes')) {
            return (int) $this->variacoes->sum('estoque');
        }

        if ($this->variacoes()->exists()) {
            return (int) $this->variacoes()->sum('estoque');
        }

        return (int) $this->estoque;
    }

    public function percentualComissaoEfetivo(): float
    {
        if ($this->percentual_comissao !== null) {
            return (float) $this->percentual_comissao;
        }

        return (float) ($this->fornecedor?->percentual_comissao ?? 0);
    }

    #[Scope]
    protected function publicados(Builder $query): Builder
    {
        return $query->where('publicado', true);
    }

    #[Scope]
    protected function destaques(Builder $query): Builder
    {
        return $query->where('destaque', true);
    }

    #[Scope]
    protected function busca(Builder $query, ?string $termo): Builder
    {
        if (blank($termo)) {
            return $query;
        }

        $termoNormalizado = '%'.mb_strtolower($termo).'%';

        return $query->where(function (Builder $consulta) use ($termoNormalizado): void {
            $consulta->whereRaw('LOWER(nome) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(sku) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(descricao) LIKE ?', [$termoNormalizado]);
        });
    }

    #[Scope]
    protected function daCategoria(Builder $query, int $categoriaId): Builder
    {
        return $query->where('categoria_id', $categoriaId);
    }
}
