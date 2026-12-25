<?php

namespace App\Services;

use App\Models\Produto;
use App\Models\ProdutoImagem;
use App\Models\ProdutoVariacao;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ProdutoService
{
    public function __construct(
        private readonly ImagemService $imagens,
        private readonly EstoqueService $estoque,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, UploadedFile>  $novasImagens
     */
    public function criar(array $dados, array $novasImagens = []): Produto
    {
        return DB::transaction(function () use ($dados, $novasImagens): Produto {
            $variacoes = $dados['variacoes'] ?? [];
            $produto = Produto::query()->create([
                ...Arr::except($dados, [
                    'variacoes',
                    'imagens',
                    'recorte_provador',
                    'remover_recorte',
                    'remover_imagens',
                    'imagem_capa_id',
                    'nova_capa',
                    'slug',
                ]),
                'estoque' => $this->estoqueInformado($dados, $variacoes),
            ]);

            $this->sincronizarRecorte($produto, $dados['recorte_provador'] ?? null, (bool) ($dados['remover_recorte'] ?? false));
            $this->sincronizarVariacoes($produto, $variacoes);
            $this->processarImagens(
                $produto,
                $dados['remover_imagens'] ?? [],
                $novasImagens,
                isset($dados['imagem_capa_id']) ? (int) $dados['imagem_capa_id'] : null,
                isset($dados['nova_capa']) ? (int) $dados['nova_capa'] : null,
            );

            $this->estoque->sincronizarStatus($produto);

            return $produto->refresh()->load(['categoria', 'fornecedor', 'imagens', 'variacoes']);
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, UploadedFile>  $novasImagens
     */
    public function atualizar(Produto $produto, array $dados, array $novasImagens = []): Produto
    {
        return DB::transaction(function () use ($produto, $dados, $novasImagens): Produto {
            $variacoes = $dados['variacoes'] ?? [];
            $produto->fill([
                ...Arr::except($dados, [
                    'variacoes',
                    'imagens',
                    'recorte_provador',
                    'remover_recorte',
                    'remover_imagens',
                    'imagem_capa_id',
                    'nova_capa',
                    'slug',
                ]),
                'estoque' => $this->estoqueInformado($dados, $variacoes),
            ])->save();

            $this->sincronizarRecorte($produto, $dados['recorte_provador'] ?? null, (bool) ($dados['remover_recorte'] ?? false));
            $this->sincronizarVariacoes($produto, $variacoes);
            $this->processarImagens(
                $produto,
                $dados['remover_imagens'] ?? [],
                $novasImagens,
                isset($dados['imagem_capa_id']) ? (int) $dados['imagem_capa_id'] : null,
                isset($dados['nova_capa']) ? (int) $dados['nova_capa'] : null,
            );

            $this->estoque->sincronizarStatus($produto);

            return $produto->refresh()->load(['categoria', 'fornecedor', 'imagens', 'variacoes']);
        });
    }

    private function sincronizarRecorte(Produto $produto, ?UploadedFile $arquivo, bool $remover): void
    {
        if ($arquivo === null && ! $remover) {
            return;
        }

        $anterior = $produto->imagem_provador;
        $produto->update([
            'imagem_provador' => $arquivo ? $this->imagens->salvar($arquivo, "produtos/{$produto->getKey()}/provador") : null,
        ]);
        DB::afterCommit(fn () => $this->imagens->remover($anterior));
    }

    public function excluir(Produto $produto): void
    {
        DB::transaction(function () use ($produto): void {
            $produto->load('imagens');

            foreach ($produto->imagens as $imagem) {
                $this->imagens->remover($imagem->caminho);
            }

            $produto->imagens()->delete();
            $produto->variacoes()->delete();
            $produto->delete();
            DB::afterCommit(fn () => $this->imagens->remover($produto->imagem_provador));
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, array<string, mixed>>  $variacoes
     */
    private function estoqueInformado(array $dados, array $variacoes): int
    {
        if ($variacoes !== []) {
            return (int) collect($variacoes)->sum(fn (array $variacao): int => (int) ($variacao['estoque'] ?? 0));
        }

        return (int) ($dados['estoque'] ?? 0);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variacoes
     */
    private function sincronizarVariacoes(Produto $produto, array $variacoes): void
    {
        $idsMantidos = [];

        foreach ($variacoes as $dadosVariacao) {
            $id = isset($dadosVariacao['id']) && $dadosVariacao['id'] !== null
                ? (int) $dadosVariacao['id']
                : null;

            /** @var ProdutoVariacao|null $variacao */
            $variacao = $id !== null
                ? $produto->variacoes()->whereKey($id)->first()
                : null;

            if ($variacao === null) {
                $variacao = new ProdutoVariacao;
                $variacao->produto_id = $produto->getKey();
            }

            $variacao->fill([
                'tamanho' => $dadosVariacao['tamanho'] ?? null,
                'cor' => $dadosVariacao['cor'] ?? null,
                'sku' => $dadosVariacao['sku'] ?? null,
                'estoque' => (int) ($dadosVariacao['estoque'] ?? 0),
            ]);
            $variacao->save();

            $idsMantidos[] = $variacao->getKey();
        }

        /** @var Collection<int, ProdutoVariacao> $remover */
        $remover = $produto->variacoes()
            ->when($idsMantidos !== [], fn ($query) => $query->whereKeyNot($idsMantidos))
            ->get();

        foreach ($remover as $variacao) {
            $variacao->delete();
        }
    }

    /**
     * @param  array<int, int|string>  $removerIds
     * @param  array<int, UploadedFile>  $novasImagens
     */
    private function processarImagens(
        Produto $produto,
        array $removerIds,
        array $novasImagens,
        ?int $capaId,
        ?int $novaCapa,
    ): void {
        $produto->load('imagens');

        foreach ($removerIds as $removerId) {
            /** @var ProdutoImagem|null $imagem */
            $imagem = $produto->imagens->firstWhere('id', (int) $removerId);

            if ($imagem === null) {
                continue;
            }

            $this->imagens->remover($imagem->caminho);
            $imagem->delete();
        }

        $ordem = (int) ($produto->imagens()->max('ordem') ?? 0);
        $novasIds = [];

        foreach ($novasImagens as $arquivo) {
            $caminho = $this->imagens->salvar($arquivo, "produtos/{$produto->getKey()}");

            $imagem = $produto->imagens()->create([
                'caminho' => $caminho,
                'alt' => $produto->nome,
                'ordem' => ++$ordem,
                'capa' => false,
            ]);

            $novasIds[] = $imagem->getKey();
        }

        $capaEscolhida = $capaId;

        if ($capaEscolhida === null && $novaCapa !== null) {
            $capaEscolhida = $novasIds[$novaCapa] ?? null;
        }

        if ($capaEscolhida !== null) {
            $this->definirCapa($produto, $capaEscolhida);
        }

        if (! $produto->imagens()->where('capa', true)->exists()) {
            $primeira = $produto->imagens()->orderBy('ordem')->orderBy('id')->first();
            $primeira?->update(['capa' => true]);
        }
    }

    private function definirCapa(Produto $produto, int $imagemId): void
    {
        $imagem = $produto->imagens()->whereKey($imagemId)->first();

        if ($imagem === null) {
            return;
        }

        $produto->imagens()->whereKeyNot($imagemId)->update(['capa' => false]);
        $imagem->update(['capa' => true]);
    }
}
