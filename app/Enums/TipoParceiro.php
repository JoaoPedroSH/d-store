<?php

namespace App\Enums;

enum TipoParceiro: string
{
    case Fornecedor   = 'fornecedor';
    case Consignante  = 'consignante';
    case Ambos        = 'ambos';

    public function rotulo(): string
    {
        return match ($this) {
            self::Fornecedor  => 'Fornecedor',
            self::Consignante => 'Consignante',
            self::Ambos       => 'Fornecedor e Consignante',
        };
    }

    public function ehFornecedor(): bool
    {
        return in_array($this, [self::Fornecedor, self::Ambos]);
    }

    public function ehConsignante(): bool
    {
        return in_array($this, [self::Consignante, self::Ambos]);
    }
}
