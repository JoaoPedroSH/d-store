<?php

namespace App\Enums;

enum StatusRepasse: string
{
    case Pendente = 'pendente';
    case Pago     = 'pago';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Pago     => 'Pago',
        };
    }
}
