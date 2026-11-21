<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait TemSlug
{
    protected static function bootTemSlug(): void
    {
        static::saving(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = $model->gerarSlugUnico($model->nome);
            }
        });
    }

    protected function gerarSlugUnico(string $valor): string
    {
        $slugBase = Str::slug($valor);
        $slug = $slugBase;
        $contador = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = "{$slugBase}-{$contador}";
            $contador++;
        }

        return $slug;
    }
}
