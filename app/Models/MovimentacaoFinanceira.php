<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'tipo',
    'descricao',
    'valor',
    'origem_type',
    'origem_id',
    'usuario_id',
])]
class MovimentacaoFinanceira extends Model
{
    protected $table = 'movimentacoes_financeiras';

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    public function origem(): MorphTo
    {
        return $this->morphTo();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
