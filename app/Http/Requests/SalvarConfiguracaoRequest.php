<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalvarConfiguracaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('administrador') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $cor = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'loja_nome' => ['required', 'string', 'max:120'],
            'loja_titulo' => ['nullable', 'string', 'max:160'],
            'loja_descricao' => ['nullable', 'string', 'max:500'],
            'loja_whatsapp' => ['nullable', 'string', 'max:30'],
            'loja_email' => ['nullable', 'email', 'max:255'],
            'loja_endereco' => ['nullable', 'string', 'max:255'],
            'loja_instagram' => ['nullable', 'string', 'max:255'],
            'loja_facebook' => ['nullable', 'string', 'max:255'],
            'loja_tiktok' => ['nullable', 'string', 'max:255'],
            'seo_titulo' => ['nullable', 'string', 'max:160'],
            'seo_descricao' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'midia_universo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:30720'],
            'remover_midia' => ['boolean'],
            'favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,ico', 'max:2048'],
            'site_cor_fundo' => $cor,
            'site_cor_superficie' => $cor,
            'site_cor_primaria' => $cor,
            'site_cor_primaria_escura' => $cor,
            'site_cor_destaque' => $cor,
            'site_cor_texto' => $cor,
            'site_cor_texto_suave' => $cor,
            'painel_cor_fundo' => $cor,
            'painel_cor_superficie' => $cor,
            'painel_cor_primaria' => $cor,
            'painel_cor_destaque' => $cor,
            'painel_cor_texto' => $cor,
            'painel_cor_menu' => $cor,
            'site_fonte_titulos' => ['nullable', 'string', 'in:Cormorant Garamond,Playfair Display'],
            'site_fonte_texto' => ['nullable', 'string', 'in:Manrope,Inter'],
            'painel_fonte_titulos' => ['nullable', 'string', 'in:Cormorant Garamond,Playfair Display'],
            'painel_fonte_texto' => ['nullable', 'string', 'in:Manrope,Inter'],
            'identidades_sincronizadas' => ['boolean'],
        ];
    }
}
