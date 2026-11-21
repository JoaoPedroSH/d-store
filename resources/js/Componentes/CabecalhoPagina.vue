<script setup>
defineProps({
    titulo: {
        type: String,
        required: true,
    },
    descricao: {
        type: String,
        default: '',
    },
    olho: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p v-if="olho" class="text-[10px] font-bold tracking-[0.2em] text-marca-escura uppercase">
                {{ olho }}
            </p>
            <h1 class="font-titulos text-3xl leading-tight font-semibold tracking-tight text-texto sm:text-4xl">
                {{ titulo }}
            </h1>
            <p v-if="descricao" class="mt-2 max-w-2xl text-sm leading-relaxed text-texto-suave">
                {{ descricao }}
            </p>
        </div>

        <div v-if="$slots.acoes" class="flex flex-wrap items-center gap-2">
            <slot name="acoes" />
        </div>
    </header>
</template>
