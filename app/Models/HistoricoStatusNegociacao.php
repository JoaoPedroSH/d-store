<?php

namespace App\Models;

use App\Enums\StatusNegociacao;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'negociacao_id',
    'status_anterior',
    'status_novo',
    'observacao',
    'usuario_id',
])]
class HistoricoStatusNegociacao extends Model
{
    protected $table = 'historicos_status_negociacoes';

    protected function casts(): array
    {
        return [
            'status_anterior' => StatusNegociacao::class,
            'status_novo' => StatusNegociacao::class,
        ];
    }

    public function negociacao(): BelongsTo
    {
        return $this->belongsTo(Negociacao::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
