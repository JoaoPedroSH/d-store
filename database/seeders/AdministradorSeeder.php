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
        $papel = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);

        $usuario = User::query()->firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@demaristore.com.br')],
            [
                'name' => env('ADMIN_NOME', 'Administração Demari'),
                'password' => Hash::make(env('ADMIN_SENHA', 'demari@2026')),
                'email_verified_at' => now(),
            ],
        );

        if (! $usuario->hasRole($papel)) {
            $usuario->assignRole($papel);
        }
    }
}
