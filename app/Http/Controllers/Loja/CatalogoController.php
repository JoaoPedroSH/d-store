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
            'ordenar' => ['nullable', 'string', 'in:recentes,menor_preco,maior_preco,nome'],
        ]);

        $categoriaSelecionada = null;

        if (filled($filtros['categoria'] ?? null)) {
            $categoriaSelecionada = Categoria::query()
                ->ativas()
                ->where('slug', $filtros['categoria'])
                ->first();
        }

        $produtos = Produto::query()
            ->publicados()
            ->with(['categoria:id,nome,slug', 'imagens'])
            ->busca($filtros['busca'] ?? null)
            ->when($categoriaSelecionada !== null, function (Builder $query) use ($categoriaSelecionada): void {
                $ids = $categoriaSelecionada->filhos()->pluck('id')->push($categoriaSelecionada->getKey());
                $query->whereIn('categoria_id', $ids->all());
            })
            ->when(($filtros['ordenar'] ?? 'recentes') === 'menor_preco', fn (Builder $query) => $query->orderBy('preco_venda'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'maior_preco', fn (Builder $query) => $query->orderByDesc('preco_venda'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'nome', fn (Builder $query) => $query->orderBy('nome'))
            ->when(($filtros['ordenar'] ?? 'recentes') === 'recentes', fn (Builder $query) => $query->latest())
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Produto $produto) => (new ProdutoResumoResource($produto))->resolve());

        $categorias = Categoria::query()
            ->ativas()
            ->raizes()
            ->with(['filhos' => fn ($query) => $query->ativas()])
            ->withCount(['produtos' => fn ($query) => $query->publicados()])
            ->orderBy('ordem')
            ->orderBy('nome')
            ->get(['id', 'nome', 'slug', 'imagem']);

        return Inertia::render('Loja/Catalogo', [
            'produtos' => $produtos,
            'categorias' => $categorias,
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'categoria' => $categoriaSelecionada?->slug ?? '',
                'ordenar' => $filtros['ordenar'] ?? 'recentes',
            ],
            'categoria_selecionada' => $categoriaSelecionada?->only(['id', 'nome', 'slug', 'descricao']),
        ]);
    }
}
