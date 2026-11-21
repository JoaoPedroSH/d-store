<?php

namespace App\Http\Requests;

use App\Enums\StatusNegociacao;
use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalvarNegociacaoRequest extends FormRequest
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
            'produto_id' => ['required', 'integer', 'exists:produtos,id'],
            'variacao_id' => ['nullable', 'integer', 'exists:produto_variacoes,id'],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'status' => [
                'nullable',
                Rule::in([
                    StatusNegociacao::Interessado->value,
                    StatusNegociacao::EmNegociacao->value,
                    StatusNegociacao::Reservado->value,
                    StatusNegociacao::Cancelado->value,
                ]),
            ],
            'observacoes' => ['nullable', 'string'],
            'preco_venda' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'desconto' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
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
                    $validator->errors()->add(
                        'variacao_id',
                        'Selecione a variação desejada para este produto.',
                    );

                    return;
                }

                if ($this->filled('variacao_id')) {
                    $pertence = $produto->variacoes()->whereKey($this->integer('variacao_id'))->exists();

                    if (! $pertence) {
                        $validator->errors()->add(
                            'variacao_id',
                            'A variação selecionada não pertence a este produto.',
                        );
                    }
                }
            },
        ];
    }
}
