<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CartaoProduto from '../../Componentes/CartaoProduto.vue';
import Icone from '../../Componentes/Icone.vue';
import MidiaUniverso from '../../Componentes/MidiaUniverso.vue';
import LojaLayout from '../../Layouts/LojaLayout.vue';
import { linkWhatsApp } from '../../utilitarios/formatacao';

defineOptions({ layout: LojaLayout });

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
    midia_url: {
        type: String,
        default: null,
    },
    destaques: {
        type: Array,
        default: () => [],
    },
    novidades: {
        type: Array,
        default: () => [],
    },
});

const diferenciais = [
    {
        icone: 'brilho',
        titulo: 'Curadoria cuidadosa',
        descricao: 'Escolhemos cada peça pelo conforto e pelo caimento.',
    },
    {
        icone: 'negociacoes',
        titulo: 'Atendimento próximo',
        descricao: 'Ajudamos você a escolher o tamanho pelo WhatsApp.',
    },
    {
        icone: 'coracao',
        titulo: 'Peças com história',
        descricao: 'Nossa seleção reúne peças próprias e de parceiros.',
    },
];

const page = usePage();
const categorias = computed(() => page.props.categorias_loja ?? []);
const iconesCategorias = {
    'moda-casual': 'cabide',
    semijoias: 'diamante',
};
const loja = computed(() => page.props.loja ?? {});
const midiaComFalha = ref(null);
const mostrarMidia = computed(() => props.midia_url && props.midia_url !== midiaComFalha.value);
const indiceBanner = ref(0);

const bannerAtual = computed(() => props.banners[indiceBanner.value] ?? null);

const linkContato = computed(() =>
    linkWhatsApp(loja.value.whatsapp, 'Olá! Gostaria de conhecer as peças da Demari Store.'),
);

function avancarBanner(direcao) {
    if (!props.banners.length) {
        return;
    }

    indiceBanner.value =
        (indiceBanner.value + direcao + props.banners.length) % props.banners.length;
}
</script>

