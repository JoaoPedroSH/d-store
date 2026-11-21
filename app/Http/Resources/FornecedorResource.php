<?php

namespace App\Http\Resources;

use App\Models\Fornecedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Fornecedor */
class FornecedorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'nome_exibicao' => $this->nome_exibicao,
            'nome_fantasia' => $this->nome_fantasia,
            'cpf_cnpj' => $this->cpf_cnpj,
            'telefone' => $this->telefone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'endereco' => $this->endereco,
            'tipo' => $this->tipo->value,
            'tipo_rotulo' => $this->tipo->rotulo(),
            'percentual_comissao' => $this->percentual_comissao !== null
                ? (float) $this->percentual_comissao
                : null,
            'observacoes' => $this->observacoes,
            'ativo' => $this->ativo,
            'produtos_count' => (int) ($this->produtos_count ?? 0),
            'criado_em' => $this->created_at?->format('d/m/Y'),
        ];
    }
}
