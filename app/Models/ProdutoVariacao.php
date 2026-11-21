<?php

namespace App\Models;

use App\Enums\StatusProduto;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['produto_id', 'tamanho', 'cor', 'sku', 'estoque', 'status'])]
#[Appends(['rotulo'])]
class ProdutoVariacao extends Model
{
    protected $table = 'produto_variacoes';

    protected function casts(): array
    {
        return [
            'status' => StatusProduto::class,
            'estoque' => 'integer',
        ];
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function negociacoes(): HasMany
    {
        return $this->hasMany(Negociacao::class, 'variacao_id');
    }

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class, 'variacao_id');
    }

    public function getRotuloAttribute(): string
    {
        $partes = array_filter([$this->tamanho, $this->cor], fn (?string $parte): bool => filled($parte));

        return $partes === [] ? 'Padrão' : implode(' / ', $partes);
    }

    #[Scope]
    protected function disponiveis(Builder $query): Builder
    {
        return $query->where('status', StatusProduto::Disponivel->value)->where('estoque', '>', 0);
    }
}
