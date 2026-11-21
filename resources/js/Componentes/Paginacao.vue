<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    links: {
        type: Array,
        default: () => [],
    },
});

function rotulo(link, indice) {
    const texto = (link.label ?? '').replaceAll('&laquo;', '').replaceAll('&raquo;', '').trim();

    if (indice === 0) {
        return '‹';
    }

    if (indice === props.links.length - 1) {
        return '›';
    }

    if (texto === 'Previous') {
        return '‹';
    }

    if (texto === 'Next') {
        return '›';
    }

    return texto;
}
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-1.5" aria-label="Paginação">
        <template v-for="(link, indice) in links" :key="indice">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                preserve-state
                class="flex h-9 min-w-9 items-center justify-center rounded-full border px-3 text-xs font-semibold transition"
                :class="
                    link.active
                        ? 'border-marca bg-marca text-white'
                        : 'border-borda bg-white text-texto-suave hover:border-marca hover:text-marca-escura'
                "
                :aria-current="link.active ? 'page' : undefined"
            >
                {{ rotulo(link, indice) }}
            </Link>
            <span
                v-else
                class="flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-xs text-texto-suave/40"
            >
                {{ rotulo(link, indice) }}
            </span>
        </template>
    </nav>
</template>
