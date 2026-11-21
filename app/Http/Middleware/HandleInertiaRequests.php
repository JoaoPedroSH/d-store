<?php

namespace App\Http\Middleware;

use App\Models\Categoria;
use App\Services\ConfiguracaoService;
use App\Services\ImagemService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly ConfiguracaoService $configuracoes,
        private readonly ImagemService $imagens,
    ) {
    }

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $usuario = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $usuario === null ? null : [
                    'id' => $usuario->getKey(),
                    'nome' => $usuario->name,
                    'email' => $usuario->email,
                    'administrador' => $usuario->hasRole('administrador'),
                ],
            ],
            'loja' => fn (): array => $this->loja(),
            'tema_site' => fn (): array => $this->configuracoes->temaSite(),
            'tema_painel' => fn (): array => $this->configuracoes->temaPainel(),
            'categorias_loja' => fn (): array => $this->categoriasDaLoja($request),
            'flash' => [
                'sucesso' => fn (): ?string => $request->session()->get('sucesso'),
                'erro' => fn (): ?string => $request->session()->get('erro'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loja(): array
    {
        $loja = $this->configuracoes->loja();

        return [
            ...$loja,
            'logo_url' => $this->imagens->url($loja['logo']),
            'favicon_url' => $this->imagens->url($loja['favicon']),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categoriasDaLoja(Request $request): array
    {
        if ($request->is('painel', 'painel/*')) {
            return [];
        }

        return Categoria::query()
            ->ativas()
            ->raizes()
            ->with(['filhos' => fn ($query) => $query->ativas()])
            ->orderBy('ordem')
            ->orderBy('nome')
            ->get(['id', 'nome', 'slug', 'imagem'])
            ->toArray();
    }
}
