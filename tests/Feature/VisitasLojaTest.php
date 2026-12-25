<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitasLojaTest extends TestCase
{
    use RefreshDatabase;

    public function test_ranking_soma_os_dias_e_limita_a_cinco_produtos(): void
    {
        $this->travelTo('2026-12-08 12:00:00');
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        foreach (['blusa', 'colar', 'saia', 'short', 'top', 'vestido'] as $slug) {
            DB::table('visitas_loja')->insert([
                'dia' => '2026-12-07', 'pagina' => 'loja.produto', 'slug' => $slug, 'visualizacoes' => 1,
            ]);
        }
        DB::table('visitas_loja')->insert([
            'dia' => '2026-12-08', 'pagina' => 'loja.produto', 'slug' => 'vestido', 'visualizacoes' => 3,
        ]);

        $resposta = $this->actingAs($admin)->get('/painel')->assertOk();

        $ranking = $resposta->inertiaProps('visitas.produtos');
        $this->assertCount(5, $ranking);
        $this->assertSame(['slug' => 'vestido', 'total' => 4], $ranking[0]);
        $this->assertSame(9, $resposta->inertiaProps('visitas.paginas.produto'));
    }

    public function test_buscas_diferentes_somam_visualizacoes_do_catalogo(): void
    {
        $this->freezeTime();

        $this->get('/catalogo?busca=azul')->assertOk();
        $this->get('/catalogo?busca=verde')->assertOk();

        $this->assertDatabaseCount('visitas_loja', 1);
        $this->assertDatabaseHas('visitas_loja', [
            'dia' => today()->toDateString(), 'pagina' => 'loja.catalogo', 'slug' => '', 'visualizacoes' => 2,
        ]);
    }

    public function test_pre_carregamentos_erros_e_paginas_internas_nao_contam(): void
    {
        $this->get('/', ['Purpose' => 'prefetch'])->assertOk();
        $this->head('/catalogo')->assertOk();
        $this->get('/produto/inexistente')->assertNotFound();
        $this->get('/entrar')->assertOk();

        $this->assertDatabaseEmpty('visitas_loja');
    }

    public function test_painel_mostra_sete_dias_incluindo_dias_sem_acessos_e_ignora_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'administrador', 'guard_name' => 'web']));
        $this->travelTo('2026-12-01 12:00:00');
        $this->get('/')->assertOk();
        $this->travel(1)->day();
        $this->get('/catalogo')->assertOk();
        $this->travel(6)->days();
        $this->get('/')->assertOk();
        $this->actingAs($admin)->get('/')->assertOk();

        $resposta = $this->get('/painel')->assertOk();

        $this->assertSame(['inicio' => 1, 'catalogo' => 1, 'produto' => 0], $resposta->inertiaProps('visitas.paginas'));
        $this->assertSame([1, 0, 0, 0, 0, 0, 1], array_column($resposta->inertiaProps('visitas.dias'), 'total'));
        $this->assertDatabaseCount('visitas_loja', 3);
    }
}
