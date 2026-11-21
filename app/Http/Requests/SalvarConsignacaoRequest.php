<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalvarConsignacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('administrador') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fornecedor_id' => ['required', 'integer', 'exists:fornecedores,id'],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
            'variacao_id' => ['nullable', 'integer', 'exists:produto_variacoes,id'],
            'descricao' => ['nullable', 'string', 'max:255'],
            'quantidade_entregue' => ['required', 'integer', 'min:1', 'max:100000'],
            'percentual_comissao' => ['required', 'numeric', 'min:0', 'max:100'],
            'entregue_em' => ['required', 'date', 'before_or_equal:today'],
            'observacoes' => ['nullable', 'string'],
        ];
    }
}
