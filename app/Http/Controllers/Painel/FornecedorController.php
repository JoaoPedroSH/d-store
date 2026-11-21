<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarFornecedorRequest;
use App\Http\Resources\FornecedorResource;
use App\Models\Fornecedor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FornecedorController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'string', 'in:fornecedor,consignante,ambos'],
            'ativo' => ['nullable', 'string', 'in:sim,nao'],
        ]);

        return Inertia::render('Painel/Fornecedores/Index', [
            'fornecedores' => Fornecedor::query()
                ->withCount('produtos')
                ->busca($filtros['busca'] ?? null)
                ->when($filtros['tipo'] ?? null, fn (Builder $query, $tipo) => $query->where('tipo', $tipo))
                ->when(($filtros['ativo'] ?? null) === 'sim', fn (Builder $query) => $query->where('ativo', true))
                ->when(($filtros['ativo'] ?? null) === 'nao', fn (Builder $query) => $query->where('ativo', false))
                ->orderBy('nome')
                ->paginate(12)
                ->withQueryString()
                ->through(fn (Fornecedor $fornecedor) => (new FornecedorResource($fornecedor))->resolve()),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'tipo' => $filtros['tipo'] ?? '',
                'ativo' => $filtros['ativo'] ?? '',
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Fornecedores/Formulario', ['fornecedor' => null]);
    }

    public function store(SalvarFornecedorRequest $request): RedirectResponse
    {
        $fornecedor = Fornecedor::query()->create($request->validated());

        return redirect()
            ->route('painel.fornecedores.edit', $fornecedor)
            ->with('sucesso', 'Parceiro cadastrado com sucesso.');
    }

    public function edit(Fornecedor $fornecedor): Response
    {
        $fornecedor->loadCount('produtos');

        return Inertia::render('Painel/Fornecedores/Formulario', [
            'fornecedor' => (new FornecedorResource($fornecedor))->resolve(),
        ]);
    }

    public function update(SalvarFornecedorRequest $request, Fornecedor $fornecedor): RedirectResponse
    {
        $fornecedor->fill($request->validated())->save();

        return redirect()
            ->route('painel.fornecedores.edit', $fornecedor)
            ->with('sucesso', 'Parceiro atualizado com sucesso.');
    }

    public function situacao(Fornecedor $fornecedor): RedirectResponse
    {
        $fornecedor->ativo = ! $fornecedor->ativo;
        $fornecedor->save();

        return back()->with('sucesso', $fornecedor->ativo
            ? 'Parceiro ativado.'
            : 'Parceiro desativado.');
    }

    public function destroy(Fornecedor $fornecedor): RedirectResponse
    {
        $possuiHistorico = $fornecedor->produtos()->exists()
            || $fornecedor->compras()->exists()
            || $fornecedor->consignacoes()->exists()
            || $fornecedor->vendas()->exists();

        if ($possuiHistorico) {
            return back()->with('erro', 'Este parceiro possui histórico vinculado e não pode ser excluído. Desative-o em vez disso.');
        }

        $fornecedor->delete();

        return redirect()
            ->route('painel.fornecedores.index')
            ->with('sucesso', 'Parceiro excluído.');
    }
}
