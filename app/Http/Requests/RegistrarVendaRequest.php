<?php

namespace App\Http\Requests;

use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegistrarVendaRequest extends FormRequest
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
            'negociacao_id' => ['nullable', 'integer', 'exists:negociacoes,id'],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'produto_id' => ['required', 'integer', 'exists:produtos,id'],
            'variacao_id' => ['nullable', 'integer', 'exists:produto_variacoes,id'],
            'consignacao_id' => ['nullable', 'integer', 'exists:consignacoes,id'],
            'preco_venda' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'desconto' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'despesas_adicionais' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'percentual_comissao' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'vendida_em' => ['nullable', 'date'],
            'observacoes_pagamento' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $produto = Produto::query()->find($this->integer('produto_id'));

                if ($produto === null) {
                    return;
                }

                if ($produto->variacoes()->exists() && ! $this->filled('variacao_id')) {
                    $validator->errors()->add('variacao_id', 'Selecione a variação vendida.');
                }

                if ($this->filled('variacao_id')) {
                    $pertence = $produto->variacoes()->whereKey($this->integer('variacao_id'))->exists();

                    if (! $pertence) {
                        $validator->errors()->add('variacao_id', 'A variação selecionada não pertence a este produto.');
                    }
                }

                $desconto = (float) $this->input('desconto', 0);

                if ($desconto > (float) $this->input('preco_venda')) {
                    $validator->errors()->add('desconto', 'O desconto não pode ser maior que o preço de venda.');
                }
            },
        ];
    }
}
