<?php

namespace App\Http\Resources;

use App\Models\Compra;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Compra */
class CompraResource extends JsonResource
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
            ]),
            'produto' => $this->whenLoaded('produto', fn (): ?array => $this->produto === null ? null : [
                'id' => $this->produto->getKey(),
                'nome' => $this->produto->nome,
                'sku' => $this->produto->sku,
            ]),
            'variacao' => $this->whenLoaded('variacao', fn (): ?string => $this->variacao?->rotulo),
            'descricao' => $this->descricao,
            'quantidade' => (int) $this->quantidade,
            'custo_unitario' => (float) $this->custo_unitario,
            'custo_total' => (float) $this->custo_total,
            'despesas_adicionais' => (float) $this->despesas_adicionais,
            'total_geral' => round((float) $this->custo_total + (float) $this->despesas_adicionais, 2),
            'condicoes_pagamento' => $this->condicoes_pagamento,
            'valor_pago' => (float) $this->valor_pago,
            'valor_pendente' => (float) $this->valor_pendente,
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'comprada_em' => $this->comprada_em?->format('d/m/Y'),
            'observacoes' => $this->observacoes,
            'criado_em' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}
