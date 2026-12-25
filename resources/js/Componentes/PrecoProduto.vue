<script setup>
import { moeda } from '../utilitarios/formatacao';

defineProps({
    produto: { type: Object, required: true },
});
</script>

<template>
    <span class="inline-flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
        <template v-if="produto.preco_promocional != null">
            <s class="whitespace-nowrap text-[0.75em] font-normal text-texto-suave">
                <span class="sr-only">De </span>{{ moeda(produto.preco_venda) }}
            </s>
            <span class="whitespace-nowrap text-marca-escura">
                <span class="sr-only">Por </span>{{ moeda(produto.preco_promocional) }}
            </span>
        </template>
        <template v-else>{{ moeda(produto.preco_venda) }}</template>
    </span>
</template>
