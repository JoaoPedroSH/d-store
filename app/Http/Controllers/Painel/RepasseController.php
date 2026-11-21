<?php

namespace App\Http\Controllers\Painel;

use App\Enums\StatusRepasse;
use App\Http\Controllers\Controller;
use App\Http\Resources\VendaResource;
use App\Models\Venda;
use App\Services\RepasseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RepasseController extends Controller
{
    public function __construct(private readonly RepasseService $repasses)
    {
    }

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:pendente,pago'],
        ]);

        $consulta = Venda::query()
            ->consignadas()
            ->with(['produto:id,nome,sku', 'variacao', 'cliente:id,nome', 'fornecedor:id,nome,nome_fantasia'])
            ->when($filtros['status'] ?? null, fn (Builder $query, $status) => $query->where('status_repasse', $status))
            ->when($filtros['busca'] ?? null, fn (Builder $query, $busca) => $query->whereHas(
                'fornecedor',
                fn (Builder $fornecedor) => $fornecedor->where('nome', 'like', "%{$busca}%")
                    ->orWhere('nome_fantasia', 'like', "%{$busca}%"),
            ));

        return Inertia::render('Painel/Repasses/Index', [
            'repasses' => $consulta
                ->latest('vendida_em')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Venda $venda) => (new VendaResource($venda))->resolve()),
            'filtros' => [
                'busca' => $filtros['busca'] ?? '',
                'status' => $filtros['status'] ?? '',
            ],
            'resumo' => [
                'pendentes_valor' => (float) Venda::query()->comRepassePendente()->sum('repasse_consignante'),
                'pendentes_quantidade' => Venda::query()->comRepassePendente()->count(),
                'pagos_valor' => (float) Venda::query()
                    ->consignadas()
                    ->where('status_repasse', StatusRepasse::Pago->value)
                    ->sum('repasse_consignante'),
            ],
        ]);
    }

    public function pagar(Request $request, Venda $venda): RedirectResponse
    {
        $dados = $request->validate([
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->repasses->pagar($venda, $dados['observacao'] ?? null);

        return back()->with('sucesso', 'Repasse registrado como pago.');
    }

    public function estornar(Request $request, Venda $venda): RedirectResponse
    {
        $dados = $request->validate([
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->repasses->estornar($venda, $dados['observacao'] ?? null);

        return back()->with('sucesso', 'Repasse estornado.');
    }
}
