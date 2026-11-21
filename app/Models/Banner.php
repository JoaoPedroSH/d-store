<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\TemImagem;
use Illuminate\Database\Eloquent\Attributes\Appends;

#[Fillable(['titulo', 'subtitulo', 'imagem', 'link', 'ativo', 'ordem'])]
#[Appends(['imagem_url'])]
class Banner extends Model
{
    use TemImagem;

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'ordem' => 'integer',
        ];
    }

    #[Scope]
    protected function ativos(Builder $query): Builder
    {
        return $query->where('ativo', true)->orderBy('ordem')->orderBy('id');
    }
}
