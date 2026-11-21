<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalvarClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Http\Resources\VendaResource;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'ativo' => ['nullable', 'string', 'in:sim,nao'],
        ]);

        return Inertia::render('Painel/Clientes/Index', [
            'clientes' => Cliente::query()
                ->withCount('vendas')
                ->withSum('vendas', 'valor_venda')
                ->busca($filtros['busca'] ?? null)
                ->when(($filtros['ativo'] ?? null) === 'sim', fn ($query) => $query->where('ativo', true))
                ->when(($filtros['ativo'] ?? null) === 'nao', fn ($query) => $query->where('ativo', false))
                ->orderBy('nome')
                ->paginate(12)
                ->withQueryString()
                ->through(fn (Cliente $cliente) => (new ClienteResource($cliente))->resolve()),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'ativo' => $filtros['ativo'] ?? '',
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Painel/Clientes/Formulario', ['cliente' => null]);
    }

    public function store(SalvarClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::query()->create($request->validated());

        return redirect()
            ->route('painel.clientes.show', $cliente)
            ->with('sucesso', 'Cliente cadastrado com sucesso.');
    }

    public function show(Cliente $cliente): Response
    {
        $cliente->loadCount('vendas')->loadSum('vendas', 'valor_venda');

        return Inertia::render('Painel/Clientes/Detalhe', [
            'cliente' => (new ClienteResource($cliente))->resolve(),
            'vendas' => VendaResource::collection(
                $cliente->vendas()
                    ->with(['produto:id,nome,sku', 'variacao'])
                    ->latest('vendida_em')
                    ->limit(30)
                    ->get(),
            ),
            'negociacoes' => $cliente->negociacoes()
                ->with(['produto:id,nome,sku', 'variacao'])
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn ($negociacao): array => [
                    'id' => $negociacao->getKey(),
                    'produto' => $negociacao->produto?->nome,
                    'variacao' => $negociacao->variacao?->rotulo,
                    'status' => $negociacao->status->rotulo(),
                    'status_valor' => $negociacao->status->value,
                    'criado_em' => $negociacao->created_at?->format('d/m/Y'),
                ]),
        ]);
    }

    public function edit(Cliente $cliente): Response
    {
        $cliente->loadCount('vendas')->loadSum('vendas', 'valor_venda');

        return Inertia::render('Painel/Clientes/Formulario', [
            'cliente' => (new ClienteResource($cliente))->resolve(),
        ]);
    }

    public function update(SalvarClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->fill($request->validated())->save();

        return redirect()
            ->route('painel.clientes.show', $cliente)
            ->with('sucesso', 'Cliente atualizado com sucesso.');
    }

    public function situacao(Cliente $cliente): RedirectResponse
    {
        $cliente->ativo = ! $cliente->ativo;
        $cliente->save();

        return back()->with('sucesso', $cliente->ativo
            ? 'Cliente ativado.'
            : 'Cliente desativado.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        if ($cliente->vendas()->exists() || $cliente->negociacoes()->exists()) {
            return back()->with('erro', 'Este cliente possui histórico de compras ou negociações e não pode ser excluído. Desative-o em vez disso.');
        }

        $cliente->delete();

        return redirect()
            ->route('painel.clientes.index')
            ->with('sucesso', 'Cliente excluído.');
    }
}
