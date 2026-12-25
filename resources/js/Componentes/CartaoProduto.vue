<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import EtiquetaStatus from './EtiquetaStatus.vue';
import PrecoProduto from './PrecoProduto.vue';

const props = defineProps({
    produto: {
        type: Object,
        required: true,
    },
});

const inicial = computed(() => {
    const base = props.produto.categoria?.nome || props.produto.nome || 'L';

    return base.charAt(0).toUpperCase();
});
</script>

<template>
    <Link :href="`/produto/${produto.slug}`" class="group block">
        <div class="relative aspect-[3/4] overflow-hidden rounded-2xl border border-borda bg-[#f4ecdf]">
            <img
                v-if="produto.imagem_url"
                :src="produto.imagem_url"
                :alt="produto.nome"
                loading="lazy"
                class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]"
            />
            <div v-else class="textura-papel padrao-xadrez flex h-full w-full flex-col items-center justify-center gap-2">
                <span class="font-titulos text-7xl leading-none font-semibold text-marca/30">{{ inicial }}</span>
                <span class="text-[9px] font-bold tracking-[0.24em] text-texto-suave/70 uppercase">
                    {{ produto.categoria?.nome ?? 'Demari' }}
                </span>
            </div>

            <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
                <EtiquetaStatus v-if="produto.destaque" cor="dourado" texto="Destaque" />
                <EtiquetaStatus
                    v-if="produto.status !== 'disponivel'"
                    :cor="produto.status_cor"
                    :texto="produto.status_rotulo"
                />
            </div>

            <div
                class="absolute inset-x-0 bottom-0 flex translate-y-2 items-center justify-center bg-gradient-to-t from-[#2f251d]/80 to-transparent p-4 pt-10 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100"
            >
                <span class="rounded-full border border-white/30 px-4 py-1.5 text-[10px] font-bold tracking-[0.18em] text-white uppercase">
                    Ver detalhes
                </span>
            </div>
        </div>

        <div class="mt-4">
            <p class="text-[9px] font-bold tracking-[0.2em] text-texto-suave uppercase">
                {{ produto.categoria?.nome ?? 'Seleção Demari' }}
            </p>
            <h3 class="mt-1 line-clamp-2 font-titulos text-xl leading-snug font-semibold text-texto transition group-hover:text-marca-escura">
                {{ produto.nome }}
            </h3>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <PrecoProduto :produto="produto" class="text-sm font-semibold text-texto" />
                <span v-if="produto.tem_variacoes" class="text-[10px] font-semibold tracking-wide text-texto-suave">
                    Variações
                </span>
            </div>
        </div>
    </Link>
</template>
