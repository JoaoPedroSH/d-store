<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImagemService
{
    public function salvar(UploadedFile $arquivo, string $pasta): string
    {
        return $arquivo->store($pasta, 'public');
    }

    public function remover(?string $caminho): void
    {
        if (blank($caminho)) {
            return;
        }

        if (Storage::disk('public')->exists($caminho)) {
            Storage::disk('public')->delete($caminho);
        }
    }

    public function url(?string $caminho): ?string
    {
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
