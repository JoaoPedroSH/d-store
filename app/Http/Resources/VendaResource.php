<?php

namespace App\Http\Resources;

use App\Models\Venda;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Venda */
class VendaResource extends JsonResource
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
            ]),
            'variacao' => $this->whenLoaded('variacao', fn (): ?string => $this->variacao?->rotulo),
            'cliente' => $this->whenLoaded('cliente', fn (): ?array => $this->cliente === null ? null : [
                'id' => $this->cliente->getKey(),
                'nome' => $this->cliente->nome,
                'telefone' => $this->cliente->telefone,
                'whatsapp' => $this->cliente->whatsapp,
            ]),
            'fornecedor' => $this->whenLoaded('fornecedor', fn (): ?array => $this->fornecedor === null ? null : [
                'id' => $this->fornecedor->getKey(),
                'nome' => $this->fornecedor->nome_exibicao,
            ]),
            'negociacao_id' => $this->negociacao_id,
            'tipo_aquisicao' => $this->tipo_aquisicao->value,
            'tipo_aquisicao_rotulo' => $this->tipo_aquisicao->rotulo(),
            'preco_custo' => (float) $this->preco_custo,
            'preco_venda' => (float) $this->preco_venda,
            'desconto' => (float) $this->desconto,
            'valor_venda' => (float) $this->valor_venda,
            'percentual_comissao' => $this->percentual_comissao !== null
                ? (float) $this->percentual_comissao
                : null,
            'valor_comissao' => (float) $this->valor_comissao,
            'repasse_consignante' => (float) $this->repasse_consignante,
            'despesas_adicionais' => (float) $this->despesas_adicionais,
            'lucro' => (float) $this->lucro,
            'status_repasse' => $this->status_repasse->value,
            'status_repasse_rotulo' => $this->status_repasse->rotulo(),
            'repasse_pago_em' => $this->repasse_pago_em?->format('d/m/Y H:i'),
            'observacoes_pagamento' => $this->observacoes_pagamento,
            'vendida_em' => $this->vendida_em?->format('d/m/Y H:i'),
            'vendida_em_iso' => $this->vendida_em?->format('Y-m-d'),
        ];
    }
}
