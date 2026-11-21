<?php

namespace App\Services;

use App\Models\Produto;
use App\Models\ProdutoVariacao;

class WhatsAppService
{
    public function __construct(private readonly ConfiguracaoService $configuracoes) {
    }

    public function link(string $mensagem, ?string $numero = null): ?string
    {
        $numero = $this->normalizarNumero($numero ?? $this->configuracoes->loja()['whatsapp']);

        if ($numero === '') {
            return null;
        }

        return "https://wa.me/{$numero}?text=".rawurlencode($mensagem);
    }

    public function linkProduto(Produto $produto, ?ProdutoVariacao $variacao, string $url): ?string
    {
        $linhas = [
            'Olá! Tenho interesse neste produto:',
            $produto->nome,
        ];

        if (filled($produto->sku)) {
            $linhas[] = "Código: {$produto->sku}";
        }

        if ($variacao !== null) {
            $linhas[] = "Variação: {$variacao->rotulo}";
        }

        $linhas[] = $url;

        return $this->link(implode("\n", $linhas));
    }

    private function normalizarNumero(?string $numero): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero) ?? '';

        if ($digitos === '') {
            return '';
        }

        if (! str_starts_with($digitos, '55')) {
            return '55'.$digitos;
        }

        return $digitos;
    }
}
