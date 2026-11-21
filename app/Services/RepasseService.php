<?php

namespace App\Services;

use App\Enums\StatusRepasse;
use App\Models\Venda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepasseService
{
    public function __construct(private readonly MovimentacaoService $movimentacoes) {
    }

    public function pagar(Venda $venda, ?string $observacao = null): Venda
    {
        return DB::transaction(function () use ($venda, $observacao): Venda {
            $venda = Venda::query()->lockForUpdate()->findOrFail($venda->getKey());

            if (! $venda->repassePendente()) {
                throw ValidationException::withMessages([
                    'venda' => 'Este repasse não está pendente.',
                ]);
            }

            $venda->status_repasse = StatusRepasse::Pago;
            $venda->repasse_pago_em = now();
            $venda->observacoes_pagamento = $observacao;
            $venda->save();

            $this->movimentacoes->registrar(
                'saida_repasse',
                "Repasse da venda #{$venda->getKey()} — {$venda->produto?->nome}",
                -((float) $venda->repasse_consignante),
                $venda,
            );

            return $venda->refresh();
        });
    }

    public function estornar(Venda $venda, ?string $observacao = null): Venda
    {
        return DB::transaction(function () use ($venda, $observacao): Venda {
            $venda = Venda::query()->lockForUpdate()->findOrFail($venda->getKey());

            if (! $venda->ehConsignada() || $venda->status_repasse !== StatusRepasse::Pago) {
                throw ValidationException::withMessages([
                    'venda' => 'Somente repasses pagos podem ser estornados.',
                ]);
            }

            $venda->status_repasse = StatusRepasse::Pendente;
            $venda->repasse_pago_em = null;
            $venda->observacoes_pagamento = $observacao;
            $venda->save();

            $this->movimentacoes->registrar(
                'estorno_repasse',
                "Estorno do repasse da venda #{$venda->getKey()} — {$venda->produto?->nome}",
                (float) $venda->repasse_consignante,
                $venda,
            );

            return $venda->refresh();
        });
    }
}
