<?php

namespace App\Http\Requests;

use App\Models\Categoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalvarCategoriaRequest extends FormRequest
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
        $categoria = $this->route('categoria');
        $categoriaId = $categoria instanceof Categoria ? $categoria->getKey() : null;

        return [
            'nome' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categorias', 'slug')->ignore($categoriaId)],
            'descricao' => ['nullable', 'string'],
            'categoria_pai_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'imagem' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'ativo' => ['boolean'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:65535'],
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

                $categoria = $this->route('categoria');
                $paiId = $this->filled('categoria_pai_id') ? (int) $this->input('categoria_pai_id') : null;

                if ($paiId === null) {
                    return;
                }

                if ($categoria instanceof Categoria && $paiId === $categoria->getKey()) {
                    $validator->errors()->add('categoria_pai_id', 'Uma categoria não pode ser subcategoria de si mesma.');

                    return;
                }

                $pai = Categoria::query()->find($paiId);

                if ($pai !== null && $pai->categoria_pai_id !== null) {
                    $validator->errors()->add('categoria_pai_id', 'A subcategoria deve pertencer a uma categoria principal.');
                }
            },
        ];
    }
}
