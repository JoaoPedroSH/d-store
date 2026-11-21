<?php

namespace Tests\Unit;

use App\Enums\TipoAquisicao;
use App\Models\Produto;
use App\Services\CalculadoraFinanceira;
use PHPUnit\Framework\TestCase;

class CalculadoraFinanceiraTest extends TestCase
{
    private CalculadoraFinanceira $calculadora;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculadora = new CalculadoraFinanceira;
    }

    public function test_calcula_lucro_de_produto_proprio_corretamente(): void
    {
        $produto = new Produto([
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 50.00,
            'preco_venda' => 120.00,
            'despesas_adicionais' => 5.00,
        ]);

        $calculo = $this->calculadora->calcular(
            produto: $produto,
            precoVenda: 120.00,
            desconto: 10.00,
            despesasAdicionais: 2.00,
        );

        // Venda efetiva: 120 - 10 = 110
        // Custo: 50
        // Despesas totais: 5 (produto) + 2 (venda) = 7
        // Lucro: 110 - 50 - 7 = 53.00
        $this->assertEquals(110.00, $calculo->valorVenda);
        $this->assertEquals(53.00, $calculo->lucro);
        $this->assertEquals(0.00, $calculo->repasseConsignante);
        $this->assertEquals(0.00, $calculo->valorComissao);
    }

    public function test_calcula_consignacao_comissao_e_repasse_corretamente(): void
    {
        $produto = new Produto([
            'tipo_aquisicao' => TipoAquisicao::Consignado,
            'preco_custo' => 0.00,
            'preco_venda' => 200.00,
            'percentual_comissao' => 30.0,
            'despesas_adicionais' => 0.00,
        ]);

        $calculo = $this->calculadora->calcular(
            produto: $produto,
            precoVenda: 200.00,
            desconto: 0.00,
            percentualComissao: 30.0,
            despesasAdicionais: 10.00,
        );

        // Venda efetiva: 200.00
        // Comissão da loja (30% de 200): 60.00
        // Repasse ao consignante: 200 - 60 = 140.00
        // Lucro da loja: 60 - 10 (despesa) = 50.00
        $this->assertEquals(200.00, $calculo->valorVenda);
        $this->assertEquals(30.0, $calculo->percentualComissao);
        $this->assertEquals(60.00, $calculo->valorComissao);
        $this->assertEquals(140.00, $calculo->repasseConsignante);
        $this->assertEquals(50.00, $calculo->lucro);
    }
}
