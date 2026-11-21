<?php

namespace App\Http\Resources;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Categoria */
class CategoriaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'slug' => $this->slug,
            'descricao' => $this->descricao,
            'categoria_pai_id' => $this->categoria_pai_id,
            'pai' => $this->whenLoaded('pai', fn (): ?array => $this->pai === null ? null : [
                'id' => $this->pai->getKey(),
                'nome' => $this->pai->nome,
            ]),
            'imagem_url' => $this->imagem_url,
            'ativo' => $this->ativo,
            'ordem' => (int) $this->ordem,
            'produtos_count' => (int) ($this->produtos_count ?? 0),
            'criado_em' => $this->created_at?->format('d/m/Y'),
        ];
    }
}
