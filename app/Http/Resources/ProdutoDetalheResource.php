<?php

namespace App\Http\Resources;

use App\Models\Produto;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Produto */
class ProdutoDetalheResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly WhatsAppService $whatsApp,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $url = $request->fullUrl();
        $capa = $this->imagens->firstWhere('capa', true) ?? $this->imagens->first();

        return [
            'id' => $this->getKey(),
            'nome' => $this->nome,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'descricao' => $this->descricao,
            'preco_venda' => (float) $this->preco_venda,
            'preco_promocional' => $this->preco_promocional === null ? null : (float) $this->preco_promocional,
            'status' => $this->status->value,
            'status_rotulo' => $this->status->rotulo(),
            'status_cor' => $this->status->corClasse(),
            'destaque' => $this->destaque,
            'publicado' => $this->publicado,
            'estoque' => (int) $this->estoque,
            'tem_variacoes' => $this->variacoes->isNotEmpty(),
            'categoria' => $this->whenLoaded('categoria', fn (): array => [
                'id' => $this->categoria->getKey(),
                'nome' => $this->categoria->nome,
                'slug' => $this->categoria->slug,
            ]),
            'imagens' => $this->imagens->map(fn ($imagem): array => [
                'id' => $imagem->getKey(),
                'url' => $imagem->url,
                'alt' => $imagem->alt,
                'capa' => $imagem->capa,
            ])->values()->all(),
            'provador_url' => $this->imagem_provador ? Storage::disk('public')->url($this->imagem_provador) : null,
            'imagem_url' => $capa?->url,
            'variacoes' => $this->variacoes->map(fn ($variacao): array => [
                'id' => $variacao->getKey(),
                'rotulo' => $variacao->rotulo,
                'tamanho' => $variacao->tamanho,
                'cor' => $variacao->cor,
                'estoque' => (int) $variacao->estoque,
                'status' => $variacao->status->value,
                'status_rotulo' => $variacao->status->rotulo(),
                'disponivel' => $variacao->estoque > 0 && $variacao->status->disponivel(),
                'whatsapp_url' => $this->whatsApp->linkProduto($this->resource, $variacao, $url),
            ])->values()->all(),
            'whatsapp_url' => $this->whatsApp->linkProduto($this->resource, null, $url),
            'pode_solicitar' => $this->estoque > 0 && $this->status->disponivel(),
        ];
    }
}
