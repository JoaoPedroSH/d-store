<?php

namespace App\Services;

use App\Enums\StatusCompra;
use App\Enums\StatusProduto;
use App\Enums\StatusRepasse;
use App\Enums\TipoAquisicao;
use App\Enums\TipoParceiro;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Fornecedor;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Models\Venda;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class IndicadoresService
{
    /**
     * @return array{dias: list<array{dia: string, total: int}>, paginas: array<string, int>, produtos: list<array{slug: string, total: int}>}
     */
    public function visitasDaSemana(): array
    {
        $hoje = today()->toImmutable();
        $inicio = $hoje->subDays(6);
        $consulta = DB::table('visitas_loja')->whereBetween('dia', [$inicio->toDateString(), $hoje->toDateString()]);
        $totais = (clone $consulta)->selectRaw('dia, pagina, sum(visualizacoes) as total')
            ->groupBy('dia', 'pagina')->get();

        $dias = [];
        for ($dia = $inicio; $dia <= $hoje; $dia = $dia->addDay()) {
            $dias[] = [
                'dia' => $dia->format('d/m'),
                'total' => (int) $totais->where('dia', $dia->toDateString())->sum('total'),
            ];
        }

        return [
            'dias' => $dias,
            'paginas' => [
                'inicio' => (int) $totais->where('pagina', 'loja.inicio')->sum('total'),
                'catalogo' => (int) $totais->where('pagina', 'loja.catalogo')->sum('total'),
                'produto' => (int) $totais->where('pagina', 'loja.produto')->sum('total'),
            ],
            'produtos' => $consulta->where('pagina', 'loja.produto')
                ->selectRaw('slug, sum(visualizacoes) as total')
                ->groupBy('slug')->orderByDesc('total')->orderBy('slug')->limit(5)->get()
                ->map(fn (object $linha): array => ['slug' => $linha->slug, 'total' => (int) $linha->total])->all(),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public function resumo(CarbonInterface $inicio, CarbonInterface $fim): array
    {
        $vendas = $this->consultaVendas($inicio, $fim);

        $totalVendas = (clone $vendas)->count();
        $faturamento = (float) (clone $vendas)->sum('valor_venda');
        $lucro = (float) (clone $vendas)->sum('lucro');

        return [
            'total_produtos' => Produto::query()->count(),
            'produtos_disponiveis' => Produto::query()->where('status', StatusProduto::Disponivel->value)->count(),
            'produtos_reservados' => Produto::query()->where('status', StatusProduto::Reservado->value)->count(),
            'produtos_vendidos' => Produto::query()->where('status', StatusProduto::Vendido->value)->count(),
            'total_clientes' => Cliente::query()->count(),
            'clientes_novos' => Cliente::query()
                ->whereBetween('created_at', [$inicio->copy()->startOfDay(), $fim->copy()->endOfDay()])
                ->count(),
            'clientes_recorrentes' => Cliente::query()->has('vendas', '>=', 2)->count(),
            'fornecedores_ativos' => Fornecedor::query()
                ->where('ativo', true)
                ->whereIn('tipo', [TipoParceiro::Fornecedor->value, TipoParceiro::Ambos->value])
                ->count(),
            'consignantes_ativos' => Fornecedor::query()
                ->where('ativo', true)
                ->whereIn('tipo', [TipoParceiro::Consignante->value, TipoParceiro::Ambos->value])
                ->count(),
            'valor_investido_estoque' => (float) (Produto::query()
                ->where('tipo_aquisicao', TipoAquisicao::Proprio->value)
                ->where('status', '!=', StatusProduto::Vendido->value)
                ->selectRaw('COALESCE(SUM(preco_custo * estoque), 0) as total')
                ->value('total') ?? 0),
            'total_vendas' => $totalVendas,
            'faturamento' => $faturamento,
            'ticket_medio' => $totalVendas > 0 ? round($faturamento / $totalVendas, 2) : 0.0,
            'comissoes' => (float) (clone $vendas)->sum('valor_comissao'),
            'repasses_pendentes' => (float) Venda::query()
                ->comRepassePendente()
                ->sum('repasse_consignante'),
            'contas_pendentes' => (float) Compra::query()
                ->where('status', '!=', StatusCompra::Pago->value)
                ->sum('valor_pendente'),
            'lucro' => $lucro,
            'margem' => $faturamento > 0 ? round(($lucro / $faturamento) * 100, 2) : 0.0,
            'negociacoes_em_andamento' => Negociacao::query()->abertas()->count(),
            'repasses_pagos' => (float) Venda::query()
                ->consignadas()
                ->where('status_repasse', StatusRepasse::Pago->value)
                ->whereBetween('repasse_pago_em', [$inicio->copy()->startOfDay(), $fim->copy()->endOfDay()])
                ->sum('repasse_consignante'),
        ];
    }

    /**
     * @return array<int, array{rotulo: string, total: float}>
     */
    public function vendasMensais(int $meses = 6): array
    {
        $inicio = now()->startOfMonth()->subMonths($meses - 1);
        $vendas = Venda::query()
            ->where('vendida_em', '>=', $inicio)
            ->get(['vendida_em', 'valor_venda']);

        return collect(range(0, $meses - 1))
            ->map(function (int $indice) use ($inicio, $vendas): array {
                $mes = $inicio->copy()->addMonths($indice);

                return [
                    'rotulo' => ucfirst($mes->translatedFormat('M/y')),
                    'total' => (float) $vendas
                        ->filter(fn (Venda $venda): bool => $venda->vendida_em->format('Y-m') === $mes->format('Y-m'))
                        ->sum('valor_venda'),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{nome: string, quantidade: int, total: float, lucro: float}>
     */
    public function vendasPorProduto(CarbonInterface $inicio, CarbonInterface $fim, int $limite = 10): array
    {
        return $this->consultaVendas($inicio, $fim)
            ->selectRaw('produto_id, COUNT(*) as quantidade, SUM(valor_venda) as total, SUM(lucro) as lucro')
            ->groupBy('produto_id')
            ->orderByDesc('total')
            ->limit($limite)
            ->with('produto:id,nome,sku')
            ->get()
            ->map(fn (Venda $venda): array => [
                'nome' => $venda->produto?->nome ?? 'Produto removido',
                'sku' => $venda->produto?->sku,
                'quantidade' => (int) $venda->quantidade,
                'total' => (float) $venda->total,
                'lucro' => (float) $venda->lucro,
            ])
            ->all();
    }

    /**
     * @return array<int, array{nome: string, quantidade: int, total: float, lucro: float}>
     */
    public function vendasPorCliente(CarbonInterface $inicio, CarbonInterface $fim, int $limite = 10): array
    {
        return $this->consultaVendas($inicio, $fim)
            ->whereNotNull('cliente_id')
            ->selectRaw('cliente_id, COUNT(*) as quantidade, SUM(valor_venda) as total, SUM(lucro) as lucro')
            ->groupBy('cliente_id')
            ->orderByDesc('total')
            ->limit($limite)
            ->with('cliente:id,nome,telefone')
            ->get()
            ->map(fn (Venda $venda): array => [
                'nome' => $venda->cliente?->nome ?? 'Cliente removido',
                'quantidade' => (int) $venda->quantidade,
                'total' => (float) $venda->total,
                'lucro' => (float) $venda->lucro,
            ])
            ->all();
    }

    /**
     * @return array<int, array{nome: string, quantidade: int, total: float, lucro: float}>
     */
    public function vendasPorFornecedor(CarbonInterface $inicio, CarbonInterface $fim, int $limite = 10): array
    {
        return $this->consultaVendas($inicio, $fim)
            ->whereNotNull('fornecedor_id')
            ->selectRaw('fornecedor_id, COUNT(*) as quantidade, SUM(valor_venda) as total, SUM(lucro) as lucro')
            ->groupBy('fornecedor_id')
            ->orderByDesc('total')
            ->limit($limite)
            ->with('fornecedor:id,nome,nome_fantasia')
            ->get()
            ->map(fn (Venda $venda): array => [
                'nome' => $venda->fornecedor?->nome_exibicao ?? 'Fornecedor removido',
                'quantidade' => (int) $venda->quantidade,
                'total' => (float) $venda->total,
                'lucro' => (float) $venda->lucro,
            ])
            ->all();
    }

    /**
     * @return Builder<Venda>
     */
    private function consultaVendas(CarbonInterface $inicio, CarbonInterface $fim): Builder
    {
        return Venda::query()->whereBetween('vendida_em', [
            $inicio->copy()->startOfDay(),
            $fim->copy()->endOfDay(),
        ]);
    }
}
