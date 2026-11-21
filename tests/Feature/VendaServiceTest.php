<?php

namespace Tests\Feature;

use App\Enums\StatusProduto;
use App\Enums\StatusRepasse;
use App\Enums\TipoAquisicao;
use App\Enums\TipoParceiro;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Consignacao;
use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\Venda;
use App\Services\VendaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_venda_de_estoque_proprio_com_baixa_de_estoque(): void
    {
        $categoria = Categoria::query()->create([
            'nome' => 'Casual',
            'slug' => 'casual',
            'ordem' => 1,
        ]);

        $cliente = Cliente::query()->create([
            'nome' => 'Beatriz Santos',
            'telefone' => '11988887777',
            'whatsapp' => '11988887777',
        ]);

        $produto = Produto::query()->create([
            'nome' => 'Vestido Seda Nude',
            'slug' => 'vestido-seda-nude',
            'sku' => 'CAS-001',
            'categoria_id' => $categoria->id,
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 80.00,
            'preco_venda' => 220.00,
            'estoque' => 5,
            'status' => StatusProduto::Disponivel,
            'publicado' => true,
        ]);

        $vendaService = app(VendaService::class);

        $venda = $vendaService->registrar([
            'cliente_id' => $cliente->id,
            'produto_id' => $produto->id,
            'preco_venda' => 220.00,
            'desconto' => 20.00,
            'despesas_adicionais' => 10.00,
            'observacoes_pagamento' => 'Pix',
        ]);

        // Verificações da Venda
        $this->assertInstanceOf(Venda::class, $venda);
        $this->assertEquals(200.00, $venda->valor_venda); // 220 - 20
        $this->assertEquals(110.00, $venda->lucro); // 200 - 80 (custo) - 10 (despesa)
        $this->assertEquals(StatusRepasse::Pago, $venda->status_repasse);

        // Verificação da baixa no estoque
        $this->assertEquals(4, $produto->fresh()->estoque);

        // Verificação do lançamento financeiro no caixa
        $this->assertDatabaseHas('movimentacoes_financeiras', [
            'tipo' => 'entrada_venda',
            'valor' => 200.00,
        ]);
    }

    public function test_registra_venda_de_peca_consignada_e_calcula_repasse_pendente(): void
    {
        $categoria = Categoria::query()->create([
            'nome' => 'Semijoias',
            'slug' => 'semijoias',
            'ordem' => 1,
        ]);

        $consignante = Fornecedor::query()->create([
            'nome' => 'Ateliê Ouro Fino',
            'tipo' => TipoParceiro::Consignante,
            'percentual_comissao' => 30.0,
        ]);

        $produto = Produto::query()->create([
            'nome' => 'Brinco Pérola e Ouro',
            'slug' => 'brinco-perola-ouro',
            'sku' => 'BRIN-001',
            'categoria_id' => $categoria->id,
            'fornecedor_id' => $consignante->id,
            'tipo_aquisicao' => TipoAquisicao::Consignado,
            'preco_custo' => 0.00,
            'preco_venda' => 100.00,
            'percentual_comissao' => 30.0,
            'estoque' => 3,
            'status' => StatusProduto::Disponivel,
            'publicado' => true,
        ]);

        $consignacao = Consignacao::query()->create([
            'fornecedor_id' => $consignante->id,
            'produto_id' => $produto->id,
            'quantidade_entregue' => 3,
            'quantidade_vendida' => 0,
            'quantidade_devolvida' => 0,
            'preco_venda_acordado' => 100.00,
            'percentual_comissao' => 30.0,
            'entregue_em' => now(),
        ]);

        $vendaService = app(VendaService::class);

        $venda = $vendaService->registrar([
            'produto_id' => $produto->id,
            'consignacao_id' => $consignacao->id,
            'preco_venda' => 100.00,
            'desconto' => 0.00,
            'percentual_comissao' => 30.0,
        ]);

        // Verificações da Venda Consignada
        $this->assertEquals(100.00, $venda->valor_venda);
        $this->assertEquals(30.00, $venda->valor_comissao); // 30% da loja
        $this->assertEquals(70.00, $venda->repasse_consignante); // 70% repasse
        $this->assertEquals(30.00, $venda->lucro);
        $this->assertEquals(StatusRepasse::Pendente, $venda->status_repasse);

        // Verifica incremento na quantidade vendida do lote
        $this->assertEquals(1, $consignacao->fresh()->quantidade_vendida);
        $this->assertEquals(2, $consignacao->fresh()->quantidadeDisponivel());
    }
}
