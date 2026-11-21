<?php

namespace App\Services;

use App\Enums\TipoAquisicao;
use App\Models\Produto;
use App\ValueObjects\CalculoVenda;

class CalculadoraFinanceira
{
    public function calcular(
        Produto $produto,
        float $precoVenda,
        float $desconto = 0,
        ?float $percentualComissao = null,
        float $despesasAdicionais = 0,
    ): CalculoVenda {
        $valorVendaCentavos = max(0, $this->paraCentavos($precoVenda) - $this->paraCentavos($desconto));
        $custoCentavos = $this->paraCentavos((float) $produto->preco_custo);
        $despesasCentavos = $this->paraCentavos((float) $produto->despesas_adicionais)
            + $this->paraCentavos($despesasAdicionais);

        if ($produto->tipo_aquisicao === TipoAquisicao::Consignado) {
            $percentual = $percentualComissao ?? $produto->percentualComissaoEfetivo();
            $percentual = max(0, min(100, $percentual));
            $comissaoCentavos = (int) round($valorVendaCentavos * $percentual / 100);
            $repasseCentavos = $valorVendaCentavos - $comissaoCentavos;
            $lucroCentavos = $comissaoCentavos - $despesasCentavos;

            return new CalculoVenda(
                valorVenda: $this->paraReais($valorVendaCentavos),
                percentualComissao: $percentual,
                valorComissao: $this->paraReais($comissaoCentavos),
                repasseConsignante: $this->paraReais($repasseCentavos),
                lucro: $this->paraReais($lucroCentavos),
            );
        }

        $lucroCentavos = $valorVendaCentavos - $custoCentavos - $despesasCentavos;

        return new CalculoVenda(
            valorVenda: $this->paraReais($valorVendaCentavos),
            percentualComissao: 0,
            valorComissao: 0,
            repasseConsignante: 0,
            lucro: $this->paraReais($lucroCentavos),
        );
    }

    private function paraCentavos(float $valor): int
    {
        return (int) round($valor * 100);
    }

    private function paraReais(int $centavos): float
    {
        return round($centavos / 100, 2);
    }
}
