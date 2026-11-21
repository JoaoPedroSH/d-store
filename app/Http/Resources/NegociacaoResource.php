<?php

namespace App\Http\Resources;

use App\Models\Negociacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Negociacao */
class NegociacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'produto' => $this->whenLoaded('produto', fn (): ?array => $this->produto === null ? null : [
                'id' => $this->produto->getKey(),
                'nome' => $this->produto->nome,
                'sku' => $this->produto->sku,
                'preco_venda' => (float) $this->produto->preco_venda,
                'imagem_url' => $this->produto->relationLoaded('imagens')
                    ? ($this->produto->imagens->firstWhere('capa', true) ?? $this->produto->imagens->first())?->url
                    : null,
            ]),
            'variacao' => $this->whenLoaded('variacao', fn (): ?array => $this->variacao === null ? null : [
                'id' => $this->variacao->getKey(),
                'rotulo' => $this->variacao->rotulo,
            ]),
            'cliente' => $this->whenLoaded('cliente', fn (): ?array => $this->cliente === null ? null : [
                'id' => $this->cliente->getKey(),
                'nome' => $this->cliente->nome,
                'telefone' => $this->cliente->telefone,
                'whatsapp' => $this->cliente->whatsapp,
            ]),
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'preco_venda' => $this->preco_venda !== null ? (float) $this->preco_venda : null,
            'desconto' => (float) $this->desconto,
            'observacoes' => $this->observacoes,
            'aberta' => $this->estaAberta(),
            'venda_id' => $this->whenLoaded('venda', fn (): ?int => $this->venda?->getKey()),
            'historicos' => $this->whenLoaded('historicos', fn (): array => $this->historicos->map(fn ($historico): array => [
                'id' => $historico->getKey(),
                'status_anterior' => $historico->status_anterior?->rotulo(),
                'status_novo' => $historico->status_novo?->rotulo(),
                'observacao' => $historico->observacao,
                'usuario' => $historico->relationLoaded('usuario') ? $historico->usuario?->name : null,
                'criado_em' => $historico->created_at?->format('d/m/Y H:i'),
            ])->values()->all()),
            'criado_em' => $this->created_at?->format('d/m/Y H:i'),
            'atualizado_em' => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
