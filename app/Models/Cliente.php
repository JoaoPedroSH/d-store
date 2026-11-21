<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nome',
    'telefone',
    'whatsapp',
    'email',
    'data_nascimento',
    'cpf',
    'endereco',
    'observacoes',
    'preferencias',
    'ativo',
])]
class Cliente extends Model
{
    protected function casts(): array
    {
        return [
            'endereco' => 'array',
            'data_nascimento' => 'date',
            'ativo' => 'boolean',
        ];
    }

    public function negociacoes(): HasMany
    {
        return $this->hasMany(Negociacao::class);
    }

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }

    public function ehRecorrente(): bool
    {
        if (array_key_exists('vendas_count', $this->attributes)) {
            return (int) $this->attributes['vendas_count'] >= 2;
        }

        return $this->vendas()->count() >= 2;
    }

    #[Scope]
    protected function ativos(Builder $query): Builder
    {
        return $query->where('ativo', true);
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
                ->orWhereRaw('LOWER(telefone) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(whatsapp) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(email) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(cpf) LIKE ?', [$termoNormalizado]);
        });
    }
}
