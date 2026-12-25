<?php

namespace App\Http\Controllers\Loja;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoResumoResource;
use App\Models\Categoria;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogoController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'string', 'max:255'],
            'destaques' => ['nullable', 'boolean'],
            'ordenar' => ['nullable', 'string', 'in:recentes,menor_preco,maior_preco,nome'],
        ]);

        $destaques = (bool) ($filtros['destaques'] ?? false);
        $categorias = Categoria::arvoreLoja();
        $categoriaSelecionada = null;

        if (filled($filtros['categoria'] ?? null)) {
            $slug = $filtros['categoria'];
            $categoriaSelecionada = $categorias->firstWhere('slug', $slug)
                ?? $categorias->pluck('filhos')->collapse()->firstWhere('slug', $slug);
            abort_if($categoriaSelecionada === null, 404);
        }

        $produtos = Produto::query()
            ->publicados()
            ->when($destaques, fn (Builder $query) => $query->destaques())
            ->with(['categoria:id,nome,slug', 'imagens'])
            ->busca($filtros['busca'] ?? null)
            ->when($categoriaSelecionada !== null, function (Builder $query) use ($categoriaSelecionada): void {
                $ids = $categoriaSelecionada->categoria_pai_id === null ? $categoriaSelecionada->filhos->modelKeys() : [];
                $query->whereIn('categoria_id', [...$ids, $categoriaSelecionada->getKey()]);
            })
            ->when(($filtros['ordenar'] ?? 'recentes') === 'menor_preco', fn (Builder $query) => $query->orderByRaw('COALESCE(preco_promocional, preco_venda) ASC'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'maior_preco', fn (Builder $query) => $query->orderByRaw('COALESCE(preco_promocional, preco_venda) DESC'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'nome', fn (Builder $query) => $query->orderBy('nome'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'recentes', fn (Builder $query) => $query->latest())
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Produto $produto) => (new ProdutoResumoResource($produto))->resolve());

        return Inertia::render('Loja/Catalogo', [
            'produtos' => $produtos,
            'categorias_loja' => $categorias,
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'categoria' => $categoriaSelecionada?->slug ?? '',
                'destaques' => $destaques,
                'ordenar' => $filtros['ordenar'] ?? 'recentes',
            ],
            'categoria_selecionada' => $categoriaSelecionada?->only(['id', 'nome', 'slug', 'descricao']),
        ]);
    }
}
