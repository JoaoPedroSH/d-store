<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_redirecionado_ao_acessar_painel(): void
    {
        $resposta = $this->get('/painel');

        $resposta->assertRedirect('/entrar');
    }

    public function test_administrador_pode_fazer_login_e_acessar_dashboard(): void
    {
        $papel = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);

        $admin = User::query()->create([
            'name' => 'Administradora Demari',
            'email' => 'admin@demaristore.com.br',
            'password' => Hash::make('senha123456'),
        ]);

        $admin->assignRole($papel);

        $respostaLogin = $this->post('/entrar', [
            'email' => 'admin@demaristore.com.br',
            'password' => 'senha123456',
        ]);

        $respostaLogin->assertRedirect('/painel');
        $this->assertAuthenticatedAs($admin);

        $respostaPainel = $this->get('/painel');
        $respostaPainel->assertStatus(200);
    }

    public function test_usuario_comum_sem_papel_admin_e_barrado_do_painel(): void
    {
        $usuario = User::query()->create([
            'name' => 'Usuário Comum',
            'email' => 'comum@teste.com',
            'password' => Hash::make('senha123456'),
        ]);

        $resposta = $this->actingAs($usuario)->get('/painel');

        $resposta->assertStatus(403);
    }

    public function test_usuario_pode_fazer_logout(): void
    {
        $usuario = User::query()->create([
            'name' => 'Admin Teste',
            'email' => 'teste@teste.com',
            'password' => Hash::make('senha123456'),
        ]);

        $resposta = $this->actingAs($usuario)->post('/sair');

        $resposta->assertRedirect('/');
        $this->assertGuest();
    }
}

