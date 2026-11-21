<?php

namespace App\Services;

use App\Enums\StatusNegociacao;
use App\Enums\StatusProduto;
use App\Models\Negociacao;
use App\Models\Produto;
use App\Models\ProdutoVariacao;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class EstoqueService
{
    public function baixar(Produto $produto, ?ProdutoVariacao $variacao, int $quantidade = 1): void
    {
        $produto = Produto::query()->lockForUpdate()->findOrFail($produto->getKey());

        if ($variacao !== null) {
            $variacao = ProdutoVariacao::query()->lockForUpdate()->findOrFail($variacao->getKey());

            if ($variacao->estoque < $quantidade) {
                throw ValidationException::withMessages([
                    'variacao_id' => "Estoque insuficiente para a variação {$variacao->rotulo}.",
                ]);
            }

            $variacao->decrement('estoque', $quantidade);
            $variacao->refresh();
            $variacao->status = $variacao->estoque > 0 ? StatusProduto::Disponivel : StatusProduto::Vendido;
            $variacao->save();
        } else {
            if ($produto->estoque < $quantidade) {
                throw ValidationException::withMessages([
                    'produto_id' => 'Estoque insuficiente para este produto.',
                ]);
            }

            $produto->decrement('estoque', $quantidade);
        }

        $this->atualizarEstoqueTotal($produto->refresh());
        $this->sincronizarStatus($produto->refresh());
    }

    public function registrarEntrada(
        Produto $produto,
        ?ProdutoVariacao $variacao,
        int $quantidade,
        ?float $custoUnitario = null,
    ): void {
        $produto = Produto::query()->lockForUpdate()->findOrFail($produto->getKey());
        $estoqueAnterior = (int) $produto->estoque;
        $custoAnterior = (float) $produto->preco_custo;

        if ($variacao !== null) {
            $variacao = ProdutoVariacao::query()->lockForUpdate()->findOrFail($variacao->getKey());
            $variacao->increment('estoque', $quantidade);
            $variacao->refresh();
            $variacao->status = $variacao->estoque > 0 ? StatusProduto::Disponivel : StatusProduto::Vendido;
            $variacao->save();
        } else {
            $produto->increment('estoque', $quantidade);
        }

        if ($custoUnitario !== null && $custoUnitario >= 0) {
            $novoEstoque = $estoqueAnterior + $quantidade;

            if ($novoEstoque > 0) {
                $custoMedio = (($estoqueAnterior * $custoAnterior) + ($quantidade * $custoUnitario)) / $novoEstoque;
                $produto->preco_custo = round($custoMedio, 2);
                $produto->save();
            }
        }

        $this->atualizarEstoqueTotal($produto->refresh());
        $this->sincronizarStatus($produto->refresh());
    }

    public function reduzir(Produto $produto, ?ProdutoVariacao $variacao, int $quantidade = 1): void
    {
        $produto = Produto::query()->lockForUpdate()->findOrFail($produto->getKey());

        if ($variacao !== null) {
            $variacao = ProdutoVariacao::query()->lockForUpdate()->findOrFail($variacao->getKey());

            if ($variacao->estoque < $quantidade) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade informada é maior que o estoque disponível.',
                ]);
            }

            $variacao->decrement('estoque', $quantidade);
            $variacao->refresh();
            $variacao->status = $variacao->estoque > 0 ? StatusProduto::Disponivel : StatusProduto::Vendido;
            $variacao->save();
        } else {
            if ($produto->estoque < $quantidade) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade informada é maior que o estoque disponível.',
                ]);
            }

            $produto->decrement('estoque', $quantidade);
        }

        $this->atualizarEstoqueTotal($produto->refresh());
        $this->sincronizarStatus($produto->refresh());
    }

    public function atualizarEstoqueTotal(Produto $produto): void
    {
        if (! $produto->variacoes()->exists()) {
            return;
        }

        $total = (int) $produto->variacoes()->sum('estoque');
        $produto->estoque = $total;
        $produto->saveQuietly();
    }

    public function sincronizarStatus(Produto $produto): void
    {
        $produto->refresh();
        $variacoes = $produto->variacoes()->get();

        if ($variacoes->isNotEmpty()) {
            foreach ($variacoes as $variacao) {
                $novoStatus = $variacao->estoque <= 0
                    ? StatusProduto::Vendido
                    : ($this->statusNegociado($produto->getKey(), $variacao->getKey()) ?? StatusProduto::Disponivel);

                if ($variacao->status !== $novoStatus) {
                    $variacao->status = $novoStatus;
                    $variacao->save();
                }
            }

            $estoqueTotal = (int) $variacoes->sum('estoque');
            $produto->estoque = $estoqueTotal;
            $produto->status = $estoqueTotal <= 0
                ? StatusProduto::Vendido
                : $this->statusAgregado($variacoes->pluck('status'));
        } else {
            $produto->status = $produto->estoque <= 0
                ? StatusProduto::Vendido
                : ($this->statusNegociado($produto->getKey(), null) ?? StatusProduto::Disponivel);
        }

        $produto->save();
    }

    private function statusNegociado(int $produtoId, ?int $variacaoId): ?StatusProduto
    {
        $statusNegociacoes = Negociacao::query()
            ->abertas()
            ->where('produto_id', $produtoId)
            ->when(
                $variacaoId === null,
                fn ($query) => $query->whereNull('variacao_id'),
                fn ($query) => $query->where('variacao_id', $variacaoId),
            )
            ->pluck('status');

        return $this->maiorStatus($statusNegociacoes);
    }

    /**
     * @param  Collection<int, StatusProduto>  $statusVariacoes
     */
    private function statusAgregado(Collection $statusVariacoes): StatusProduto
    {
        return match (true) {
            $statusVariacoes->contains(StatusProduto::Reservado) => StatusProduto::Reservado,
            $statusVariacoes->contains(StatusProduto::EmNegociacao) => StatusProduto::EmNegociacao,
            $statusVariacoes->contains(StatusProduto::ComInteressados) => StatusProduto::ComInteressados,
            default => StatusProduto::Disponivel,
        };
    }

    /**
     * @param  Collection<int, StatusNegociacao>  $statusNegociacoes
     */
    private function maiorStatus(Collection $statusNegociacoes): ?StatusProduto
    {
        if ($statusNegociacoes->isEmpty()) {
            return null;
        }

        $status = match (true) {
            $statusNegociacoes->contains(StatusNegociacao::Reservado) => StatusNegociacao::Reservado,
            $statusNegociacoes->contains(StatusNegociacao::EmNegociacao) => StatusNegociacao::EmNegociacao,
            default => StatusNegociacao::Interessado,
        };

        return $status->statusProduto();
    }
}
