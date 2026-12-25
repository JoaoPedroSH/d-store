<?php

namespace App\Http\Controllers\Painel;

use App\Enums\StatusNegociacao;
use App\Http\Controllers\Controller;
use App\Http\Requests\AtualizarStatusNegociacaoRequest;
use App\Http\Requests\SalvarNegociacaoRequest;
use App\Http\Resources\NegociacaoResource;
use App\Models\Cliente;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Services\NegociacaoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NegociacaoController extends Controller
{
    public function __construct(private readonly NegociacaoService $negociacoes) {}

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        return Inertia::render('Painel/Negociacoes/Index', [
            'negociacoes' => Negociacao::query()
                ->with(['produto:id,nome,sku,preco_venda,preco_promocional', 'produto.imagens', 'variacao', 'cliente:id,nome,telefone,whatsapp', 'venda'])
                ->busca($filtros['busca'] ?? null)
                ->when($filtros['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Negociacao $negociacao) => (new NegociacaoResource($negociacao))->resolve()),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'status' => $filtros['status'] ?? '',
            ],
            'status_opcoes' => $this->statusOpcoes(),
            'totais' => [
                'abertas' => Negociacao::query()->abertas()->count(),
                'reservadas' => Negociacao::query()->where('status', StatusNegociacao::Reservado->value)->count(),
                'convertidas_mes' => Negociacao::query()
                    ->where('status', StatusNegociacao::Vendido->value)
                    ->whereBetween('updated_at', [now()->startOfMonth(), now()])
                    ->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Negociacoes/Formulario', [
            'negociacao' => null,
            ...$this->opcoes(),
        ]);
    }

    public function store(SalvarNegociacaoRequest $request): RedirectResponse
    {
        $negociacao = $this->negociacoes->criar($request->validated());

        return redirect()
            ->route('painel.negociacoes.edit', $negociacao)
            ->with('sucesso', 'Negociação registrada com sucesso.');
    }

    public function edit(Negociacao $negociacao): Response
    {
        $negociacao->load(['produto:id,nome,sku,preco_venda,preco_promocional', 'produto.imagens', 'variacao', 'cliente:id,nome,telefone', 'venda', 'historicos.usuario']);

        return Inertia::render('Painel/Negociacoes/Formulario', [
            'negociacao' => (new NegociacaoResource($negociacao))->resolve(),
            ...$this->opcoes(),
        ]);
    }

    public function update(SalvarNegociacaoRequest $request, Negociacao $negociacao): RedirectResponse
    {
        $this->negociacoes->atualizar($negociacao, $request->validated());

        return redirect()
            ->route('painel.negociacoes.edit', $negociacao)
            ->with('sucesso', 'Negociação atualizada.');
    }

    public function alterarStatus(AtualizarStatusNegociacaoRequest $request, Negociacao $negociacao): RedirectResponse
    {
        $novoStatus = StatusNegociacao::from($request->validated('status'));

        $this->negociacoes->alterarStatus(
            $negociacao,
            $novoStatus,
            $request->validated('observacao'),
        );

        return back()->with('sucesso', 'Status da negociação atualizado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoes(): array
    {
        return [
            'produtos' => Produto::query()
                ->where('publicado', true)
                ->with(['variacoes', 'imagens'])
                ->orderBy('nome')
                ->get()
                ->map(fn (Produto $produto): array => [
                    'id' => $produto->getKey(),
                    'nome' => $produto->nome,
                    'sku' => $produto->sku,
                    'preco_venda' => $produto->precoAtual(),
                    'estoque' => (int) $produto->estoque,
                    'status' => $produto->status->rotulo(),
                    'imagem_url' => ($produto->imagens->firstWhere('capa', true) ?? $produto->imagens->first())?->url,
                    'variacoes' => $produto->variacoes->map(fn ($variacao): array => [
                        'id' => $variacao->getKey(),
                        'rotulo' => $variacao->rotulo,
                        'estoque' => (int) $variacao->estoque,
                        'disponivel' => $variacao->estoque > 0,
                    ])->values()->all(),
                ]),
            'clientes' => Cliente::query()
                ->where('ativo', true)
                ->orderBy('nome')
                ->get(['id', 'nome', 'telefone', 'whatsapp']),
            'status_opcoes' => $this->statusOpcoes(),
        ];
    }

    /**
     * @return array<int, array{valor: string, rotulo: string}>
     */
    private function statusOpcoes(): array
    {
        return collect(StatusNegociacao::cases())
            ->map(fn (StatusNegociacao $status): array => [
                'valor' => $status->value,
                'rotulo' => $status->rotulo(),
            ])
            ->all();
    }
}
