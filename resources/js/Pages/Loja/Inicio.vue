<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CartaoProduto from '../../Componentes/CartaoProduto.vue';
import Icone from '../../Componentes/Icone.vue';
import LojaLayout from '../../Layouts/LojaLayout.vue';
import { linkWhatsApp } from '../../utilitarios/formatacao';

defineOptions({ layout: LojaLayout });

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
    categorias: {
        type: Array,
        default: () => [],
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

const page = usePage();
const loja = computed(() => page.props.loja ?? {});
const indiceBanner = ref(0);

const bannerAtual = computed(() => props.banners[indiceBanner.value] ?? null);

const linkContato = computed(() =>
    linkWhatsApp(loja.value.whatsapp, 'Olá! Gostaria de conhecer as peças da Lemari Store.'),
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

        <section class="relative overflow-hidden border-b border-borda/70" :style="bannerAtual?.imagem_url ? {} : {}">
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

            <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:py-24">
                <div class="animar-surgir relative z-10">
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
                            Atendimento no WhatsApp
                        </a>
                    </div>

                    <div class="mt-10 flex flex-wrap items-center gap-x-7 gap-y-3 text-[10px] font-semibold tracking-[0.16em] uppercase" :class="bannerAtual ? 'text-[#d9c3a0]' : 'text-texto-suave'">
                        <span class="flex items-center gap-2"><Icone nome="check" :tamanho="13" /> Curadoria peça a peça</span>
                        <span class="flex items-center gap-2"><Icone nome="check" :tamanho="13" /> Compra pelo WhatsApp</span>
                        <span class="flex items-center gap-2"><Icone nome="check" :tamanho="13" /> Atendimento próximo</span>
                    </div>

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

                <div class="relative hidden lg:block">
                    <div class="absolute -top-8 -right-6 h-64 w-64 rounded-full border border-destaque/60" />
                    <div class="absolute -bottom-10 -left-8 h-40 w-40 rounded-full bg-destaque/20 blur-2xl" />

                    <div class="relative mx-auto w-full max-w-md">
                        <div class="overflow-hidden rounded-[2rem] border border-[#e2d0b4] bg-superficie p-3 shadow-[0_35px_80px_-45px_rgba(74,55,40,0.7)]">
                            <div class="textura-papel padrao-xadrez relative flex aspect-[4/5] flex-col items-center justify-center overflow-hidden rounded-[1.6rem] border border-[#eadcc7]">
                                <div class="absolute inset-5 rounded-[1.2rem] border border-[#d9c3a0]/70" />
                                <span class="relative flex h-24 w-24 items-center justify-center overflow-hidden rounded-full border border-destaque bg-white shadow-md">
                                    <img
                                        v-if="loja.logo_url"
                                        :src="loja.logo_url"
                                        :alt="loja.nome"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else class="font-titulos text-4xl font-semibold text-marca-escura">L</span>
                                </span>
                                <p class="relative mt-6 font-titulos text-3xl font-semibold tracking-[0.12em] text-texto uppercase">
                                    {{ loja.nome }}
                                </p>
                                <p class="relative mt-2 text-[9px] tracking-[0.3em] text-texto-suave uppercase">
                                    Curadoria feminina
                                </p>
                                <div class="relative mt-7 flex items-center gap-3 text-[#b08d57]">
                                    <span class="h-px w-10 bg-current" />
                                    <span class="font-titulos text-lg italic">desde sempre, para você</span>
                                    <span class="h-px w-10 bg-current" />
                                </div>
                            </div>
                        </div>

                        <div class="animar-flutuar absolute -right-4 bottom-16 rounded-2xl border border-borda bg-white/95 px-4 py-3 shadow-xl backdrop-blur">
                            <p class="text-[9px] font-bold tracking-[0.18em] text-texto-suave uppercase">Atendimento</p>
                            <p class="mt-1 font-titulos text-lg font-semibold text-texto">Direto no WhatsApp</p>
                        </div>

                        <div class="absolute -top-5 -left-5 rotate-[-6deg] rounded-full border border-destaque bg-[#fbf4e8] px-4 py-2 text-[9px] font-bold tracking-[0.18em] text-marca-escura uppercase shadow-sm">
                            Peças selecionadas
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="categorias.length" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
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

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="(categoria, indice) in categorias"
                    :key="categoria.id"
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
                    <Link href="/catalogo" class="botao botao-contorno botao-pequeno">
                        Ver catálogo
                        <Icone nome="seta_direita" :tamanho="14" />
                    </Link>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
                    <CartaoProduto v-for="produto in destaques" :key="produto.id" :produto="produto" />
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-borda bg-superficie p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#f6eedf] text-marca-escura">
                        <Icone nome="check" :tamanho="20" />
                    </span>
                    <h3 class="mt-4 font-titulos text-2xl font-semibold text-texto">Curadoria cuidadosa</h3>
                    <p class="mt-2 text-sm leading-relaxed text-texto-suave">
                        Cada peça é escolhida pensando em caimento, conforto e versatilidade para o seu dia a dia.
                    </p>
                </div>
                <div class="rounded-2xl border border-borda bg-superficie p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#f6eedf] text-marca-escura">
                        <Icone nome="whatsapp" :tamanho="20" />
                    </span>
                    <h3 class="mt-4 font-titulos text-2xl font-semibold text-texto">Atendimento próximo</h3>
                    <p class="mt-2 text-sm leading-relaxed text-texto-suave">
                        Tire dúvidas, consulte tamanhos e finalize sua compra conversando diretamente com a gente.
                    </p>
                </div>
                <div class="rounded-2xl border border-borda bg-superficie p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#f6eedf] text-marca-escura">
                        <Icone nome="consignacoes" :tamanho="20" />
                    </span>
                    <h3 class="mt-4 font-titulos text-2xl font-semibold text-texto">Peças com história</h3>
                    <p class="mt-2 text-sm leading-relaxed text-texto-suave">
                        Trabalhamos com estoque próprio e consignado, valorizando parceiros e escolhas conscientes.
                    </p>
                </div>
            </div>
        </section>

        <section v-if="novidades.length" class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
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

        <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-[2rem] bg-menu px-6 py-12 text-center sm:px-12 lg:py-16">
                <div class="absolute -top-24 -right-16 h-64 w-64 rounded-full border border-[#8c6d3f]/40" />
                <div class="absolute -bottom-20 -left-10 h-52 w-52 rounded-full bg-[#8c6d3f]/20 blur-3xl" />
                <p class="relative text-[10px] font-bold tracking-[0.26em] text-[#d9c3a0] uppercase">Fale com a Lemari</p>
                <h2 class="relative mx-auto mt-3 max-w-2xl font-titulos text-4xl leading-tight font-semibold text-white sm:text-5xl">
                    Vamos encontrar a peça certa para você?
                </h2>
                <p class="relative mx-auto mt-4 max-w-xl text-sm leading-relaxed text-[#cbbba3]">
                    Chame no WhatsApp e receba orientação de tamanhos, combinações e disponibilidade em tempo real.
                </p>
                <a
                    v-if="linkContato"
                    :href="linkContato"
                    target="_blank"
                    rel="noreferrer"
                    class="botao relative mt-7 bg-[#e6d3b5] text-[#2f251d] hover:bg-white"
                >
                    <Icone nome="whatsapp" :tamanho="16" />
                    Conversar agora
                </a>
                <Link
                    v-else
                    href="/catalogo"
                    class="botao relative mt-7 bg-[#e6d3b5] text-[#2f251d] hover:bg-white"
                >
                    Explorar catálogo
                </Link>
            </div>
        </section>
    </div>
</template>
