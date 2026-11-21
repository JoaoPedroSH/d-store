<?php

namespace App\Http\Resources;

use App\Models\MovimentacaoFinanceira;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MovimentacaoFinanceira */
class MovimentacaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'tipo' => $this->tipo,
            'tipo_rotulo' => match ($this->tipo) {
                'entrada_venda' => 'Entrada de venda',
                'saida_compra' => 'Pagamento de compra',
                'saida_repasse' => 'Repasse ao consignante',
                'estorno_repasse' => 'Estorno de repasse',
                default => ucfirst(str_replace('_', ' ', $this->tipo)),
            },
            'descricao' => $this->descricao,
            'valor' => (float) $this->valor,
            'criado_em' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}
