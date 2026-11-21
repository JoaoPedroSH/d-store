<?php

namespace App\Http\Resources;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Cliente */
class ClienteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'telefone' => $this->telefone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'data_nascimento' => $this->data_nascimento?->format('Y-m-d'),
            'data_nascimento_formatada' => $this->data_nascimento?->format('d/m/Y'),
            'cpf' => $this->cpf,
            'endereco' => $this->endereco,
            'observacoes' => $this->observacoes,
            'preferencias' => $this->preferencias,
            'ativo' => $this->ativo,
            'vendas_count' => (int) ($this->vendas_count ?? 0),
            'total_compras' => (float) ($this->vendas_sum_valor_venda ?? 0),
            'recorrente' => (int) ($this->vendas_count ?? 0) >= 2,
            'criado_em' => $this->created_at?->format('d/m/Y'),
        ];
    }
}
