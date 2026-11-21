<?php

namespace App\Enums;

enum StatusCompra: string
{
    case Pendente = 'pendente';
    case Parcial  = 'parcial';
    case Pago     = 'pago';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Parcial  => 'Pago parcialmente',
            self::Pago     => 'Pago',
        };
    }
}
