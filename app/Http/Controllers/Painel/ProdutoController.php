<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarProdutoRequest;
use App\Http\Resources\ProdutoAdminResource;
use App\Models\Categoria;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Services\ProdutoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProdutoController extends Controller
{
    public function __construct(private readonly ProdutoService $produtos)
    {
    }

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'categoria_id' => ['nullable', 'integer'],
            'tipo_aquisicao' => ['nullable', 'string', 'in:proprio,consignado'],
            'status' => ['nullable', 'string', 'max:30'],
            'publicado' => ['nullable', 'string', 'in:sim,nao'],
        ]);

        $produtos = Produto::query()
            ->with(['categoria:id,nome', 'imagens'])
            ->withCount('variacoes')
            ->busca($filtros['busca'] ?? null)
            ->when($filtros['categoria_id'] ?? null, fn (Builder $query, $categoriaId) => $query->where('categoria_id', $categoriaId))
            ->when($filtros['tipo_aquisicao'] ?? null, fn (Builder $query, $tipo) => $query->where('tipo_aquisicao', $tipo))
            ->when($filtros['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when(($filtros['publicado'] ?? null) === 'sim', fn (Builder $query) => $query->where('publicado', true))
            ->when(($filtros['publicado'] ?? null) === 'nao', fn (Builder $query) => $query->where('publicado', false))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Produto $produto) => (new ProdutoAdminResource($produto))->resolve());

        return Inertia::render('Painel/Produtos/Index', [
            'produtos' => $produtos,
            'categorias' => Categoria::query()->orderBy('nome')->get(['id', 'nome']),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'categoria_id' => $filtros['categoria_id'] ?? '',
                'tipo_aquisicao' => $filtros['tipo_aquisicao'] ?? '',
                'status' => $filtros['status'] ?? '',
                'publicado' => $filtros['publicado'] ?? '',
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Produtos/Formulario', [
            'produto' => null,
            ...$this->opcoes(),
        ]);
    }

    public function store(SalvarProdutoRequest $request): RedirectResponse
    {
        $produto = $this->produtos->criar(
            $request->validated(),
            $request->file('imagens', []),
        );

        return redirect()
            ->route('painel.produtos.edit', $produto)
            ->with('sucesso', 'Produto cadastrado com sucesso.');
    }

    public function edit(Produto $produto): Response
    {
        $produto->load(['categoria', 'fornecedor', 'imagens', 'variacoes']);

        return Inertia::render('Painel/Produtos/Formulario', [
            'produto' => (new ProdutoAdminResource($produto))->resolve(),
            ...$this->opcoes(),
        ]);
    }

    public function update(SalvarProdutoRequest $request, Produto $produto): RedirectResponse
    {
        $this->produtos->atualizar(
            $produto,
            $request->validated(),
            $request->file('imagens', []),
        );

        return redirect()
            ->route('painel.produtos.edit', $produto)
            ->with('sucesso', 'Produto atualizado com sucesso.');
    }

    public function publicacao(Produto $produto): RedirectResponse
    {
        $produto->publicado = ! $produto->publicado;
        $produto->save();

        return back()->with('sucesso', $produto->publicado
            ? 'Produto publicado na loja.'
            : 'Produto ocultado da loja.');
    }

    public function destroy(Produto $produto): RedirectResponse
    {
        $possuiHistorico = $produto->vendas()->exists()
            || $produto->negociacoes()->exists()
            || $produto->compras()->exists()
            || $produto->consignacoes()->exists();

        if ($possuiHistorico) {
            return back()->with('erro', 'Este produto possui histórico de vendas, compras ou negociações e não pode ser excluído. Oculte-o da loja em vez disso.');
        }

        $this->produtos->excluir($produto);

        return redirect()
            ->route('painel.produtos.index')
            ->with('sucesso', 'Produto excluído.');
    }

    /**
     * @return array{categorias: mixed, fornecedores: mixed}
     */
    private function opcoes(): array
    {
        return [
            'categorias' => Categoria::query()
                ->orderBy('nome')
                ->get(['id', 'nome', 'categoria_pai_id']),
            'fornecedores' => Fornecedor::query()
                ->where('ativo', true)
                ->orderBy('nome')
                ->get(['id', 'nome', 'nome_fantasia', 'tipo', 'percentual_comissao']),
        ];
    }
}
