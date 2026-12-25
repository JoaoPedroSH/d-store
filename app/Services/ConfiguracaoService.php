<?php

namespace App\Services;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ConfiguracaoService
{
    private const CHAVE_CACHE = 'configuracoes.da.loja';

    /**
     * @return array<string, string|null>
     */
    public function todas(): array
    {
        return Cache::memo()->rememberForever(self::CHAVE_CACHE, function (): array {
            $padroes = config('loja.padroes', []);
            $salvas = Configuracao::query()->pluck('valor', 'chave')->all();

            return array_merge($padroes, $salvas);
        });
    }

    public function obter(string $chave, mixed $padrao = null): mixed
    {
        $valores = $this->todas();

        return array_key_exists($chave, $valores) ? $valores[$chave] : $padrao;
    }

    public function obterBooleano(string $chave): bool
    {
        return in_array((string) $this->obter($chave, '0'), ['1', 'true', 'sim', 'on'], true);
    }

    /**
     * @param  array<string, mixed>  $valores
     */
    public function definirVarias(array $valores): void
    {
        $tipos = config('loja.tipos', []);

        DB::transaction(function () use ($valores, $tipos): void {
            foreach ($valores as $chave => $valor) {
                Configuracao::query()->updateOrCreate(
                    ['chave' => $chave],
                    [
                        'valor' => is_bool($valor) ? ($valor ? '1' : '0') : $valor,
                        'tipo' => $this->inferirTipo($chave, $tipos),
                        'grupo' => $this->inferirGrupo($chave),
                    ],
                );
            }
        });

        $this->limparCache();
    }

    public function definir(string $chave, mixed $valor): void
    {
        $this->definirVarias([$chave => $valor]);
    }

    public function limparCache(): void
    {
        Cache::memo()->forget(self::CHAVE_CACHE);
    }

    public function semearPadroes(): void
    {
        $tipos = config('loja.tipos', []);

        foreach (config('loja.padroes', []) as $chave => $valor) {
            Configuracao::query()->firstOrCreate(
                ['chave' => $chave],
                [
                    'valor' => $valor,
                    'tipo' => $this->inferirTipo($chave, $tipos),
                    'grupo' => $this->inferirGrupo($chave),
                ],
            );
        }

        $this->limparCache();
    }

    /**
     * @return array{fundo: string, superficie: string, primaria: string, primaria_escura: string, destaque: string, texto: string, texto_suave: string, fonte_titulos: string, fonte_texto: string}
     */
    public function temaSite(): array
    {
        return [
            'fundo' => (string) $this->obter('site_cor_fundo'),
            'superficie' => (string) $this->obter('site_cor_superficie'),
            'primaria' => (string) $this->obter('site_cor_primaria'),
            'primaria_escura' => (string) $this->obter('site_cor_primaria_escura'),
            'destaque' => (string) $this->obter('site_cor_destaque'),
            'texto' => (string) $this->obter('site_cor_texto'),
            'texto_suave' => (string) $this->obter('site_cor_texto_suave'),
            'fonte_titulos' => (string) $this->obter('site_fonte_titulos'),
            'fonte_texto' => (string) $this->obter('site_fonte_texto'),
        ];
    }

    /**
     * @return array{fundo: string, superficie: string, primaria: string, primaria_escura: string, destaque: string, texto: string, texto_suave: string, menu: string, fonte_titulos: string, fonte_texto: string}
     */
    public function temaPainel(): array
    {
        $sincronizado = $this->obterBooleano('identidades_sincronizadas');

        return [
            'fundo' => (string) $this->obter($sincronizado ? 'site_cor_fundo' : 'painel_cor_fundo'),
            'superficie' => (string) $this->obter('painel_cor_superficie'),
            'primaria' => (string) $this->obter($sincronizado ? 'site_cor_primaria' : 'painel_cor_primaria'),
            'primaria_escura' => (string) $this->obter('site_cor_primaria_escura'),
            'destaque' => (string) $this->obter($sincronizado ? 'site_cor_destaque' : 'painel_cor_destaque'),
            'texto' => (string) $this->obter($sincronizado ? 'site_cor_texto' : 'painel_cor_texto'),
            'texto_suave' => (string) $this->obter('site_cor_texto_suave'),
            'menu' => (string) $this->obter('painel_cor_menu'),
            'fonte_titulos' => (string) $this->obter($sincronizado ? 'site_fonte_titulos' : 'painel_fonte_titulos'),
            'fonte_texto' => (string) $this->obter($sincronizado ? 'site_fonte_texto' : 'painel_fonte_texto'),
        ];
    }

    /**
     * @return array{nome: string, titulo: string, descricao: string, whatsapp: string, email: string, endereco: string, instagram: string, facebook: string, tiktok: string, logo: string, favicon: string, seo_titulo: string, seo_descricao: string}
     */
    public function loja(): array
    {
        return [
            'nome' => (string) $this->obter('loja_nome'),
            'titulo' => (string) $this->obter('loja_titulo'),
            'descricao' => (string) $this->obter('loja_descricao'),
            'whatsapp' => (string) $this->obter('loja_whatsapp'),
            'email' => (string) $this->obter('loja_email'),
            'endereco' => (string) $this->obter('loja_endereco'),
            'instagram' => (string) $this->obter('loja_instagram'),
            'facebook' => (string) $this->obter('loja_facebook'),
            'tiktok' => (string) $this->obter('loja_tiktok'),
            'logo' => (string) $this->obter('loja_logo'),
            'favicon' => (string) $this->obter('loja_favicon'),
            'seo_titulo' => (string) $this->obter('seo_titulo'),
            'seo_descricao' => (string) $this->obter('seo_descricao'),
        ];
    }

    private function inferirTipo(string $chave, array $tipos): string
    {
        if (str_starts_with($chave, 'site_cor_') || str_starts_with($chave, 'painel_cor_')) {
            return array_key_exists('cor', $tipos) ? 'cor' : 'texto';
        }

        if (str_starts_with($chave, 'site_fonte_') || str_starts_with($chave, 'painel_fonte_')) {
            return 'fonte';
        }

        if ($chave === 'identidades_sincronizadas') {
            return 'booleano';
        }

        return 'texto';
    }

    private function inferirGrupo(string $chave): string
    {
        return match (true) {
            str_starts_with($chave, 'site_') => 'identidade_site',
            str_starts_with($chave, 'painel_') => 'identidade_painel',
            str_starts_with($chave, 'seo_') => 'seo',
            default => 'loja',
        };
    }
}
