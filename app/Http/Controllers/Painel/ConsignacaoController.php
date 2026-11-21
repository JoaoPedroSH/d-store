<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarDevolucaoConsignacaoRequest;
use App\Http\Requests\SalvarConsignacaoRequest;
use App\Http\Resources\ConsignacaoResource;
use App\Models\Consignacao;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Services\ConsignacaoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConsignacaoController extends Controller
{
    public function __construct(private readonly ConsignacaoService $consignacoes)
    {
    }

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'fornecedor_id' => ['nullable', 'integer'],
            'situacao' => ['nullable', 'string', 'in:abertas,encerradas'],
        ]);

        $consulta = Consignacao::query()
            ->with(['fornecedor:id,nome,nome_fantasia,whatsapp', 'produto:id,nome,sku', 'variacao'])
            ->when($filtros['fornecedor_id'] ?? null, fn (Builder $query, $fornecedorId) => $query->where('fornecedor_id', $fornecedorId))
            ->when(($filtros['situacao'] ?? null) === 'abertas', fn (Builder $query) => $query->whereRaw('quantidade_entregue - quantidade_vendida - quantidade_devolvida > 0'))
            ->when(($filtros['situacao'] ?? null) === 'encerradas', fn (Builder $query) => $query->whereRaw('quantidade_entregue - quantidade_vendida - quantidade_devolvida <= 0'));

        return Inertia::render('Painel/Consignacoes/Index', [
            'consignacoes' => $consulta
                ->latest('entregue_em')
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Consignacao $consignacao) => (new ConsignacaoResource($consignacao))->resolve()),
            'fornecedores' => Fornecedor::query()->consignantes()->orderBy('nome')->get(['id', 'nome', 'nome_fantasia']),
            'filtros' => [
                'fornecedor_id' => $filtros['fornecedor_id'] ?? '',
                'situacao' => $filtros['situacao'] ?? '',
            ],
            'resumo' => [
                'pecas_em_consignacao' => (int) Consignacao::query()
                    ->selectRaw('COALESCE(SUM(quantidade_entregue - quantidade_vendida - quantidade_devolvida), 0) as total')
                    ->value('total'),
                'consignantes_ativos' => Fornecedor::query()->where('ativo', true)->consignantes()->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Consignacoes/Formulario', $this->opcoes());
    }

    public function store(SalvarConsignacaoRequest $request): RedirectResponse
    {
        $consignacao = $this->consignacoes->registrar($request->validated());

        return redirect()
            ->route('painel.consignacoes.show', $consignacao)
            ->with('sucesso', 'Consignação registrada com sucesso.');
    }

    public function show(Consignacao $consignacao): Response
    {
        $consignacao->load(['fornecedor', 'produto:id,nome,sku', 'variacao', 'vendas.produto:id,nome', 'vendas.cliente:id,nome']);

        return Inertia::render('Painel/Consignacoes/Detalhe', [
            'consignacao' => (new ConsignacaoResource($consignacao))->resolve(),
            'vendas' => $consignacao->vendas
                ->map(fn ($venda): array => [
                    'id' => $venda->getKey(),
                    'produto' => $venda->produto?->nome,
                    'cliente' => $venda->cliente?->nome,
                    'valor_venda' => (float) $venda->valor_venda,
                    'valor_comissao' => (float) $venda->valor_comissao,
                    'repasse_consignante' => (float) $venda->repasse_consignante,
                    'status_repasse' => $venda->status_repasse->rotulo(),
                    'vendida_em' => $venda->vendida_em?->format('d/m/Y'),
                ]),
        ]);
    }

    public function devolucao(RegistrarDevolucaoConsignacaoRequest $request, Consignacao $consignacao): RedirectResponse
    {
        $this->consignacoes->registrarDevolucao(
            $consignacao,
            (int) $request->validated('quantidade'),
            $request->validated('observacao'),
        );

        return back()->with('sucesso', 'Devolução registrada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoes(): array
    {
        return [
            'fornecedores' => Fornecedor::query()
                ->where('ativo', true)
                ->consignantes()
                ->orderBy('nome')
                ->get(['id', 'nome', 'nome_fantasia', 'percentual_comissao']),
            'produtos' => Produto::query()
                ->where('tipo_aquisicao', 'consignado')
                ->with('variacoes')
                ->orderBy('nome')
                ->get()
                ->map(fn (Produto $produto): array => [
                    'id' => $produto->getKey(),
                    'nome' => $produto->nome,
                    'sku' => $produto->sku,
                    'percentual_comissao' => $produto->percentualComissaoEfetivo(),
                    'variacoes' => $produto->variacoes->map(fn ($variacao): array => [
                        'id' => $variacao->getKey(),
                        'rotulo' => $variacao->rotulo,
                    ])->values()->all(),
                ]),
        ];
    }
}
