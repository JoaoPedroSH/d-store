<?php

namespace App\Services;

use App\Enums\StatusNegociacao;
use App\Models\HistoricoStatusNegociacao;
use App\Models\Negociacao;
use Illuminate\Validation\ValidationException;

class NegociacaoService
{
    public function __construct(private readonly EstoqueService $estoque) {}

    /**
     * @param  array{produto_id: int, variacao_id?: int|null, cliente_id?: int|null, status?: string, observacoes?: string|null, preco_venda?: float|string|null, desconto?: float|string|null}  $dados
     */
    public function criar(array $dados): Negociacao
    {
        $negociacao = Negociacao::query()->create([
            ...$dados,
            'status' => $dados['status'] ?? StatusNegociacao::Interessado->value,
        ]);

        $this->registrarHistorico(
            $negociacao,
            null,
            $negociacao->status,
            'Negociação registrada.',
        );

        $this->estoque->sincronizarStatus($negociacao->produto);

        return $negociacao->refresh();
    }

    /**
     * @param  array{produto_id?: int, variacao_id?: int|null, cliente_id?: int|null, status?: string, observacoes?: string|null, preco_venda?: float|string|null, desconto?: float|string|null}  $dados
     */
    public function atualizar(Negociacao $negociacao, array $dados): Negociacao
    {
        $statusAnterior = $negociacao->status;
        $negociacao->fill($dados)->save();

        if ($statusAnterior !== $negociacao->status) {
            $this->registrarHistorico(
                $negociacao,
                $statusAnterior,
                $negociacao->status,
                'Status alterado pelo painel.',
            );
        }

        $this->estoque->sincronizarStatus($negociacao->produto);

        return $negociacao->refresh();
    }

    public function alterarStatus(
        Negociacao $negociacao,
        StatusNegociacao $novoStatus,
        ?string $observacao = null,
    ): Negociacao {
        if ($novoStatus === StatusNegociacao::Vendido) {
            throw ValidationException::withMessages([
                'status' => 'Registre a venda para concluir a negociação.',
            ]);
        }

        $statusAnterior = $negociacao->status;

        if ($statusAnterior === $novoStatus) {
            return $negociacao;
        }

        $negociacao->status = $novoStatus;
        $negociacao->save();

        $this->registrarHistorico($negociacao, $statusAnterior, $novoStatus, $observacao);
        $this->estoque->sincronizarStatus($negociacao->produto);

        return $negociacao->refresh();
    }

    public function registrarHistorico(
        Negociacao $negociacao,
        ?StatusNegociacao $statusAnterior,
        StatusNegociacao $statusNovo,
        ?string $observacao = null,
    ): HistoricoStatusNegociacao {
        return HistoricoStatusNegociacao::query()->create([
            'negociacao_id' => $negociacao->getKey(),
            'status_anterior' => $statusAnterior?->value,
            'status_novo' => $statusNovo->value,
            'observacao' => $observacao,
            'usuario_id' => auth()->id(),
        ]);
    }
}
