<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ConfiguracaoSeeder::class,
            CategoriaSeeder::class,
            AdministradorSeeder::class,
        ]);
    }
}
