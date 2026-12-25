<?php

namespace App\Http\Controllers\Loja;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoResumoResource;
use App\Models\Banner;
use App\Models\Produto;
use App\Services\ConfiguracaoService;
use App\Services\ImagemService;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function __invoke(ConfiguracaoService $configuracoes, ImagemService $imagens): Response
    {
        $banners = Banner::query()
            ->ativos()
            ->get(['id', 'titulo', 'subtitulo', 'imagem', 'link', 'ordem']);

        $destaques = Produto::query()
            ->publicados()
            ->destaques()
            ->latest()
            ->limit(8)
            ->get();

        $novidades = Produto::query()
            ->publicados()
            ->latest()
            ->limit(8)
            ->get();

        $destaques->concat($novidades)->load(['categoria:id,nome,slug', 'imagens']);

        return Inertia::render('Loja/Inicio', [
            'banners' => $banners,
            'midia_url' => $imagens->url($configuracoes->obter('loja_midia_universo')),
            'destaques' => ProdutoResumoResource::collection($destaques)->resolve(),
            'novidades' => ProdutoResumoResource::collection($novidades)->resolve(),
        ]);
    }
}
