<?php

namespace App\Services;

use App\Enums\StatusNegociacao;
use App\Enums\StatusRepasse;
use App\Enums\TipoAquisicao;
use App\Models\Consignacao;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Models\ProdutoVariacao;
use App\Models\Venda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendaService
{
    public function __construct(
        private readonly CalculadoraFinanceira $calculadora,
        private readonly EstoqueService $estoque,
        private readonly NegociacaoService $negociacoes,
        private readonly MovimentacaoService $movimentacoes,
    ) {}

    /**
     * @param  array{negociacao_id?: int|null, cliente_id?: int|null, produto_id: int, variacao_id?: int|null, consignacao_id?: int|null, preco_venda: float|string, desconto?: float|string, despesas_adicionais?: float|string, percentual_comissao?: float|string|null, vendida_em?: string|null, observacoes_pagamento?: string|null}  $dados
     */
    public function registrar(array $dados): Venda
    {
        return DB::transaction(function () use ($dados): Venda {
            $produto = Produto::query()->lockForUpdate()->findOrFail($dados['produto_id']);
            $variacaoId = isset($dados['variacao_id']) && $dados['variacao_id'] !== null
                ? (int) $dados['variacao_id']
                : null;
            $negociacaoId = isset($dados['negociacao_id']) && $dados['negociacao_id'] !== null
                ? (int) $dados['negociacao_id']
                : null;
            $consignacaoId = isset($dados['consignacao_id']) && $dados['consignacao_id'] !== null
                ? (int) $dados['consignacao_id']
                : null;

            $variacao = $this->resolverVariacao($produto, $variacaoId);
            $negociacao = $this->resolverNegociacao($negociacaoId, $produto, $variacao);

            $consignacao = null;

            if ($produto->tipo_aquisicao === TipoAquisicao::Consignado) {
                $consignacao = $this->resolverConsignacao($produto, $variacao, $consignacaoId);
            }

            $calculo = $this->calculadora->calcular(
                $produto,
                (float) $dados['preco_venda'],
                (float) ($dados['desconto'] ?? 0),
                isset($dados['percentual_comissao']) ? (float) $dados['percentual_comissao'] : null,
                (float) ($dados['despesas_adicionais'] ?? 0),
            );

            $venda = Venda::query()->create([
                'negociacao_id' => $negociacao?->getKey(),
                'cliente_id' => $dados['cliente_id'] ?? $negociacao?->cliente_id,
                'produto_id' => $produto->getKey(),
                'variacao_id' => $variacao?->getKey(),
                'fornecedor_id' => $produto->fornecedor_id,
                'consignacao_id' => $consignacao?->getKey(),
                'tipo_aquisicao' => $produto->tipo_aquisicao->value,
                'preco_custo' => $produto->preco_custo,
                'preco_venda' => $dados['preco_venda'],
                'desconto' => $dados['desconto'] ?? 0,
                'valor_venda' => $calculo->valorVenda,
                'percentual_comissao' => $calculo->percentualComissao,
                'valor_comissao' => $calculo->valorComissao,
                'repasse_consignante' => $calculo->repasseConsignante,
                'despesas_adicionais' => $dados['despesas_adicionais'] ?? 0,
                'lucro' => $calculo->lucro,
                'status_repasse' => $produto->tipo_aquisicao === TipoAquisicao::Consignado
                    ? StatusRepasse::Pendente->value
                    : StatusRepasse::Pago->value,
                'observacoes_pagamento' => $dados['observacoes_pagamento'] ?? null,
                'vendida_em' => $dados['vendida_em'] ?? now(),
            ]);

            $this->estoque->baixar($produto, $variacao);

            if ($negociacao !== null) {
                $statusAnterior = $negociacao->status;
                $negociacao->status = StatusNegociacao::Vendido;
                $negociacao->save();

                $this->negociacoes->registrarHistorico(
                    $negociacao,
                    $statusAnterior,
                    StatusNegociacao::Vendido,
                    "Venda #{$venda->getKey()} registrada.",
                );
            }

            if ($consignacao !== null) {
                $consignacao->increment('quantidade_vendida');
            }

            $this->movimentacoes->registrar(
                'entrada_venda',
                "Venda #{$venda->getKey()} — {$produto->nome}",
                $calculo->valorVenda,
                $venda,
            );

            return $venda->refresh()->load([
                'cliente',
                'produto',
                'variacao',
                'fornecedor',
                'negociacao',
                'consignacao',
            ]);
        });
    }

    private function resolverVariacao(Produto $produto, ?int $variacaoId): ?ProdutoVariacao
    {
        $produtoTemVariacoes = $produto->variacoes()->exists();

        if ($produtoTemVariacoes && $variacaoId === null) {
            throw ValidationException::withMessages([
                'variacao_id' => 'Selecione a variação vendida.',
            ]);
        }

        if ($variacaoId === null) {
            return null;
        }

        $variacao = ProdutoVariacao::query()
            ->lockForUpdate()
            ->where('produto_id', $produto->getKey())
            ->findOrFail($variacaoId);

        return $variacao;
    }

    private function resolverNegociacao(
        ?int $negociacaoId,
        Produto $produto,
        ?ProdutoVariacao $variacao,
    ): ?Negociacao {
        if ($negociacaoId === null) {
            return null;
        }

        $negociacao = Negociacao::query()->lockForUpdate()->findOrFail($negociacaoId);

        if ($negociacao->produto_id !== $produto->getKey()) {
            throw ValidationException::withMessages([
                'negociacao_id' => 'A negociação selecionada não pertence a este produto.',
            ]);
        }

        if ($negociacao->venda()->exists()) {
            throw ValidationException::withMessages([
                'negociacao_id' => 'Esta negociação já foi convertida em venda.',
            ]);
        }

        if ($negociacao->variacao_id !== null && $variacao?->getKey() !== $negociacao->variacao_id) {
            throw ValidationException::withMessages([
                'variacao_id' => 'A variação informada é diferente da variação da negociação.',
            ]);
        }

        return $negociacao;
    }

    private function resolverConsignacao(
        Produto $produto,
        ?ProdutoVariacao $variacao,
        ?int $consignacaoId,
    ): ?Consignacao {
        if ($consignacaoId !== null) {
            $consignacao = Consignacao::query()->lockForUpdate()->findOrFail($consignacaoId);

            if ($consignacao->produto_id !== $produto->getKey()) {
                throw ValidationException::withMessages([
                    'consignacao_id' => 'A consignação selecionada não pertence a este produto.',
                ]);
            }

            if ($consignacao->quantidadeDisponivel() < 1) {
                throw ValidationException::withMessages([
                    'consignacao_id' => 'A consignação selecionada não possui peças disponíveis.',
                ]);
            }

            return $consignacao;
        }

        return Consignacao::query()
            ->lockForUpdate()
            ->where('produto_id', $produto->getKey())
            ->when($variacao !== null, fn ($query) => $query->where('variacao_id', $variacao->getKey()))
            ->whereRaw('quantidade_entregue - quantidade_vendida - quantidade_devolvida > 0')
            ->latest('entregue_em')
            ->latest('id')
            ->first();
    }
}
