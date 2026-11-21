<?php

namespace App\Services;

use App\Enums\TipoAquisicao;
use App\Models\Consignacao;
use App\Models\Produto;
use App\Models\ProdutoVariacao;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsignacaoService
{
    public function __construct(private readonly EstoqueService $estoque) {
    }

    /**
     * @param  array{fornecedor_id: int, produto_id?: int|null, variacao_id?: int|null, descricao?: string|null, quantidade_entregue: int, percentual_comissao: float|string, entregue_em: string, observacoes?: string|null}  $dados
     */
    public function registrar(array $dados): Consignacao
    {
        return DB::transaction(function () use ($dados): Consignacao {
            $produto = $dados['produto_id'] !== null
                ? Produto::query()->findOrFail($dados['produto_id'])
                : null;

            if ($produto !== null && $produto->tipo_aquisicao !== TipoAquisicao::Consignado) {
                throw ValidationException::withMessages([
                    'produto_id' => 'Somente produtos de estoque consignado podem receber consignações.',
                ]);
            }

            $consignacao = Consignacao::query()->create([
                'fornecedor_id' => $dados['fornecedor_id'],
                'produto_id' => $produto?->getKey(),
                'variacao_id' => $dados['variacao_id'] ?? null,
                'descricao' => $dados['descricao'] ?? null,
                'quantidade_entregue' => (int) $dados['quantidade_entregue'],
                'percentual_comissao' => $dados['percentual_comissao'],
                'entregue_em' => $dados['entregue_em'],
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            if ($produto !== null) {
                $variacao = $consignacao->variacao_id !== null
                    ? ProdutoVariacao::query()->findOrFail($consignacao->variacao_id)
                    : null;

                $this->estoque->registrarEntrada(
                    $produto,
                    $variacao,
                    (int) $consignacao->quantidade_entregue,
                    null,
                );
            }

            return $consignacao->refresh();
        });
    }

    public function registrarDevolucao(Consignacao $consignacao, int $quantidade, ?string $observacao = null): Consignacao
    {
        return DB::transaction(function () use ($consignacao, $quantidade, $observacao): Consignacao {
            $consignacao = Consignacao::query()->lockForUpdate()->findOrFail($consignacao->getKey());

            if ($quantidade <= 0) {
                throw ValidationException::withMessages([
                    'quantidade' => 'Informe uma quantidade maior que zero.',
                ]);
            }

            if ($quantidade > $consignacao->quantidadeDisponivel()) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade de devolução ultrapassa as peças disponíveis.',
                ]);
            }

            $consignacao->increment('quantidade_devolvida', $quantidade);

            if (filled($observacao)) {
                $consignacao->observacoes = trim(($consignacao->observacoes ?? '')."\n".$observacao);
                $consignacao->save();
            }

            if ($consignacao->produto_id !== null) {
                $produto = Produto::query()->findOrFail($consignacao->produto_id);
                $variacao = $consignacao->variacao_id !== null
                    ? ProdutoVariacao::query()->findOrFail($consignacao->variacao_id)
                    : null;

                $this->estoque->reduzir($produto, $variacao, $quantidade);
            }

            return $consignacao->refresh();
        });
    }
}
