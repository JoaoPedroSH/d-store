<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarPagamentoCompraRequest extends FormRequest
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
            'valor' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
