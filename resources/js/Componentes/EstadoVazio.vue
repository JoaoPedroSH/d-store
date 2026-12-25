<script setup>
import Icone from './Icone.vue';

defineProps({
    icone: {
        type: String,
        default: '',
    },
    titulo: {
        type: String,
        default: 'Nada por aqui ainda',
    },
    descricao: {
        type: String,
        default: 'Assim que houver registros, eles aparecerão nesta lista.',
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-borda-forte bg-white/50 px-6 py-14 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#f6eedf] text-marca-escura">
            <slot name="icone">
                <Icone v-if="icone" :nome="icone" :tamanho="24" />
                <svg v-else viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M12 3v18M3 12h18" stroke-linecap="round" />
                </svg>
            </slot>
        </span>
        <h3 class="mt-4 font-titulos text-2xl font-semibold text-texto">{{ titulo }}</h3>
        <p class="mt-1.5 max-w-md text-sm leading-relaxed text-texto-suave">{{ descricao }}</p>
        <div v-if="$slots.acao" class="mt-5">
            <slot name="acao" />
        </div>
    </div>
</template>
