<?php

namespace App\Enums;

enum StatusProduto: string
{
    case Disponivel = 'disponivel';
    case ComInteressados = 'com_interessados';
    case EmNegociacao = 'em_negociacao';
    case Reservado = 'reservado';
    case Vendido = 'vendido';

    public function rotulo(): string
    {
        return match ($this) {
            self::Disponivel      => 'Disponível',
            self::ComInteressados => 'Com interessados',
            self::EmNegociacao    => 'Em negociação',
            self::Reservado       => 'Reservado',
            self::Vendido         => 'Vendido',
        };
    }

    public function corClasse(): string
    {
        return match ($this) {
            self::Disponivel      => 'verde',
            self::ComInteressados => 'amarelo',
            self::EmNegociacao    => 'laranja',
            self::Reservado       => 'azul',
            self::Vendido         => 'cinza',
        };
    }

    public function disponivel(): bool
    {
        return $this === self::Disponivel;
    }
}
