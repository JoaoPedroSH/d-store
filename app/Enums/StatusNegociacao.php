<?php

namespace App\Enums;

enum StatusNegociacao: string
{
    case Interessado  = 'interessado';
    case EmNegociacao = 'em_negociacao';
    case Reservado    = 'reservado';
    case Vendido      = 'vendido';
    case Cancelado    = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Interessado  => 'Interessado',
            self::EmNegociacao => 'Em negociação',
            self::Reservado    => 'Reservado',
            self::Vendido      => 'Vendido',
            self::Cancelado    => 'Cancelado',
        };
    }

    public function statusProduto(): StatusProduto
    {
        return match ($this) {
            self::Interessado  => StatusProduto::ComInteressados,
            self::EmNegociacao => StatusProduto::EmNegociacao,
            self::Reservado    => StatusProduto::Reservado,
            self::Vendido      => StatusProduto::Vendido,
            self::Cancelado    => StatusProduto::Disponivel,
        };
    }
}
