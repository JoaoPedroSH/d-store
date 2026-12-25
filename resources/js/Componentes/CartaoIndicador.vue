<script setup>
import Icone from './Icone.vue';

defineProps({
    icone: {
        type: String,
        default: '',
    },
    titulo: {
        type: String,
        required: true,
    },
    valor: {
        type: String,
        default: '',
    },
    detalhe: {
        type: String,
        default: '',
    },
    variacao: {
        type: String,
        default: 'neutro',
    },
    destaque: {
        type: Boolean,
        default: false,
    },
});

const cores = {
    positivo: 'bg-emerald-50 text-emerald-700',
    alerta: 'bg-amber-50 text-amber-800',
    neutro: 'bg-[#f6eedf] text-marca-escura',
};
</script>

<template>
    <article
        class="cartao relative overflow-hidden p-5"
        :class="destaque ? 'bg-menu text-[#f7efe2]' : ''"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 wrap-anywhere">
                <p
                    class="text-xs font-bold tracking-wider uppercase"
                    :class="destaque ? 'text-[#d9c3a0]' : 'text-texto-suave'"
                >
                    {{ titulo }}
                </p>
                <p class="mt-3 font-titulos text-2xl leading-tight xl:text-3xl font-semibold tracking-tight">
                    {{ valor }}
                </p>
                <p v-if="detalhe" class="mt-2 text-xs" :class="destaque ? 'text-[#c9b99f]' : 'text-texto-suave'">
                    {{ detalhe }}
                </p>
            </div>
            <span
                v-if="icone || $slots.icone"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                :class="destaque ? 'bg-white/10 text-[#e8d5b4]' : cores[variacao] ?? cores.neutro"
            >
                <slot name="icone">
                    <Icone :nome="icone" />
                </slot>
            </span>
        </div>
        <slot />
    </article>
</template>
