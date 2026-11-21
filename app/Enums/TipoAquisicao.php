<?php

namespace App\Enums;

enum TipoAquisicao: string
{
    case Proprio    = 'proprio';
    case Consignado = 'consignado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Proprio    => 'Estoque próprio',
            self::Consignado => 'Consignado',
        };
    }
}
