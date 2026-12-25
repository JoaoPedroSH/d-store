<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarConfiguracaoRequest;
use App\Services\ConfiguracaoService;
use App\Services\ImagemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class ConfiguracaoController extends Controller
{
    public function __construct(
        private readonly ConfiguracaoService $configuracoes,
        private readonly ImagemService $imagens,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Painel/Configuracoes/Index', [
            'valores' => $this->configuracoes->todas(),
            'midia_url' => $this->imagens->url($this->configuracoes->obter('loja_midia_universo')),
            'fontes' => config('loja.fontes'),
            'padroes' => config('loja.padroes'),
        ]);
    }

    public function update(SalvarConfiguracaoRequest $request): RedirectResponse
    {
        $dados = $request->validated();

        if ($request->hasFile('logo')) {
            $this->imagens->remover($this->configuracoes->obter('loja_logo'));
            $dados['loja_logo'] = $this->imagens->salvar($request->file('logo'), 'identidade');
        }

        if ($request->hasFile('favicon')) {
            $this->imagens->remover($this->configuracoes->obter('loja_favicon'));
            $dados['loja_favicon'] = $this->imagens->salvar($request->file('favicon'), 'identidade');
        }

        $anterior = $this->configuracoes->obter('loja_midia_universo');
        if ($request->hasFile('midia_universo')) {
            $dados['loja_midia_universo'] = $this->imagens->salvar($request->file('midia_universo'), 'universo');
        } elseif ($request->boolean('remover_midia')) {
            $dados['loja_midia_universo'] = '';
        }

        $dados = Arr::except($dados, ['logo', 'favicon', 'midia_universo', 'remover_midia']);
        $dados['identidades_sincronizadas'] = $request->boolean('identidades_sincronizadas') ? '1' : '0';

        $this->configuracoes->definirVarias($dados);
        if (isset($dados['loja_midia_universo']) && $anterior !== $dados['loja_midia_universo']) {
            $this->imagens->remover($anterior);
        }

        return back()->with('sucesso', 'Configurações salvas.');
    }

    public function restaurar(): RedirectResponse
    {
        $this->configuracoes->definirVarias(config('loja.padroes'));

        return back()->with('sucesso', 'Configurações restauradas para o padrão.');
    }
}
