<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarDevolucaoConsignacaoRequest extends FormRequest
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
            'quantidade' => ['required', 'integer', 'min:1', 'max:100000'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
