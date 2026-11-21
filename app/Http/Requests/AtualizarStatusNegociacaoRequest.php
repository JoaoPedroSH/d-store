<?php

namespace App\Http\Requests;

use App\Enums\StatusNegociacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarStatusNegociacaoRequest extends FormRequest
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
            'status' => [
                'required',
                Rule::in([
                    StatusNegociacao::Interessado->value,
                    StatusNegociacao::EmNegociacao->value,
                    StatusNegociacao::Reservado->value,
                    StatusNegociacao::Cancelado->value,
                ]),
            ],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
