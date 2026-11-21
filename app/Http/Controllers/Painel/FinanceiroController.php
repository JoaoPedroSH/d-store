<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovimentacaoResource;
use App\Models\MovimentacaoFinanceira;
use App\Services\IndicadoresService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceiroController extends Controller
{
    public function __construct(private readonly IndicadoresService $indicadores)
    {
    }

    public function __invoke(Request $request): Response
    {
        $filtros = $request->validate([
            'tipo' => ['nullable', 'string', 'max:40'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);

        $inicio = isset($filtros['inicio']) ? now()->parse($filtros['inicio']) : now()->startOfMonth();
        $fim = isset($filtros['fim']) ? now()->parse($filtros['fim']) : now();

        $consulta = MovimentacaoFinanceira::query()
            ->when($filtros['tipo'] ?? null, fn (Builder $query, $tipo) => $query->where('tipo', $tipo))
            ->when(isset($filtros['inicio']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filtros['inicio']))
            ->when(isset($filtros['fim']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filtros['fim']));

        $totais = (clone $consulta)
            ->reorder()
            ->selectRaw("COALESCE(SUM(CASE WHEN valor > 0 THEN valor ELSE 0 END), 0) as entradas")
            ->selectRaw("COALESCE(SUM(CASE WHEN valor < 0 THEN valor ELSE 0 END), 0) as saidas")
            ->selectRaw('COALESCE(SUM(valor), 0) as saldo')
            ->first();

        return Inertia::render('Painel/Financeiro/Index', [
            'movimentacoes' => $consulta
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (MovimentacaoFinanceira $movimentacao) => (new MovimentacaoResource($movimentacao))->resolve()),
            'filtros' => [
                'tipo' => $filtros['tipo'] ?? '',
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
            ],
            'totais' => [
                'entradas' => (float) ($totais->entradas ?? 0),
                'saidas' => (float) ($totais->saidas ?? 0),
                'saldo' => (float) ($totais->saldo ?? 0),
            ],
            'resumo' => $this->indicadores->resumo($inicio, $fim),
            'tipos' => MovimentacaoFinanceira::query()
                ->distinct()
                ->orderBy('tipo')
                ->pluck('tipo'),
        ]);
    }
}
