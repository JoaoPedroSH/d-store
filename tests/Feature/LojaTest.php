<?php

namespace Tests\Feature;

use App\Enums\StatusProduto;
use App\Enums\TipoAquisicao;
use App\Models\Categoria;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LojaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_inicial_carrega_com_sucesso(): void
    {
        $categoria = Categoria::query()->create([
            'nome' => 'Fitness',
            'slug' => 'fitness',
            'ordem' => 1,
        ]);

        Produto::query()->create([
            'nome' => 'Top Fitness Champagne',
            'slug' => 'top-fitness-champagne',
            'sku' => 'FIT-001',
            'descricao' => 'Top de alta sustentação',
            'categoria_id' => $categoria->id,
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 30.00,
            'preco_venda' => 89.90,
            'estoque' => 10,
            'status' => StatusProduto::Disponivel,
            'publicado' => true,
            'destaque' => true,
        ]);

        $resposta = $this->get('/');

        $resposta->assertStatus(200);
    }

    public function test_catalogo_filtra_produtos_publicados(): void
    {
        $categoria = Categoria::query()->create([
            'nome' => 'Lingerie',
            'slug' => 'lingerie',
            'ordem' => 2,
        ]);

        $produtoVisivel = Produto::query()->create([
            'nome' => 'Conjunto Rendado Marfim',
            'slug' => 'conjunto-rendado-marfim',
            'sku' => 'LING-001',
            'categoria_id' => $categoria->id,
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 40.00,
            'preco_venda' => 129.90,
            'estoque' => 5,
            'status' => StatusProduto::Disponivel,
            'publicado' => true,
        ]);

        $produtoOculto = Produto::query()->create([
            'nome' => 'Peça Oculta',
            'slug' => 'peca-oculta',
            'sku' => 'OCU-001',
            'categoria_id' => $categoria->id,
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 20.00,
            'preco_venda' => 50.00,
            'estoque' => 0,
            'status' => StatusProduto::Disponivel,
            'publicado' => false,
        ]);

        $resposta = $this->get('/catalogo');

        $resposta->assertOk();
        $this->assertSame([$produtoVisivel->slug], array_column($resposta->inertiaProps('produtos.data'), 'slug'));
        $this->get("/produto/{$produtoOculto->slug}")->assertNotFound();
    }

    public function test_pagina_individual_do_produto_exibe_detalhes(): void
    {
        $categoria = Categoria::query()->create([
            'nome' => 'Semijoias',
            'slug' => 'semijoias',
            'ordem' => 3,
        ]);

        $produto = Produto::query()->create([
            'nome' => 'Colar Banhado a Ouro Delicado',
            'slug' => 'colar-banhado-ouro-delicado',
            'sku' => 'JOIA-001',
            'descricao' => 'Semijoia com banho de ouro 18k e verniz protetor.',
            'categoria_id' => $categoria->id,
            'tipo_aquisicao' => TipoAquisicao::Proprio,
            'preco_custo' => 50.00,
            'preco_venda' => 159.00,
            'estoque' => 3,
            'status' => StatusProduto::Disponivel,
            'publicado' => true,
        ]);

        $resposta = $this->get("/produto/{$produto->slug}");

        $resposta->assertOk();
        $this->assertSame($produto->nome, $resposta->inertiaProps('produto.nome'));
        $this->assertDatabaseHas('visitas_loja', [
            'pagina' => 'loja.produto', 'slug' => $produto->slug, 'visualizacoes' => 1,
        ]);
    }
}
