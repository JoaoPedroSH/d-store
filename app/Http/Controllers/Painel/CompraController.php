<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrarPagamentoCompraRequest;
use App\Http\Requests\SalvarCompraRequest;
use App\Http\Resources\CompraResource;
use App\Models\Compra;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Services\CompraService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompraController extends Controller
{
    public function __construct(private readonly CompraService $compras)
    {
    }

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:pendente,parcial,pago'],
            'fornecedor_id' => ['nullable', 'integer'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);

        $consulta = Compra::query()
            ->with(['fornecedor:id,nome,nome_fantasia', 'produto:id,nome,sku', 'variacao'])
            ->when($filtros['busca'] ?? null, fn (Builder $query, $busca) => $query->where(function (Builder $consulta) use ($busca): void {
                $consulta->where('descricao', 'like', "%{$busca}%")
                    ->orWhereHas('fornecedor', fn (Builder $fornecedor) => $fornecedor->where('nome', 'like', "%{$busca}%"))
                    ->orWhereHas('produto', fn (Builder $produto) => $produto->where('nome', 'like', "%{$busca}%"));
            }))
            ->when($filtros['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filtros['fornecedor_id'] ?? null, fn (Builder $query, $fornecedorId) => $query->where('fornecedor_id', $fornecedorId))
            ->when($filtros['inicio'] ?? null, fn (Builder $query, $inicio) => $query->whereDate('comprada_em', '>=', $inicio))
            ->when($filtros['fim'] ?? null, fn (Builder $query, $fim) => $query->whereDate('comprada_em', '<=', $fim));

        $resumo = (clone $consulta)
            ->reorder()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(custo_total + despesas_adicionais), 0) as valor_total, COALESCE(SUM(valor_pendente), 0) as pendente')
            ->first();

        return Inertia::render('Painel/Compras/Index', [
            'compras' => $consulta
                ->latest('comprada_em')
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Compra $compra) => (new CompraResource($compra))->resolve()),
            'fornecedores' => Fornecedor::query()->orderBy('nome')->get(['id', 'nome', 'nome_fantasia']),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'status' => $filtros['status'] ?? '',
                'fornecedor_id' => $filtros['fornecedor_id'] ?? '',
                'inicio' => $filtros['inicio'] ?? '',
                'fim' => $filtros['fim'] ?? '',
            ],
            'resumo' => [
                'total' => (int) ($resumo->total ?? 0),
                'valor_total' => (float) ($resumo->valor_total ?? 0),
                'pendente' => (float) ($resumo->pendente ?? 0),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Compras/Formulario', [
            'fornecedores' => Fornecedor::query()
                ->where('ativo', true)
                ->fornecedores()
                ->orderBy('nome')
                ->get(['id', 'nome', 'nome_fantasia']),
            'produtos' => Produto::query()
                ->with(['variacoes'])
                ->orderBy('nome')
                ->get()
                ->map(fn (Produto $produto): array => [
                    'id' => $produto->getKey(),
                    'nome' => $produto->nome,
                    'sku' => $produto->sku,
                    'preco_custo' => (float) $produto->preco_custo,
                    'variacoes' => $produto->variacoes->map(fn ($variacao): array => [
                        'id' => $variacao->getKey(),
                        'rotulo' => $variacao->rotulo,
                    ])->values()->all(),
                ]),
        ]);
    }

    public function store(SalvarCompraRequest $request): RedirectResponse
    {
        $compra = $this->compras->registrar($request->validated());

        return redirect()
            ->route('painel.compras.show', $compra)
            ->with('sucesso', 'Compra registrada com sucesso.');
    }

    public function show(Compra $compra): Response
    {
        $compra->load(['fornecedor', 'produto:id,nome,sku', 'variacao', 'movimentacoes']);

        return Inertia::render('Painel/Compras/Detalhe', [
            'compra' => (new CompraResource($compra))->resolve(),
            'movimentacoes' => $compra->movimentacoes
                ->map(fn ($movimentacao): array => [
                    'id' => $movimentacao->getKey(),
                    'descricao' => $movimentacao->descricao,
                    'valor' => (float) $movimentacao->valor,
                    'criado_em' => $movimentacao->created_at?->format('d/m/Y H:i'),
                ]),
        ]);
    }

    public function pagamento(RegistrarPagamentoCompraRequest $request, Compra $compra): RedirectResponse
    {
        $this->compras->registrarPagamento(
            $compra,
            (float) $request->validated('valor'),
            $request->validated('observacao'),
        );

        return back()->with('sucesso', 'Pagamento registrado.');
    }
}
