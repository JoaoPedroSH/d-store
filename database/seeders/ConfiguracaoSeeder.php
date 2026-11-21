<?php

namespace Database\Seeders;

use App\Services\ConfiguracaoService;
use Illuminate\Database\Seeder;

class ConfiguracaoSeeder extends Seeder
{
    public function run(ConfiguracaoService $configuracoes): void
    {
        $configuracoes->semearPadroes();
    }
}
