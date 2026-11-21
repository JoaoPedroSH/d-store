<?php

namespace App\Models;

use App\Enums\TipoParceiro;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nome',
    'nome_fantasia',
    'cpf_cnpj',
    'telefone',
    'whatsapp',
    'email',
    'endereco',
    'tipo',
    'percentual_comissao',
    'observacoes',
    'ativo',
])]
#[Appends(['nome_exibicao'])]
class Fornecedor extends Model
{
    protected $table = 'fornecedores';

    protected function casts(): array
    {
        return [
            'endereco' => 'array',
            'tipo' => TipoParceiro::class,
            'percentual_comissao' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    public function consignacoes(): HasMany
    {
        return $this->hasMany(Consignacao::class);
    }

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }

    public function getNomeExibicaoAttribute(): string
    {
        return $this->nome_fantasia !== null && $this->nome_fantasia !== ''
            ? $this->nome_fantasia
            : $this->nome;
    }

    public function ehFornecedor(): bool
    {
        return $this->tipo->ehFornecedor();
    }

    public function ehConsignante(): bool
    {
        return $this->tipo->ehConsignante();
    }

    #[Scope]
    protected function ativos(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }

    #[Scope]
    protected function fornecedores(Builder $query): Builder
    {
        return $query->whereIn('tipo', [TipoParceiro::Fornecedor->value, TipoParceiro::Ambos->value]);
    }

    #[Scope]
    protected function consignantes(Builder $query): Builder
    {
        return $query->whereIn('tipo', [TipoParceiro::Consignante->value, TipoParceiro::Ambos->value]);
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
                ->orWhereRaw('LOWER(nome_fantasia) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(cpf_cnpj) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(telefone) LIKE ?', [$termoNormalizado])
                ->orWhereRaw('LOWER(email) LIKE ?', [$termoNormalizado]);
        });
    }
}
