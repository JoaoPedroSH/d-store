<?php

namespace App\Http\Resources;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Produto */
class ProdutoResumoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $capa = $this->relationLoaded('imagens')
            ? ($this->imagens->firstWhere('capa', true) ?? $this->imagens->first())
            : null;

        $temVariacoes = $this->relationLoaded('variacoes')
            ? $this->variacoes->isNotEmpty()
            : (int) ($this->variacoes_count ?? 0) > 0;

        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'preco_venda' => (float) $this->preco_venda,
            'preco_promocional' => $this->preco_promocional === null ? null : (float) $this->preco_promocional,
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'status_cor' => $this->status->corClasse(),
            'destaque' => $this->destaque,
            'publicado' => $this->publicado,
            'estoque' => (int) $this->estoque,
            'categoria' => $this->whenLoaded('categoria', fn (): array => [
                'id' => $this->categoria->getKey(),
                'nome' => $this->categoria->nome,
                'slug' => $this->categoria->slug,
            ]),
            'imagem_url' => $capa?->url,
            'tem_variacoes' => $temVariacoes,
        ];
    }
}
