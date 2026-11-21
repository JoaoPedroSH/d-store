<?php

namespace App\ValueObjects;

final readonly class CalculoVenda
{
    public function __construct(
        public float $valorVenda,
        public float $percentualComissao,
        public float $valorComissao,
        public float $repasseConsignante,
        public float $lucro,
    ) {
    }
}
