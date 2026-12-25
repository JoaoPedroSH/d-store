<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdministradorSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $email = env('ADMIN_EMAIL', $local ? 'admin@demaristore.com.br' : null);
        $senha = env('ADMIN_SENHA', $local ? 'demari@2026' : null);

        if (! $local && (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! is_string($senha) || strlen($senha) < 12)) {
            throw new \RuntimeException('Defina ADMIN_EMAIL válido e ADMIN_SENHA com pelo menos 12 caracteres.');
        }

        $papel = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);

        $usuario = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NOME', 'Administração Demari'),
                'password' => Hash::make($senha),
                'email_verified_at' => now(),
            ],
        );

        if (! $usuario->hasRole($papel)) {
            $usuario->assignRole($papel);
        }
    }
}
