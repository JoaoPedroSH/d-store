<?php

namespace App\Http\Controllers\Painel;

use App\Enums\StatusRepasse;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarVendaRequest;
use App\Http\Resources\VendaResource;
use App\Models\Cliente;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Models\Venda;
use App\Services\VendaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendaController extends Controller
{
    public function __construct(private readonly VendaService $vendas) {}

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'tipo_aquisicao' => ['nullable', 'string', 'in:proprio,consignado'],
            'status_repasse' => ['nullable', 'string', 'in:pendente,pago'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);

        $consulta = Venda::query()
            ->with(['produto:id,nome,sku', 'variacao', 'cliente:id,nome,telefone,whatsapp', 'fornecedor:id,nome,nome_fantasia'])
            ->busca($filtros['busca'] ?? null)
            ->when($filtros['tipo_aquisicao'] ?? null, fn (Builder $query, $tipo) => $query->where('tipo_aquisicao', $tipo))
            ->when($filtros['status_repasse'] ?? null, fn (Builder $query, $status) => $query->where('status_repasse', $status))
            ->when($filtros['inicio'] ?? null, fn (Builder $query, $inicio) => $query->whereDate('vendida_em', '>=', $inicio))
            ->when($filtros['fim'] ?? null, fn (Builder $query, $fim) => $query->whereDate('vendida_em', '<=', $fim));

        $resumo = (clone $consulta)
            ->reorder()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(valor_venda), 0) as faturamento, COALESCE(SUM(lucro), 0) as lucro, COALESCE(SUM(valor_comissao), 0) as comissoes')
            ->first();

        return Inertia::render('Painel/Vendas/Index', [
            'vendas' => $consulta
                ->latest('vendida_em')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Venda $venda) => (new VendaResource($venda))->resolve()),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'tipo_aquisicao' => $filtros['tipo_aquisicao'] ?? '',
                'status_repasse' => $filtros['status_repasse'] ?? '',
                'inicio' => $filtros['inicio'] ?? '',
                'fim' => $filtros['fim'] ?? '',
            ],
            'resumo' => [
                'total' => (int) ($resumo->total ?? 0),
                'faturamento' => (float) ($resumo->faturamento ?? 0),
                'lucro' => (float) ($resumo->lucro ?? 0),
                'comissoes' => (float) ($resumo->comissoes ?? 0),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $negociacao = null;

        $negociacaoId = $request->input('negociacao') ?? $request->input('negociacao_id');

        if ($negociacaoId) {
            $negociacao = Negociacao::query()
                ->with(['produto:id,nome,sku,preco_venda,preco_promocional', 'produto.imagens', 'variacao', 'cliente:id,nome,telefone'])
                ->find((int) $negociacaoId);
        }

        return Inertia::render('Painel/Vendas/Formulario', [
            'produtos' => Produto::query()
                ->with(['variacoes', 'imagens', 'consignacoes', 'fornecedor:id,nome,nome_fantasia'])
                ->orderBy('nome')
                ->get()
                ->map(fn (Produto $produto): array => [
                    'id' => $produto->getKey(),
                    'nome' => $produto->nome,
                    'sku' => $produto->sku,
                    'preco_venda' => $produto->precoAtual(),
                    'preco_custo' => (float) $produto->preco_custo,
                    'percentual_comissao' => $produto->percentualComissaoEfetivo(),
                    'tipo_aquisicao' => $produto->tipo_aquisicao->value,
                    'tipo_aquisicao_rotulo' => $produto->tipo_aquisicao->rotulo(),
                    'estoque' => (int) $produto->estoque,
                    'fornecedor' => $produto->fornecedor?->nome_exibicao,
                    'imagem_url' => ($produto->imagens->firstWhere('capa', true) ?? $produto->imagens->first())?->url,
                    'variacoes' => $produto->variacoes->map(fn ($variacao): array => [
                        'id' => $variacao->getKey(),
                        'rotulo' => $variacao->rotulo,
                        'estoque' => (int) $variacao->estoque,
                        'disponivel' => $variacao->estoque > 0,
                    ])->values()->all(),
                    'consignacoes' => $produto->consignacoes
                        ->filter(fn ($consignacao): bool => $consignacao->quantidadeDisponivel() > 0)
                        ->map(fn ($consignacao): array => [
                            'id' => $consignacao->getKey(),
                            'rotulo' => "Entrada {$consignacao->entregue_em?->format('d/m/Y')} — {$consignacao->quantidadeDisponivel()} disponíveis",
                            'quantidade_disponivel' => $consignacao->quantidadeDisponivel(),
                            'variacao_id' => $consignacao->variacao_id,
                        ])->values()->all(),
                ]),
            'clientes' => Cliente::query()
                ->where('ativo', true)
                ->orderBy('nome')
                ->get(['id', 'nome', 'telefone']),
            'negociacao_pre_selecionada' => $negociacao === null ? null : [
                'id' => $negociacao->getKey(),
                'produto_id' => $negociacao->produto_id,
                'variacao_id' => $negociacao->variacao_id,
                'cliente_id' => $negociacao->cliente_id,
                'preco_venda' => $negociacao->preco_venda !== null ? (float) $negociacao->preco_venda : $negociacao->produto?->precoAtual(),
                'desconto' => (float) $negociacao->desconto,
                'produto_nome' => $negociacao->produto?->nome,
                'cliente_nome' => $negociacao->cliente?->nome,
            ],
        ]);
    }

    public function store(RegistrarVendaRequest $request): RedirectResponse
    {
        $venda = $this->vendas->registrar($request->validated());

        return redirect()
            ->route('painel.vendas.show', $venda)
            ->with('sucesso', 'Venda registrada com sucesso.');
    }

    public function show(Venda $venda): Response
    {
        $venda->load([
            'produto:id,nome,sku,descricao',
            'produto.imagens',
            'variacao',
            'cliente:id,nome,telefone,whatsapp,email',
            'fornecedor:id,nome,nome_fantasia',
            'consignacao',
            'negociacao',
            'movimentacoes',
        ]);

        return Inertia::render('Painel/Vendas/Detalhe', [
            'venda' => (new VendaResource($venda))->resolve(),
            'movimentacoes' => $venda->movimentacoes
                ->map(fn ($movimentacao): array => [
                    'id' => $movimentacao->getKey(),
                    'tipo' => $movimentacao->tipo,
                    'descricao' => $movimentacao->descricao,
                    'valor' => (float) $movimentacao->valor,
                    'criado_em' => $movimentacao->created_at?->format('d/m/Y H:i'),
                ]),
            'status_repasse_opcoes' => collect(StatusRepasse::cases())
                ->map(fn (StatusRepasse $status): array => [
                    'valor' => $status->value,
                    'rotulo' => $status->rotulo(),
                ]),
        ]);
    }
}
