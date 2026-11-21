<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['chave', 'valor', 'tipo', 'grupo', 'rotulo'])]
class Configuracao extends Model
{
    protected $table = 'configuracoes';

    #[Scope]
    protected function doGrupo(Builder $query, string $grupo): Builder
    {
        return $query->where('grupo', $grupo);
    }
}
