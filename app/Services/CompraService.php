<?php

namespace App\Services;

use App\Enums\StatusCompra;
use App\Models\Compra;
use App\Models\Produto;
use App\Models\ProdutoVariacao;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraService
{
    public function __construct(
        private readonly EstoqueService $estoque,
        private readonly MovimentacaoService $movimentacoes,
    ) {
    }

    /**
     * @param  array{fornecedor_id: int, produto_id?: int|null, variacao_id?: int|null, descricao?: string|null, quantidade: int, custo_unitario: float|string, despesas_adicionais?: float|string|null, condicoes_pagamento?: string|null, valor_pago?: float|string|null, comprada_em: string, observacoes?: string|null}  $dados
     */
    public function registrar(array $dados): Compra
    {
        return DB::transaction(function () use ($dados): Compra {
            $quantidade = (int) $dados['quantidade'];
            $custoUnitario = (float) $dados['custo_unitario'];
            $despesas = (float) ($dados['despesas_adicionais'] ?? 0);
            $custoTotal = round($quantidade * $custoUnitario, 2);
            $total = round($custoTotal + $despesas, 2);
            $valorPago = min(round((float) ($dados['valor_pago'] ?? 0), 2), $total);

            $compra = Compra::query()->create([
                'fornecedor_id' => $dados['fornecedor_id'],
                'produto_id' => $dados['produto_id'] ?? null,
                'variacao_id' => $dados['variacao_id'] ?? null,
                'descricao' => $dados['descricao'] ?? null,
                'quantidade' => $quantidade,
                'custo_unitario' => $custoUnitario,
                'custo_total' => $custoTotal,
                'despesas_adicionais' => $despesas,
                'condicoes_pagamento' => $dados['condicoes_pagamento'] ?? null,
                'valor_pago' => $valorPago,
                'valor_pendente' => round($total - $valorPago, 2),
                'status' => $this->statusPorValores($valorPago, $total),
                'comprada_em' => $dados['comprada_em'],
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            $this->reporEstoque($compra);

            if ($valorPago > 0) {
                $this->movimentacoes->registrar(
                    'saida_compra',
                    "Pagamento da compra #{$compra->getKey()}",
                    -$valorPago,
                    $compra,
                );
            }

            return $compra->refresh();
        });
    }

    public function registrarPagamento(Compra $compra, float $valor, ?string $observacao = null): Compra
    {
        return DB::transaction(function () use ($compra, $valor, $observacao): Compra {
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->getKey());
            $total = round((float) $compra->custo_total + (float) $compra->despesas_adicionais, 2);
            $valorPago = round((float) $compra->valor_pago + $valor, 2);

            if ($valor <= 0) {
                throw ValidationException::withMessages([
                    'valor' => 'Informe um valor de pagamento maior que zero.',
                ]);
            }

            if ($valorPago > $total) {
                throw ValidationException::withMessages([
                    'valor' => 'O pagamento informado ultrapassa o valor total da compra.',
                ]);
            }

            $compra->valor_pago = $valorPago;
            $compra->valor_pendente = round($total - $valorPago, 2);
            $compra->status = $this->statusPorValores($valorPago, $total);

            if (filled($observacao)) {
                $compra->observacoes = trim(($compra->observacoes ?? '')."\n".$observacao);
            }

            $compra->save();

            $this->movimentacoes->registrar(
                'saida_compra',
                "Pagamento da compra #{$compra->getKey()}",
                -$valor,
                $compra,
            );

            return $compra->refresh();
        });
    }

    private function statusPorValores(float $valorPago, float $total): StatusCompra
    {
        if ($valorPago <= 0) {
            return StatusCompra::Pendente;
        }

        if ($valorPago + 0.001 >= $total) {
            return StatusCompra::Pago;
        }

        return StatusCompra::Parcial;
    }

    private function reporEstoque(Compra $compra): void
    {
        if ($compra->produto_id === null) {
            return;
        }

        $produto = Produto::query()->findOrFail($compra->produto_id);
        $variacao = $compra->variacao_id !== null
            ? ProdutoVariacao::query()->findOrFail($compra->variacao_id)
            : null;

        $this->estoque->registrarEntrada(
            $produto,
            $variacao,
            (int) $compra->quantidade,
            (float) $compra->custo_unitario,
        );
    }
}
