<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarBannerRequest;
use App\Models\Banner;
use App\Services\ImagemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    public function __construct(private readonly ImagemService $imagens)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Painel/Banners/Index', [
            'banners' => Banner::query()
                ->orderBy('ordem')
                ->orderBy('id')
                ->get(['id', 'titulo', 'subtitulo', 'imagem', 'link', 'ativo', 'ordem']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Banners/Formulario', ['banner' => null]);
    }

    public function store(SalvarBannerRequest $request): RedirectResponse
    {
        $dados = Arr::except($request->validated(), ['imagem']);

        if ($request->hasFile('imagem')) {
            $dados['imagem'] = $this->imagens->salvar($request->file('imagem'), 'banners');
        }

        Banner::query()->create($dados);

        return redirect()
            ->route('painel.banners.index')
            ->with('sucesso', 'Banner criado com sucesso.');
    }

    public function edit(Banner $banner): Response
    {
        return Inertia::render('Painel/Banners/Formulario', ['banner' => $banner]);
    }

    public function update(SalvarBannerRequest $request, Banner $banner): RedirectResponse
    {
        $dados = Arr::except($request->validated(), ['imagem']);

        if ($request->hasFile('imagem')) {
            $this->imagens->remover($banner->imagem);
            $dados['imagem'] = $this->imagens->salvar($request->file('imagem'), 'banners');
        }

        $banner->fill($dados)->save();

        return redirect()
            ->route('painel.banners.edit', $banner)
            ->with('sucesso', 'Banner atualizado.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->imagens->remover($banner->imagem);
        $banner->delete();

        return redirect()
            ->route('painel.banners.index')
            ->with('sucesso', 'Banner excluído.');
    }
}
