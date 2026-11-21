<?php

namespace App\Http\Resources;

use App\Models\Consignacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Consignacao */
class ConsignacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'fornecedor' => $this->whenLoaded('fornecedor', fn (): ?array => $this->fornecedor === null ? null : [
                'id' => $this->fornecedor->getKey(),
                'nome' => $this->fornecedor->nome_exibicao,
                'whatsapp' => $this->fornecedor->whatsapp,
            ]),
            'produto' => $this->whenLoaded('produto', fn (): ?array => $this->produto === null ? null : [
                'id' => $this->produto->getKey(),
                'nome' => $this->produto->nome,
                'sku' => $this->produto->sku,
            ]),
            'variacao' => $this->whenLoaded('variacao', fn (): ?string => $this->variacao?->rotulo),
            'descricao' => $this->descricao,
            'quantidade_entregue' => (int) $this->quantidade_entregue,
            'quantidade_vendida' => (int) $this->quantidade_vendida,
            'quantidade_devolvida' => (int) $this->quantidade_devolvida,
            'quantidade_disponivel' => $this->quantidadeDisponivel(),
            'percentual_comissao' => (float) $this->percentual_comissao,
            'entregue_em' => $this->entregue_em?->format('d/m/Y'),
            'observacoes' => $this->observacoes,
            'criado_em' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}
