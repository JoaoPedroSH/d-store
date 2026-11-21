<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait TemImagem
{
    public function getImagemUrlAttribute(): ?string
    {
        $caminho = $this->imagem;

        if (blank($caminho)) {
            return null;
        }

        if (Str::startsWith($caminho, ['http://', 'https://'])) {
            return $caminho;
        }

        if (file_exists(public_path($caminho))) {
            return asset($caminho);
        }

        return Storage::disk('public')->url($caminho);
    }
}
