<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\Venda;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function __construct(private readonly IndicadoresService $indicadores)
    {
    }

    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);

        $inicio = isset($filtros['inicio']) ? now()->parse($filtros['inicio'])->startOfDay() : now()->startOfMonth();
        $fim = isset($filtros['fim']) ? now()->parse($filtros['fim'])->endOfDay() : now()->endOfDay();

        return Inertia::render('Painel/Relatorios/Index', [
            'filtros' => [
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
            ],
            'resumo' => $this->indicadores->resumo($inicio, $fim),
            'vendas_mensais' => $this->indicadores->vendasMensais(),
            'produtos' => $this->indicadores->vendasPorProduto($inicio, $fim),
            'clientes' => $this->indicadores->vendasPorCliente($inicio, $fim),
            'fornecedores' => $this->indicadores->vendasPorFornecedor($inicio, $fim),
        ]);
    }

    public function exportar(Request $request): StreamedResponse|HttpResponse
    {
        $filtros = $request->validate([
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ]);

        $inicio = isset($filtros['inicio']) ? now()->parse($filtros['inicio'])->startOfDay() : now()->startOfMonth();
        $fim = isset($filtros['fim']) ? now()->parse($filtros['fim'])->endOfDay() : now()->endOfDay();

        $vendas = Venda::query()
            ->with(['produto:id,nome,sku', 'variacao', 'cliente:id,nome', 'fornecedor:id,nome,nome_fantasia'])
            ->whereBetween('vendida_em', [$inicio, $fim])
            ->orderBy('vendida_em')
            ->get();

        $nomeArquivo = 'vendas-'.$inicio->format('Y-m-d').'-a-'.$fim->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($vendas): void {
            $saida = fopen('php://output', 'w');

            if ($saida === false) {
                return;
            }

            fwrite($saida, "\xEF\xBB\xBF");

            fputcsv($saida, [
                'Data',
                'Produto',
                'SKU',
                'Variação',
                'Cliente',
                'Fornecedor',
                'Tipo',
                'Valor da venda',
                'Desconto',
                'Comissão',
                'Repasse',
                'Lucro',
                'Status do repasse',
            ], ';');

            foreach ($vendas as $venda) {
                fputcsv($saida, [
                    $venda->vendida_em?->format('d/m/Y H:i'),
                    $venda->produto?->nome,
                    $venda->produto?->sku,
                    $venda->variacao?->rotulo,
                    $venda->cliente?->nome,
                    $venda->fornecedor?->nome_exibicao,
                    $venda->tipo_aquisicao->rotulo(),
                    number_format((float) $venda->valor_venda, 2, ',', '.'),
                    number_format((float) $venda->desconto, 2, ',', '.'),
                    number_format((float) $venda->valor_comissao, 2, ',', '.'),
                    number_format((float) $venda->repasse_consignante, 2, ',', '.'),
                    number_format((float) $venda->lucro, 2, ',', '.'),
                    $venda->status_repasse->rotulo(),
                ], ';');
            }

            fclose($saida);
        }, $nomeArquivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
