<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalvarCompraRequest extends FormRequest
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
            'quantidade' => ['required', 'integer', 'min:1', 'max:100000'],
            'custo_unitario' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'despesas_adicionais' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'condicoes_pagamento' => ['nullable', 'string', 'max:255'],
            'valor_pago' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'comprada_em' => ['required', 'date', 'before_or_equal:today'],
            'observacoes' => ['nullable', 'string'],
        ];
    }
}
