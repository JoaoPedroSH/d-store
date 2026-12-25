<?php

namespace App\Http\Controllers\Loja;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoDetalheResource;
use App\Http\Resources\ProdutoResumoResource;
use App\Models\Produto;
use App\Services\WhatsAppService;
use Inertia\Inertia;
use Inertia\Response;

class ProdutoController extends Controller
{
    public function __construct(private readonly WhatsAppService $whatsApp) {}

    public function __invoke(string $slug): Response
    {
        $produto = Produto::query()
            ->publicados()
            ->where('slug', $slug)
            ->with([
                'categoria:id,nome,slug',
                'imagens',
                'variacoes' => fn ($query) => $query->orderByRaw('CASE WHEN tamanho IS NULL THEN 1 ELSE 0 END, tamanho ASC')->orderBy('id'),
            ])
            ->firstOrFail();

        $relacionados = Produto::query()
            ->publicados()
            ->where('categoria_id', $produto->categoria_id)
            ->whereKeyNot($produto->getKey())
            ->with(['categoria:id,nome,slug', 'imagens'])
            ->latest()
            ->limit(4)
            ->get();

        return Inertia::render('Loja/Produto', [
            'produto' => (new ProdutoDetalheResource($produto, $this->whatsApp))->resolve(),
            'relacionados' => ProdutoResumoResource::collection($relacionados)->resolve(),
        ]);
    }
}
