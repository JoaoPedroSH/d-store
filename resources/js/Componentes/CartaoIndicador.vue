<script setup>
defineProps({
    titulo: {
        type: String,
        required: true,
    },
    valor: {
        type: String,
        default: '',
    },
    descricao: {
        type: String,
        default: '',
    },
    destaque: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <article
        class="cartao relative overflow-hidden p-5"
        :class="destaque ? 'bg-menu text-[#f7efe2]' : ''"
    >
        <div class="flex items-start justify-between gap-4">
            <div>
                <p
                    class="text-[10px] font-bold tracking-[0.18em] uppercase"
                    :class="destaque ? 'text-[#d9c3a0]' : 'text-texto-suave'"
                >
                    {{ titulo }}
                </p>
                <p class="mt-3 font-titulos text-3xl leading-none font-semibold tracking-tight">
                    {{ valor }}
                </p>
                <p v-if="descricao" class="mt-2 text-xs" :class="destaque ? 'text-[#c9b99f]' : 'text-texto-suave'">
                    {{ descricao }}
                </p>
            </div>
            <span
                v-if="$slots.icone"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                :class="destaque ? 'bg-white/10 text-[#e8d5b4]' : 'bg-[#f6eedf] text-marca-escura'"
            >
                <slot name="icone" />
            </span>
        </div>
        <slot />
    </article>
</template>
