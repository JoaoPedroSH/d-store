<?php

namespace App\Http\Controllers\Loja;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoResumoResource;
use App\Models\Banner;
use App\Models\Categoria;
use App\Models\Produto;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function __invoke(): Response
    {
        $banners = Banner::query()
            ->ativos()
            ->get(['id', 'titulo', 'subtitulo', 'imagem', 'link', 'ordem']);

        $categorias = Categoria::query()
            ->ativas()
            ->raizes()
            ->withCount(['produtos' => fn ($query) => $query->publicados()])
            ->orderBy('ordem')
            ->orderBy('nome')
            ->get(['id', 'nome', 'slug', 'descricao', 'imagem']);

        $destaques = Produto::query()
            ->publicados()
            ->destaques()
            ->with(['categoria:id,nome,slug', 'imagens'])
            ->latest()
            ->limit(8)
            ->get();

        $novidades = Produto::query()
            ->publicados()
            ->with(['categoria:id,nome,slug', 'imagens'])
            ->latest()
            ->limit(8)
            ->get();

        return Inertia::render('Loja/Inicio', [
            'banners' => $banners,
            'categorias' => $categorias,
            'destaques' => ProdutoResumoResource::collection($destaques),
            'novidades' => ProdutoResumoResource::collection($novidades),
        ]);
    }
}
