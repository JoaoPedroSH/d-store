<?php

namespace App\Models;

use App\Models\Concerns\TemImagem;
use App\Models\Concerns\TemSlug;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'slug', 'descricao', 'categoria_pai_id', 'imagem', 'ativo', 'ordem'])]
#[Appends(['imagem_url'])]
class Categoria extends Model
{
    use TemImagem, TemSlug;

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'ordem' => 'integer',
        ];
    }

    public function pai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'categoria_pai_id');
    }

    public function filhos(): HasMany
    {
        return $this->hasMany(self::class, 'categoria_pai_id')->orderBy('ordem')->orderBy('nome');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class);
    }

    #[Scope]
    protected function ativas(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }

    #[Scope]
    protected function raizes(Builder $query): Builder
    {
        return $query->whereNull('categoria_pai_id');
    }
}
