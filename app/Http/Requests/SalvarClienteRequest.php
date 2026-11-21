<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalvarClienteRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:255'],
            'telefone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'data_nascimento' => ['nullable', 'date', 'before_or_equal:today'],
            'cpf' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'array'],
            'endereco.cep' => ['nullable', 'string', 'max:20'],
            'endereco.rua' => ['nullable', 'string', 'max:255'],
            'endereco.numero' => ['nullable', 'string', 'max:30'],
            'endereco.complemento' => ['nullable', 'string', 'max:255'],
            'endereco.bairro' => ['nullable', 'string', 'max:255'],
            'endereco.cidade' => ['nullable', 'string', 'max:255'],
            'endereco.estado' => ['nullable', 'string', 'max:2'],
            'observacoes' => ['nullable', 'string'],
            'preferencias' => ['nullable', 'string'],
            'ativo' => ['boolean'],
        ];
    }
}
