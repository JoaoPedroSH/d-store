<?php

namespace App\Http\Requests;

use App\Enums\StatusProduto;
use App\Enums\TipoAquisicao;
use App\Models\Fornecedor;
use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalvarProdutoRequest extends FormRequest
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
        $produto = $this->route('produto');
        $produtoId = $produto instanceof Produto ? $produto->getKey() : null;

        return [
            'nome' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('produtos', 'slug')->ignore($produtoId)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('produtos', 'sku')->ignore($produtoId)],
            'descricao' => ['nullable', 'string'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'fornecedor_id' => ['nullable', 'integer', 'exists:fornecedores,id'],
            'tipo_aquisicao' => ['required', Rule::enum(TipoAquisicao::class)],
            'preco_custo' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'preco_venda' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
            'preco_promocional' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'lt:preco_venda'],
            'percentual_comissao' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'despesas_adicionais' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'estoque' => ['nullable', 'integer', 'min:0'],
            'destaque' => ['boolean'],
            'publicado' => ['boolean'],
            'status' => ['nullable', Rule::enum(StatusProduto::class)],
            'observacoes' => ['nullable', 'string'],
            'variacoes' => ['nullable', 'array'],
            'variacoes.*.id' => ['nullable', 'integer'],
            'variacoes.*.tamanho' => ['nullable', 'string', 'max:30'],
            'variacoes.*.cor' => ['nullable', 'string', 'max:60'],
            'variacoes.*.sku' => ['nullable', 'string', 'max:100'],
            'variacoes.*.estoque' => ['nullable', 'integer', 'min:0'],
            'recorte_provador' => ['nullable', 'image', 'mimes:png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            'remover_recorte' => ['boolean'],
            'imagens' => ['nullable', 'array'],
            'imagens.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remover_imagens' => ['nullable', 'array'],
            'remover_imagens.*' => ['integer'],
            'imagem_capa_id' => ['nullable', 'integer'],
            'nova_capa' => ['nullable', 'integer', 'min:0', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'preco_promocional.lt' => 'O preço promocional deve ser menor que o preço de venda.',
            'preco_promocional.min' => 'O preço promocional deve ser positivo.',
            'preco_promocional.decimal' => 'Informe o preço promocional com até duas casas decimais.',
            'preco_venda.decimal' => 'Informe o preço de venda com até duas casas decimais.',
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

                $tipo = TipoAquisicao::tryFrom((string) $this->input('tipo_aquisicao'));

                if ($tipo !== TipoAquisicao::Consignado) {
                    return;
                }

                $fornecedor = $this->filled('fornecedor_id')
                    ? Fornecedor::query()->find($this->integer('fornecedor_id'))
                    : null;

                if ($fornecedor === null) {
                    $validator->errors()->add(
                        'fornecedor_id',
                        'Informe o consignante responsável pelo produto consignado.',
                    );

                    return;
                }

                if (! $fornecedor->ehConsignante()) {
                    $validator->errors()->add(
                        'fornecedor_id',
                        'O parceiro selecionado não está cadastrado como consignante.',
                    );
                }

                if ($this->input('percentual_comissao') === null && $fornecedor->percentual_comissao === null) {
                    $validator->errors()->add(
                        'percentual_comissao',
                        'Informe o percentual de comissão da loja ou cadastre um percentual padrão no consignante.',
                    );
                }
            },
        ];
    }
}
