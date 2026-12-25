<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VitrineTest extends TestCase
{
    use RefreshDatabase;

    public function test_recorte_do_provador_e_separado_da_galeria_e_pode_ser_substituido_e_removido(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        $this->actingAs($admin);
        $categoria = Categoria::create(['nome' => 'Moda']);
        $dados = [
            'nome' => 'Vestido', 'categoria_id' => $categoria->id, 'tipo_aquisicao' => 'proprio',
            'preco_custo' => 20, 'preco_venda' => 100, 'estoque' => 2, 'publicado' => true,
        ];
        $this->post('/painel/produtos', $dados + ['recorte_provador' => UploadedFile::fake()->create('foto.pdf')])
            ->assertSessionHasErrors('recorte_provador');

        $primeiro = UploadedFile::fake()->image('primeiro.png');
        $this->post('/painel/produtos', $dados + ['recorte_provador' => $primeiro])->assertSessionHasNoErrors();
        $produto = $categoria->produtos()->sole();
        $rota = "/painel/produtos/{$produto->id}";
        $this->assertStringEndsWith($primeiro->hashName(), $this->get('/produto/vestido')->inertiaProps('produto.provador_url'));

        $segundo = UploadedFile::fake()->image('segundo.png');
        $this->put($rota, $dados + ['recorte_provador' => $segundo])->assertSessionHasNoErrors();
        $pagina = $this->get('/produto/vestido')->assertOk();
        $this->assertSame([], $pagina->inertiaProps('produto.imagens'));
        $this->assertStringEndsWith($segundo->hashName(), $pagina->inertiaProps('produto.provador_url'));
        $this->assertCount(1, Storage::disk('public')->allFiles());

        $this->put($rota, $dados + ['remover_recorte' => true])->assertSessionHasNoErrors();
        $this->assertNull($this->get('/produto/vestido')->inertiaProps('produto.provador_url'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_promocao_preserva_preco_original_ordena_catalogo_e_pode_ser_encerrada(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        $this->actingAs($admin);
        $categoria = Categoria::create(['nome' => 'Moda']);
        $dados = [
            'nome' => 'Vestido', 'categoria_id' => $categoria->id, 'tipo_aquisicao' => 'proprio',
            'preco_custo' => 20, 'preco_venda' => 100, 'estoque' => 2, 'publicado' => true, 'destaque' => true,
        ];
        foreach ([0, -1, 100, 101, '25.999'] as $invalido) {
            $this->post('/painel/produtos', $dados + ['preco_promocional' => $invalido])
                ->assertSessionHasErrors('preco_promocional');
        }

        $this->post('/painel/produtos', $dados + ['preco_promocional' => '69.90'])->assertSessionHasNoErrors()->assertRedirect();
        $produto = $categoria->produtos()->sole();
        $categoria->produtos()->create(['nome' => 'Blusa', 'preco_venda' => 80, 'destaque' => false, 'status' => 'disponivel'] + $dados);
        $this->assertEquals(100, $this->get('/produto/vestido')->assertOk()->inertiaProps('produto.preco_venda'));
        $this->assertEquals(69.9, $this->get('/produto/vestido')->assertOk()->inertiaProps('produto.preco_promocional'));
        $this->assertEquals(69.9, $this->get('/')->assertOk()->inertiaProps('destaques.0.preco_promocional'));
        $this->assertEquals(69.9, $this->get('/catalogo?ordenar=menor_preco')->assertOk()->inertiaProps('produtos.data.0.preco_promocional'));
        $this->assertSame('Blusa', $this->get('/catalogo?ordenar=maior_preco')->assertOk()->inertiaProps('produtos.data.0.nome'));
        $this->assertEquals(69.9, $produto->precoAtual());

        $this->put("/painel/produtos/{$produto->id}", $dados + ['preco_promocional' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->get('/produto/vestido')->assertOk()->inertiaProps('produto.preco_promocional'));
        $this->assertEquals(100, $produto->refresh()->precoAtual());
    }

    public function test_venda_sugere_promocao_mas_respeita_preco_ja_negociado(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        $this->actingAs($admin);
        $produto = Categoria::create(['nome' => 'Moda'])->produtos()->create([
            'nome' => 'Vestido', 'tipo_aquisicao' => 'proprio', 'preco_venda' => 100,
            'preco_promocional' => 75, 'estoque' => 2, 'status' => 'disponivel', 'publicado' => true,
        ]);
        $negociacao = $produto->negociacoes()->create(['status' => 'interessado']);
        $rota = "/painel/vendas/criar?negociacao={$negociacao->id}";

        $venda = $this->get($rota)->assertOk();
        $this->assertEquals(75, $venda->inertiaProps('produtos.0.preco_venda'));
        $this->assertEquals(75, $venda->inertiaProps('negociacao_pre_selecionada.preco_venda'));
        $negociacao->update(['preco_venda' => 65]);
        $this->assertEquals(65, $this->get($rota)->assertOk()->inertiaProps('negociacao_pre_selecionada.preco_venda'));
    }

    public function test_catalogo_de_destaques_exibe_apenas_pecas_publicadas_em_destaque(): void
    {
        $categoria = Categoria::create(['nome' => 'Moda']);
        foreach (['Vestido', 'Saia', 'Blusa'] as $nome) {
            $categoria->produtos()->create([
                'nome' => $nome, 'sku' => $nome, 'tipo_aquisicao' => 'proprio',
                'preco_custo' => 10, 'preco_venda' => 20, 'estoque' => 1, 'status' => 'disponivel',
                'publicado' => $nome !== 'Blusa', 'destaque' => $nome !== 'Saia',
            ]);
        }

        $resposta = $this->get('/catalogo?destaques=1')->assertOk();

        $this->assertTrue($resposta->inertiaProps('filtros.destaques'));
        $this->assertSame(['Vestido'], array_column($resposta->inertiaProps('produtos.data'), 'nome'));
    }

    public function test_vitrine_e_catalogo_agrupam_apenas_filhas_ativas(): void
    {
        $pai = Categoria::create(['nome' => 'Moda']);
        $filha = $pai->filhos()->create(['nome' => 'Vestidos']);
        $inativa = $pai->filhos()->create(['nome' => 'Arquivo', 'ativo' => false]);
        foreach ([$pai, $filha, $inativa] as $categoria) {
            $categoria->produtos()->create([
                'nome' => $categoria->nome, 'sku' => $categoria->slug, 'tipo_aquisicao' => 'proprio',
                'preco_custo' => 10, 'preco_venda' => 20, 'estoque' => 1, 'status' => 'disponivel',
                'publicado' => true, 'destaque' => true,
            ]);
        }

        $inicio = $this->get('/')->assertOk();
        $this->assertCount(3, $inicio->inertiaProps('destaques'));
        $this->assertCount(3, $inicio->inertiaProps('novidades'));
        $this->assertNull($inicio->inertiaProps('midia_url'));
        $this->assertSame(2, $inicio->inertiaProps('categorias_loja.0.produtos_count'));
        $this->assertSame(['vestidos'], array_column($inicio->inertiaProps('categorias_loja.0.filhos'), 'slug'));

        $grupo = $this->get('/catalogo?categoria=moda&ordenar=nome')->assertOk();
        $this->assertSame(['Moda', 'Vestidos'], array_column($grupo->inertiaProps('produtos.data'), 'nome'));

        $lista = $this->get('/catalogo?categoria=vestidos')->assertOk();
        $this->assertSame(['Vestidos'], array_column($lista->inertiaProps('produtos.data'), 'nome'));
        $this->assertSame('vestidos', $lista->inertiaProps('filtros.categoria'));
        $this->get('/catalogo?categoria=arquivo')->assertNotFound();
    }

    public function test_administrador_pode_publicar_substituir_e_remover_midia(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        $this->actingAs($admin);
        $rota = '/painel/configuracoes';
        $dados = ['loja_nome' => 'Boutique'];

        foreach (['foto.jpg' => 'image/jpeg', 'colecao.mp4' => 'video/mp4'] as $nome => $tipo) {
            $arquivo = UploadedFile::fake()->create($nome, 100, $tipo);
            $this->put($rota, $dados + ['midia_universo' => $arquivo])->assertSessionHasNoErrors()->assertRedirect();
            $url = $this->get('/')->assertOk()->inertiaProps('midia_url');
            $this->assertStringEndsWith($arquivo->hashName(), $url);
            $this->assertCount(1, Storage::disk('public')->files('universo'));
        }

        $this->put($rota, $dados + ['remover_midia' => true])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($this->get('/')->assertOk()->inertiaProps('midia_url'));
        $this->assertSame([], Storage::disk('public')->files('universo'));
    }
}
