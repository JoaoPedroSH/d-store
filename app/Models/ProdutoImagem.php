<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['produto_id', 'caminho', 'alt', 'ordem', 'capa'])]
#[Appends(['url'])]
class ProdutoImagem extends Model
{
    protected $table = 'produto_imagens';

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'capa' => 'boolean',
        ];
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->caminho);
    }
}
