<?php

namespace App\Http\Requests;

use App\Enums\TipoParceiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalvarFornecedorRequest extends FormRequest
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
            'nome_fantasia' => ['nullable', 'string', 'max:255'],
            'cpf_cnpj' => ['nullable', 'string', 'max:20'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'endereco' => ['nullable', 'array'],
            'endereco.cep' => ['nullable', 'string', 'max:20'],
            'endereco.rua' => ['nullable', 'string', 'max:255'],
            'endereco.numero' => ['nullable', 'string', 'max:30'],
            'endereco.complemento' => ['nullable', 'string', 'max:255'],
            'endereco.bairro' => ['nullable', 'string', 'max:255'],
            'endereco.cidade' => ['nullable', 'string', 'max:255'],
            'endereco.estado' => ['nullable', 'string', 'max:2'],
            'tipo' => ['required', Rule::enum(TipoParceiro::class)],
            'percentual_comissao' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'observacoes' => ['nullable', 'string'],
            'ativo' => ['boolean'],
        ];
    }
}
