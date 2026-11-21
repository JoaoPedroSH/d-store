<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            [
                'nome' => 'Fitness',
                'descricao' => 'Peças que acompanham o movimento com conforto e sustentação.',
                'ordem' => 1,
                'filhos' => [
                    ['nome' => 'Leggings', 'descricao' => 'Leggings e calças esportivas.', 'ordem' => 1],
                    ['nome' => 'Tops e Sutiãs Esportivos', 'descricao' => 'Tops e sutiãs para treino.', 'ordem' => 2],
                    ['nome' => 'Conjuntos Fitness', 'descricao' => 'Conjuntos coordenados para treinar.', 'ordem' => 3],
                    ['nome' => 'Shorts e Bermudas', 'descricao' => 'Shorts e bermudas esportivas.', 'ordem' => 4],
                ],
            ],
            [
                'nome' => 'Lingerie',
                'descricao' => 'Delicadeza e conforto para todos os momentos.',
                'ordem' => 2,
                'filhos' => [
                    ['nome' => 'Conjuntos de Lingerie', 'descricao' => 'Conjuntos coordenados.', 'ordem' => 1],
                    ['nome' => 'Calcinhas', 'descricao' => 'Calcinhas em diferentes modelagens.', 'ordem' => 2],
                    ['nome' => 'Sutiãs', 'descricao' => 'Sutiãs com sustentação e delicadeza.', 'ordem' => 3],
                    ['nome' => 'Camisolas e Robes', 'descricao' => 'Peças para dormir e relaxar.', 'ordem' => 4],
                ],
            ],
            [
                'nome' => 'Moda Casual',
                'descricao' => 'Peças versáteis para o dia a dia.',
                'ordem' => 3,
                'filhos' => [
                    ['nome' => 'Vestidos', 'descricao' => 'Vestidos para todas as ocasiões.', 'ordem' => 1],
                    ['nome' => 'Blusas e Camisetas', 'descricao' => 'Blusas e camisetas casuais.', 'ordem' => 2],
                    ['nome' => 'Calças e Jeans', 'descricao' => 'Calças e jeans de modelagem confortável.', 'ordem' => 3],
                    ['nome' => 'Saias e Shorts', 'descricao' => 'Saias e shorts casuais.', 'ordem' => 4],
                ],
            ],
            [
                'nome' => 'Semijoias',
                'descricao' => 'Detalhes dourados para iluminar o look.',
                'ordem' => 4,
                'filhos' => [
                    ['nome' => 'Brincos', 'descricao' => 'Brincos e argolas.', 'ordem' => 1],
                    ['nome' => 'Colares', 'descricao' => 'Colares e correntes.', 'ordem' => 2],
                    ['nome' => 'Anéis', 'descricao' => 'Anéis e alianças.', 'ordem' => 3],
                    ['nome' => 'Pulseiras', 'descricao' => 'Pulseiras e braceletes.', 'ordem' => 4],
                ],
            ],
        ];

        foreach ($categorias as $dadosCategoria) {
            $filhos = $dadosCategoria['filhos'];
            unset($dadosCategoria['filhos']);

            $categoria = Categoria::query()->firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($dadosCategoria['nome'])],
                [...$dadosCategoria, 'ativo' => true],
            );

            foreach ($filhos as $dadosFilho) {
                Categoria::query()->firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($dadosFilho['nome'])],
                    [
                        ...$dadosFilho,
                        'categoria_pai_id' => $categoria->getKey(),
                        'ativo' => true,
                    ],
                );
            }
        }
    }
}
