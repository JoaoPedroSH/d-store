<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icone from '../Componentes/Icone.vue';
import { linkWhatsApp, estiloDoTema } from '../utilitarios/formatacao';

const page = usePage();

const loja = computed(() => page.props.loja ?? {});
const tema = computed(() => page.props.tema_site ?? {});
const categorias = computed(() => page.props.categorias_loja ?? []);

const menuAberto = ref(false);
const categoriasAbertas = ref(false);
const busca = ref('');

const linkContato = computed(() =>
    linkWhatsApp(loja.value.whatsapp, 'Olá! Vim pelo site da Demari Store e gostaria de mais informações.'),
);

const estiloTema = computed(() => estiloDoTema(tema.value));

const redes = computed(() =>
    [
        { rotulo: 'Instagram', href: loja.value.instagram },
        { rotulo: 'Facebook', href: loja.value.facebook },
        { rotulo: 'TikTok', href: loja.value.tiktok },
    ].map((rede) => ({ ...rede, href: enderecoRede(rede) })).filter((rede) => rede.href),
);

function enderecoRede({ rotulo, href }) {
    const valor = href?.trim();
    if (!valor) {
        return null;
    }

    const dominio = `${rotulo.toLowerCase()}.com`;
    if (/^@[\w.]+$/.test(valor)) {
        return `https://www.${dominio}/${rotulo === 'TikTok' ? valor : valor.slice(1)}`;
    }

    try {
        const url = new URL(/^https?:\/\//i.test(valor) ? valor : `https://${valor}`);
        return url.hostname === dominio || url.hostname.endsWith(`.${dominio}`) ? url.href : null;
    } catch {
        return null;
    }
}

function urlCategoria(categoria) {
    return `/catalogo?categoria=${encodeURIComponent(categoria.slug)}`;
}

function buscar() {
    router.get(
        '/catalogo',
        { busca: busca.value || undefined },
        { preserveState: true, replace: true },
    );
}

watch(
    () => page.url,
    () => {
        menuAberto.value = false;
        categoriasAbertas.value = false;
    },
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-fundo font-texto text-texto" :style="estiloTema">
        <Head>
            <link v-if="loja.favicon_url" rel="icon" :href="loja.favicon_url" />
            <meta
                head-key="descricao"
                name="description"
                :content="loja.seo_descricao || loja.descricao"
            />
            <meta head-key="og-titulo" property="og:title" :content="loja.seo_titulo || loja.titulo" />
            <meta
                head-key="og-descricao"
                property="og:description"
                :content="loja.seo_descricao || loja.descricao"
            />
        </Head>

        <div class="bg-menu px-4 text-[10px] tracking-[0.18em] text-[#d9c3a0] uppercase">
            <div class="mx-auto flex min-h-7 max-w-7xl items-center justify-between gap-4">
                <p class="truncate">Atendimento personalizado • Compra direta pelo WhatsApp</p>
                <div v-if="redes.length" class="flex shrink-0 items-center gap-2">
                    <a
                        v-for="rede in redes"
                        :key="rede.rotulo"
                        :href="rede.href"
                        target="_blank"
                        rel="noreferrer"
                        :aria-label="rede.rotulo"
                        class="grid size-7 place-items-center transition hover:text-white"
                    >
                        <Icone :nome="rede.rotulo.toLowerCase()" :tamanho="17" />
                    </a>
                </div>
            </div>
        </div>

        <header class="sticky top-0 z-40 border-b border-borda/70 bg-fundo/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-borda text-texto-suave transition hover:border-marca hover:text-marca-escura lg:hidden"
                    :aria-label="menuAberto ? 'Fechar menu' : 'Abrir menu'"
                    :aria-expanded="menuAberto"
                    @click="menuAberto = !menuAberto"
                >
                    <Icone :nome="menuAberto ? 'fechar' : 'menu'" :tamanho="20" />
                </button>

                <Link href="/" class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full border border-destaque bg-white shadow-sm"
                    >
                        <img
                            v-if="loja.logo_url"
                            :src="loja.logo_url"
                            :alt="loja.nome"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="font-titulos text-xl font-semibold text-marca-escura">L</span>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate font-titulos text-xl leading-none font-semibold tracking-[0.08em] text-texto uppercase">
                            {{ loja.nome }}
                        </span>
                        <span class="mt-1 hidden text-[9px] tracking-[0.28em] text-texto-suave uppercase sm:block">
                            Moda feminina
                        </span>
                    </span>
                </Link>

                <nav class="ml-auto hidden items-center gap-6 lg:flex">
                    <Link
                        href="/"
                        class="text-xs font-semibold tracking-[0.16em] text-texto-suave uppercase transition hover:text-marca-escura"
                    >
                        Início
                    </Link>
                    <Link
                        href="/catalogo"
                        class="text-xs font-semibold tracking-[0.16em] text-texto-suave uppercase transition hover:text-marca-escura"
                    >
                        Catálogo
                    </Link>

                    <div
                        v-if="categorias.length"
                        class="relative"
                        @mouseenter="categoriasAbertas = true"
                        @mouseleave="categoriasAbertas = false"
                        @keydown.esc="categoriasAbertas = false"
                        @focusout="!$event.currentTarget.contains($event.relatedTarget) && (categoriasAbertas = false)"
                    >
                        <button
                            type="button"
                            class="flex items-center gap-1 py-2 text-xs font-semibold tracking-[0.16em] text-texto-suave uppercase hover:text-marca-escura"
                            :aria-expanded="categoriasAbertas"
                            @click="categoriasAbertas = true"
                        >
                            Categorias
                            <Icone nome="seta_direita" :tamanho="12" class="rotate-90" />
                        </button>
                        <div v-show="categoriasAbertas" class="absolute top-full left-1/2 w-72 -translate-x-1/2 pt-2">
                            <div class="cartao max-h-[65vh] overflow-y-auto p-2" @click="categoriasAbertas = false">
                                <div v-for="categoria in categorias" :key="categoria.id" class="group">
                                    <Link :href="urlCategoria(categoria)" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold group-hover:bg-fundo">
                                        {{ categoria.nome }}
                                        <Icone v-if="categoria.filhos.length" nome="seta_direita" :tamanho="14" class="rotate-90" />
                                    </Link>
                                    <div class="ml-4 hidden border-l border-borda pl-2 group-focus-within:grid group-hover:grid [@media(hover:none)]:grid">
                                        <Link v-for="filho in categoria.filhos" :key="filho.id" :href="urlCategoria(filho)" class="rounded-lg px-3 py-2 text-sm text-texto-suave hover:bg-fundo hover:text-texto">
                                            {{ filho.nome }}
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>

                <div class="ml-auto flex items-center gap-2 lg:ml-4">
                    <form class="hidden xl:block" @submit.prevent="buscar">
                        <label class="relative block">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-texto-suave">
                                <Icone nome="busca" :tamanho="16" />
                            </span>
                            <input
                                v-model="busca"
                                type="search"
                                placeholder="Buscar peças"
                                class="w-48 rounded-full border border-borda bg-white/80 py-2.5 pr-4 pl-9 text-xs text-texto transition outline-none placeholder:text-texto-suave/60 focus:w-56 focus:border-marca focus:ring-2 focus:ring-destaque/50"
                            />
                        </label>
                    </form>

                    <a
                        v-if="linkContato"
                        :href="linkContato"
                        target="_blank"
                        rel="noreferrer"
                        class="botao botao-escuro botao-pequeno hidden sm:inline-flex"
                    >
                        <Icone nome="whatsapp" :tamanho="15" />
                        Fale conosco
                    </a>
                </div>
            </div>

            <div v-if="menuAberto" class="max-h-[75dvh] overflow-y-auto border-t border-borda bg-superficie px-4 py-5 lg:hidden">
                <form class="mb-4" @submit.prevent="buscar">
                    <label class="relative block">
                        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-texto-suave">
                            <Icone nome="busca" :tamanho="16" />
                        </span>
                        <input
                            v-model="busca"
                            type="search"
                            placeholder="Buscar peças"
                            class="campo pl-9"
                        />
                    </label>
                </form>

                <div class="grid gap-1">
                    <Link href="/" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-texto hover:bg-[#f7efe2]">
                        Início
                    </Link>
                    <Link href="/catalogo" class="rounded-xl px-3 py-2.5 text-sm font-semibold text-texto hover:bg-[#f7efe2]">
                        Catálogo completo
                    </Link>
                </div>

                <p class="mt-4 mb-2 px-3 text-[10px] font-bold tracking-[0.18em] text-texto-suave uppercase">
                    Categorias
                </p>
                <div v-for="categoria in categorias" :key="categoria.id" class="grid">
                    <Link :href="urlCategoria(categoria)" class="px-3 py-2 text-sm font-semibold">{{ categoria.nome }}</Link>
                    <Link v-for="filho in categoria.filhos" :key="filho.id" :href="urlCategoria(filho)" class="ml-4 border-l border-borda px-4 py-2 text-sm text-texto-suave">
                        {{ filho.nome }}
                    </Link>
                </div>

                <a
                    v-if="linkContato"
                    :href="linkContato"
                    target="_blank"
                    rel="noreferrer"
                    class="botao botao-escuro mt-5 w-full"
                >
                    <Icone nome="whatsapp" :tamanho="16" />
                    Fale conosco
                </a>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-20 bg-menu text-[#e9dcc8]">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:px-8" :class="redes.length ? 'md:grid-cols-3' : 'md:grid-cols-2'">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-full border border-[#8c6d3f] bg-white">
                            <img
                                v-if="loja.logo_url"
                                :src="loja.logo_url"
                                :alt="loja.nome"
                                class="h-full w-full object-cover"
                            />
                            <span v-else class="font-titulos text-2xl font-semibold text-marca-escura">L</span>
                        </span>
                        <div>
                            <p class="font-titulos text-2xl font-semibold tracking-[0.08em] text-white uppercase">
                                {{ loja.nome }}
                            </p>
                            <p class="text-[9px] tracking-[0.28em] text-[#b8a488] uppercase">Moda feminina</p>
                        </div>
                    </div>
                    <p class="mt-5 max-w-xs text-sm leading-relaxed text-[#c6b59d]">
                        {{ loja.descricao }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] font-bold tracking-[0.2em] text-[#d9c3a0] uppercase">Navegação</p>
                    <div class="mt-4 grid gap-2.5 text-sm">
                        <Link href="/" class="transition hover:text-white">Início</Link>
                        <Link href="/catalogo" class="transition hover:text-white">Catálogo</Link>
                        <Link
                            v-for="categoria in categorias"
                            :key="categoria.id"
                            :href="`/catalogo?categoria=${categoria.slug}`"
                            class="transition hover:text-white"
                        >
                            {{ categoria.nome }}
                        </Link>
                    </div>
                </div>

                <div v-if="redes.length">
                    <p class="text-[10px] font-bold tracking-[0.2em] text-[#d9c3a0] uppercase">Acompanhe</p>
                    <div class="mt-4 grid gap-2.5 text-sm">
                        <a
                            v-for="rede in redes"
                            :key="rede.rotulo"
                            :href="rede.href"
                            target="_blank"
                            rel="noreferrer"
                            class="transition hover:text-white"
                        >
                            {{ rede.rotulo }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="border-t border-white/10 px-4 py-5 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl text-center text-[11px] text-[#a9977f] sm:text-left">
                    <button type="button" class="cursor-default" aria-label="Área administrativa" @click="router.visit('/entrar')">©</button>
                    {{ new Date().getFullYear() }} {{ loja.nome }}. Todos os direitos reservados.
                </div>
            </div>
        </footer>
    </div>
</template>
