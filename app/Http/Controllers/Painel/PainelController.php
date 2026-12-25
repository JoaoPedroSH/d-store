<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\Consignacao;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Models\Venda;
use App\Services\IndicadoresService;
use Inertia\Inertia;
use Inertia\Response;

class PainelController extends Controller
{
    public function __construct(private readonly IndicadoresService $indicadores) {}

    public function __invoke(): Response
    {
        $inicio = now()->startOfMonth();
        $fim = now();

        $resumo = $this->indicadores->resumo($inicio, $fim);

        return Inertia::render('Painel/Dashboard', [
            'resumo' => $resumo,
            'visitas' => $this->indicadores->visitasDaSemana(),
            'vendas_mensais' => $this->indicadores->vendasMensais(),
            'ultimas_vendas' => Venda::query()
                ->with(['produto:id,nome,sku', 'cliente:id,nome', 'fornecedor:id,nome,nome_fantasia'])
                ->latest('vendida_em')
                ->limit(6)
                ->get()
                ->map(fn (Venda $venda): array => [
                    'id' => $venda->getKey(),
                    'produto' => $venda->produto?->nome,
                    'cliente' => $venda->cliente?->nome,
                    'valor_venda' => (float) $venda->valor_venda,
                    'lucro' => (float) $venda->lucro,
                    'tipo_aquisicao' => $venda->tipo_aquisicao->rotulo(),
                    'vendida_em' => $venda->vendida_em?->format('d/m/Y H:i'),
                ]),
            'negociacoes_abertas' => Negociacao::query()
                ->abertas()
                ->with(['produto:id,nome', 'cliente:id,nome', 'variacao:id,tamanho,cor'])
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (Negociacao $negociacao): array => [
                    'id' => $negociacao->getKey(),
                    'produto' => $negociacao->produto?->nome,
                    'cliente' => $negociacao->cliente?->nome,
                    'variacao' => $negociacao->variacao?->rotulo,
                    'status' => $negociacao->status->rotulo(),
                    'criado_em' => $negociacao->created_at?->format('d/m/Y'),
                ]),
            'estoque_baixo' => Produto::query()
                ->publicados()
                ->where('estoque', '<=', 3)
                ->with('categoria:id,nome')
                ->orderBy('estoque')
                ->limit(6)
                ->get()
                ->map(fn (Produto $produto): array => [
                    'id' => $produto->getKey(),
                    'nome' => $produto->nome,
                    'categoria' => $produto->categoria?->nome,
                    'estoque' => (int) $produto->estoque,
                    'status' => $produto->status->rotulo(),
                ]),
            'totais' => [
                'compras_mes' => (float) Compra::query()
                    ->whereBetween('comprada_em', [$inicio->toDateString(), $fim->toDateString()])
                    ->sum('custo_total'),
                'consignacoes_abertas' => Consignacao::query()
                    ->whereRaw('quantidade_entregue - quantidade_vendida - quantidade_devolvida > 0')
                    ->count(),
            ],
            'categorias' => Categoria::query()
                ->withCount('produtos')
                ->orderBy('nome')
                ->get(['id', 'nome'])
                ->map(fn (Categoria $categoria): array => [
                    'id' => $categoria->getKey(),
                    'nome' => $categoria->nome,
                    'produtos_count' => (int) $categoria->produtos_count,
                ]),
        ]);
    }
}
