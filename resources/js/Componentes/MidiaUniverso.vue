<script setup>
defineProps({
    url: { type: String, required: true },
});

defineEmits(['falha']);
</script>

<template>
    <div class="cartao relative mx-auto w-full max-w-md self-center p-3">
        <video
            v-if="/\.(mp4|webm)$/i.test(url)"
            :src="url"
            controls
            playsinline
            preload="metadata"
            aria-label="Vídeo da coleção"
            class="aspect-[4/5] w-full rounded-xl bg-menu object-contain"
            @error="$emit('falha')"
        />
        <img
            v-else
            :src="url"
            alt="Peças selecionadas da coleção"
            loading="lazy"
            class="aspect-[4/5] w-full rounded-xl object-cover"
            @error="$emit('falha')"
        />
        <span class="absolute -top-3 left-4 -rotate-3 rounded-full border border-destaque bg-superficie px-4 py-2 text-xs font-semibold tracking-wider text-marca-escura uppercase shadow-sm">
            Peças selecionadas
        </span>
    </div>
</template>
