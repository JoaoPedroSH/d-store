<?php

namespace App\Http\Resources;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Produto */
class ProdutoAdminResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $capa = $this->relationLoaded('imagens')
            ? ($this->imagens->firstWhere('capa', true) ?? $this->imagens->first())
            : null;

        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'descricao' => $this->descricao,
            'categoria_id' => $this->categoria_id,
            'fornecedor_id' => $this->fornecedor_id,
            'tipo_aquisicao' => $this->tipo_aquisicao->value,
            'tipo_aquisicao_rotulo' => $this->tipo_aquisicao->rotulo(),
            'preco_custo' => (float) $this->preco_custo,
            'preco_venda' => (float) $this->preco_venda,
            'preco_promocional' => $this->preco_promocional === null ? null : (float) $this->preco_promocional,
            'percentual_comissao' => $this->percentual_comissao !== null ? (float) $this->percentual_comissao : null,
            'despesas_adicionais' => (float) $this->despesas_adicionais,
            'estoque' => (int) $this->estoque,
            'destaque' => $this->destaque,
            'publicado' => $this->publicado,
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'status_cor' => $this->status->corClasse(),
            'observacoes' => $this->observacoes,
            'categoria' => $this->whenLoaded('categoria', fn (): array => [
                'id' => $this->categoria->getKey(),
                'nome' => $this->categoria->nome,
            ]),
            'fornecedor' => $this->whenLoaded('fornecedor', fn (): ?array => $this->fornecedor === null ? null : [
                'id' => $this->fornecedor->getKey(),
                'nome' => $this->fornecedor->nome_exibicao,
                'percentual_comissao' => $this->fornecedor->percentual_comissao !== null
                    ? (float) $this->fornecedor->percentual_comissao
                    : null,
            ]),
            'imagens' => $this->whenLoaded('imagens', fn (): array => $this->imagens->map(fn ($imagem): array => [
                'id' => $imagem->getKey(),
                'url' => $imagem->url,
                'alt' => $imagem->alt,
                'ordem' => $imagem->ordem,
                'capa' => $imagem->capa,
            ])->values()->all()),
            'variacoes' => $this->whenLoaded('variacoes', fn (): array => $this->variacoes->map(fn ($variacao): array => [
                'id' => $variacao->getKey(),
                'tamanho' => $variacao->tamanho,
                'cor' => $variacao->cor,
                'sku' => $variacao->sku,
                'estoque' => (int) $variacao->estoque,
                'status' => $variacao->status->value,
                'rotulo' => $variacao->rotulo,
            ])->values()->all()),
            'provador_url' => $this->imagem_provador ? Storage::disk('public')->url($this->imagem_provador) : null,
            'imagem_url' => $capa?->url,
            'criado_em' => $this->created_at?->format('d/m/Y H:i'),
            'atualizado_em' => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