<template>
    <div>
        <Head title="Início" />

        <section class="relative overflow-hidden border-b border-borda/70">
            <div
                v-if="bannerAtual"
                class="absolute inset-0"
                :style="{
                    backgroundImage: bannerAtual.imagem_url ? `url(${bannerAtual.imagem_url})` : undefined,
                    backgroundSize: 'cover',
                    backgroundPosition: 'center',
                }"
            >
                <div class="absolute inset-0 bg-gradient-to-r from-[#241a12]/80 via-[#241a12]/50 to-transparent" />
            </div>

            <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                <div class="animar-surgir relative z-10 max-w-2xl">
                    <p
                        class="flex items-center gap-2 text-[10px] font-bold tracking-[0.28em] uppercase"
                        :class="bannerAtual ? 'text-[#e6d3b5]' : 'text-marca-escura'"
                    >
                        <span class="h-px w-8" :class="bannerAtual ? 'bg-[#e6d3b5]' : 'bg-marca'" />
                        Boutique de moda feminina
                    </p>

                    <h1
                        class="mt-5 max-w-2xl font-titulos text-5xl leading-[0.95] font-semibold tracking-tight sm:text-6xl lg:text-7xl"
                        :class="bannerAtual ? 'text-white' : 'text-texto'"
                    >
                        {{ bannerAtual?.titulo || 'Elegância que acompanha' }}
                        <span class="italic" :class="bannerAtual ? 'text-[#e6d3b5]' : 'text-marca'">
                            {{ bannerAtual ? '' : 'cada movimento' }}
                        </span>
                    </h1>

                    <p
                        class="mt-6 max-w-xl text-sm leading-relaxed sm:text-base"
                        :class="bannerAtual ? 'text-[#e7dccb]' : 'text-texto-suave'"
                    >
                        {{
                            bannerAtual?.subtitulo ||
                            'Roupas fitness, lingerie, moda casual e semijoias escolhidas uma a uma para você se sentir bem em todos os momentos.'
                        }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <Link
                            :href="bannerAtual?.link || '/catalogo'"
                            class="botao"
                            :class="bannerAtual ? 'bg-[#e6d3b5] text-[#2f251d] hover:bg-white' : 'botao-escuro'"
                        >
                            Explorar catálogo
                            <Icone nome="seta_direita" :tamanho="15" />
                        </Link>
                        <a
                            v-if="linkContato"
                            :href="linkContato"
                            target="_blank"
                            rel="noreferrer"
                            class="botao"
                            :class="bannerAtual ? 'border border-white/30 text-white hover:bg-white/10' : 'botao-contorno'"
                        >
                            <Icone nome="whatsapp" :tamanho="15" />
                            Saber mais
                        </a>
                    </div>

                    <ul
                        v-if="categorias.length"
                        aria-label="Categorias principais"
                        class="mt-10 flex flex-wrap items-center gap-x-7 gap-y-3 text-[10px] font-semibold tracking-[0.16em] uppercase"
                        :class="bannerAtual ? 'text-[#d9c3a0]' : 'text-texto-suave'"
                    >
                        <li
                            v-for="categoria in categorias"
                            :key="categoria.id"
                            class="flex min-h-6 items-center gap-2"
                        >
                            <Icone :nome="iconesCategorias[categoria.slug] ?? 'check'" :tamanho="16" />
                            {{ categoria.nome }}
                        </li>
                    </ul>

                    <div v-if="banners.length > 1" class="mt-10 flex items-center gap-3">
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-full border transition"
                            :class="bannerAtual ? 'border-white/30 text-white hover:bg-white/10' : 'border-borda-forte text-texto hover:border-marca'"
                            aria-label="Banner anterior"
                            @click="avancarBanner(-1)"
                        >
                            <Icone nome="seta_esquerda" :tamanho="16" />
                        </button>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="(banner, indice) in banners"
                                :key="banner.id"
                                type="button"
                                class="h-1.5 rounded-full transition-all"
                                :class="[
                                    indice === indiceBanner ? 'w-6 bg-marca' : 'w-1.5',
                                    indice === indiceBanner
                                        ? bannerAtual
                                            ? 'bg-[#e6d3b5]'
                                            : 'bg-marca'
                                        : bannerAtual
                                          ? 'bg-white/40'
                                          : 'bg-borda-forte',
                                ]"
                                :aria-label="`Banner ${indice + 1}`"
                                @click="indiceBanner = indice"
                            />
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-full border transition"
                            :class="bannerAtual ? 'border-white/30 text-white hover:bg-white/10' : 'border-borda-forte text-texto hover:border-marca'"
                            aria-label="Próximo banner"
                            @click="avancarBanner(1)"
                        >
                            <Icone nome="seta_direita" :tamanho="16" />
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="categorias.length" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="grid gap-10" :class="{ 'lg:grid-cols-[3fr_2fr]': mostrarMidia }">
                <div>
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-[10px] font-bold tracking-[0.24em] text-marca-escura uppercase">Explore por categoria</p>
                            <h2 class="mt-3 font-titulos text-4xl leading-tight font-semibold text-texto sm:text-5xl">
                                Encontre o seu universo
                            </h2>
                        </div>
                        <Link href="/catalogo" class="link-sutil text-xs font-semibold tracking-[0.16em] uppercase">
                            Ver tudo
                        </Link>
                    </div>

                    <div class="mt-8 grid gap-4" :class="[
                        categorias.length > 1 && 'sm:grid-cols-2',
                        !mostrarMidia && categorias.length === 3 && 'lg:grid-cols-3',
                        !mostrarMidia && categorias.length >= 4 && 'lg:grid-cols-4',
                    ]">
                        <div v-for="(categoria, indice) in categorias" :key="categoria.id" class="group/cartao relative">
                            <Link
                                :href="`/catalogo?categoria=${categoria.slug}`"
                                class="group relative flex min-h-56 flex-col justify-end overflow-hidden rounded-2xl border border-borda bg-[#f4ecdf] p-5"
                            >
                                <img
                                    v-if="categoria.imagem_url"
                                    :src="categoria.imagem_url"
                                    :alt="categoria.nome"
                                    loading="lazy"
                                    class="absolute inset-0 h-full w-full object-cover opacity-90 transition duration-700 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="textura-papel absolute inset-0 transition duration-700 group-hover:scale-105"
                                    :class="indice % 2 === 0 ? 'bg-[#f2e7d6]' : 'bg-[#ede1cf]'"
                                >
                                    <span class="absolute top-4 right-5 font-titulos text-8xl leading-none font-semibold text-marca/15">
                                        {{ categoria.nome.charAt(0) }}
                                    </span>
                                </div>
                                <div class="absolute inset-0 bg-gradient-to-t from-[#2f251d]/75 via-[#2f251d]/10 to-transparent" />
                                <div class="relative">
                                    <p class="text-[9px] font-bold tracking-[0.2em] text-[#e6d3b5] uppercase">
                                        {{ categoria.produtos_count }} peça{{ categoria.produtos_count === 1 ? '' : 's' }}
                                    </p>
                                    <h3 class="mt-1 font-titulos text-2xl font-semibold text-white">{{ categoria.nome }}</h3>
                                    <p class="mt-1 line-clamp-1 text-xs text-white/70">{{ categoria.descricao }}</p>
                                </div>
                            </Link>
                            <div
                                v-if="categoria.filhos.length"
                                class="mt-2 flex flex-wrap gap-1 lg:absolute lg:inset-x-2 lg:top-0 lg:max-h-28 lg:overflow-y-auto lg:rounded-xl lg:bg-superficie/95 lg:p-2 lg:pointer-fine:invisible lg:group-hover/cartao:visible lg:group-focus-within/cartao:visible"
                            >
                                <Link v-for="filho in categoria.filhos" :key="filho.id" :href="`/catalogo?categoria=${encodeURIComponent(filho.slug)}`" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-texto hover:bg-destaque/40">
                                    {{ filho.nome }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
                <MidiaUniverso v-if="mostrarMidia" :url="midia_url" @falha="midiaComFalha = midia_url" />
            </div>
        </section>

        <section v-if="destaques.length" class="border-y border-borda/70 bg-[#fbf7f0]">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold tracking-[0.24em] text-marca-escura uppercase">Seleção da casa</p>
                        <h2 class="mt-3 font-titulos text-4xl leading-tight font-semibold text-texto sm:text-5xl">
                            Peças em destaque
                        </h2>
                    </div>
                    <Link href="/catalogo?destaques=1" class="link-sutil text-xs font-semibold tracking-[0.16em] uppercase">
                        Ver destaques
                    </Link>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
                    <CartaoProduto v-for="produto in destaques" :key="produto.id" :produto="produto" />
                </div>
            </div>
        </section>

        <section v-if="novidades.length" class="mx-auto max-w-7xl px-4 py-12 md:py-16 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[10px] font-bold tracking-[0.24em] text-marca-escura uppercase">Recém-chegadas</p>
                    <h2 class="mt-3 font-titulos text-4xl leading-tight font-semibold text-texto sm:text-5xl">
                        Novidades na loja
                    </h2>
                </div>
                <Link href="/catalogo?ordenar=recentes" class="link-sutil text-xs font-semibold tracking-[0.16em] uppercase">
                    Ver novidades
                </Link>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
                <CartaoProduto v-for="produto in novidades" :key="produto.id" :produto="produto" />
            </div>
        </section>

        <section aria-label="Diferenciais da loja" class="mx-auto max-w-7xl px-4 pb-6 sm:px-6 lg:px-8">
            <ul class="grid divide-y divide-borda rounded-2xl border border-borda bg-superficie px-5 md:grid-cols-3 md:divide-x md:divide-y-0 md:px-0 md:py-6">
                <li v-for="item in diferenciais" :key="item.icone" class="flex items-start gap-3 py-4 md:px-5 md:py-0 lg:gap-4 lg:px-7">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-destaque/25 text-marca-escura">
                        <Icone :nome="item.icone" :tamanho="20" />
                    </span>
                    <div>
                        <h3 class="font-titulos text-xl leading-tight font-semibold">{{ item.titulo }}</h3>
                        <p class="mt-1 text-sm leading-snug text-texto-suave">{{ item.descricao }}</p>
                    </div>
                </li>
            </ul>
        </section>

        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative flex flex-col items-center gap-4 overflow-hidden rounded-2xl bg-menu px-5 py-6 text-center md:flex-row md:justify-between md:px-8 md:text-left">
                <div class="absolute -top-24 -right-16 h-64 w-64 rounded-full border border-[#8c6d3f]/40" />
                <div class="absolute -bottom-20 -left-10 h-52 w-52 rounded-full bg-[#8c6d3f]/20 blur-3xl" />
                <div class="relative">
                    <h2 class="font-titulos text-2xl leading-tight font-semibold text-white sm:text-3xl">Fale com a Demari</h2>
                    <p class="mt-1 text-sm leading-snug text-[#e7dccb]">
                        Tire dúvidas sobre tamanhos, combinações e disponibilidade.
                    </p>
                </div>
                <a
                    v-if="linkContato"
                    :href="linkContato"
                    target="_blank"
                    rel="noreferrer"
                    class="botao relative shrink-0 bg-[#e6d3b5] text-[#2f251d] hover:bg-white"
                >
                    <Icone nome="whatsapp" :tamanho="16" />
                    Tirar dúvidas
                </a>
                <Link
                    v-else
                    href="/catalogo"
                    class="botao relative shrink-0 bg-[#e6d3b5] text-[#2f251d] hover:bg-white"
                >
                    Explorar catálogo
                </Link>
            </div>
        </section>
    </div>
</template>
