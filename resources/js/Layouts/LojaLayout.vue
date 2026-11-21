<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icone from '../Componentes/Icone.vue';
import { linkWhatsApp, slugFonte } from '../utilitarios/formatacao';

const page = usePage();

const loja = computed(() => page.props.loja ?? {});
const tema = computed(() => page.props.tema_site ?? {});
const categorias = computed(() => page.props.categorias_loja ?? []);

const menuAberto = ref(false);
const busca = ref('');

const linkContato = computed(() =>
    linkWhatsApp(loja.value.whatsapp, 'Olá! Vim pelo site da Lemari Store e gostaria de mais informações.'),
);

const estiloTema = computed(() => ({
    '--cor-fundo': tema.value.fundo,
    '--cor-superficie': tema.value.superficie,
    '--cor-primaria': tema.value.primaria,
    '--cor-primaria-escura': tema.value.primaria_escura,
    '--cor-destaque': tema.value.destaque,
    '--cor-texto': tema.value.texto,
    '--cor-texto-suave': tema.value.texto_suave,
    '--fonte-titulos-escolhida': `var(--font-${slugFonte(tema.value.fonte_titulos)})`,
    '--fonte-texto-escolhida': `var(--font-${slugFonte(tema.value.fonte_texto)})`,
}));

const redes = computed(() =>
    [
        { rotulo: 'Instagram', href: loja.value.instagram },
        { rotulo: 'Facebook', href: loja.value.facebook },
        { rotulo: 'TikTok', href: loja.value.tiktok },
    ].filter((rede) => rede.href),
);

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

        <div class="bg-menu px-4 py-2 text-[10px] tracking-[0.18em] text-[#d9c3a0] uppercase">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
                <p class="truncate">Atendimento personalizado • Compra direta pelo WhatsApp</p>
                <div class="hidden items-center gap-4 sm:flex">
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

        <header class="sticky top-0 z-40 border-b border-borda/70 bg-fundo/90 backdrop-blur-md">
            <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-borda text-texto-suave transition hover:border-marca hover:text-marca-escura lg:hidden"
                    aria-label="Abrir menu"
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

                    <div v-if="categorias.length" class="group relative">
                        <button
                            type="button"
                            class="flex items-center gap-1 text-xs font-semibold tracking-[0.16em] text-texto-suave uppercase transition hover:text-marca-escura"
                        >
                            Categorias
                            <Icone nome="seta_direita" :tamanho="12" class="rotate-90" />
                        </button>
                        <div
                            class="invisible absolute top-full left-1/2 mt-3 w-64 -translate-x-1/2 rounded-2xl border border-borda bg-superficie p-2 opacity-0 shadow-xl transition-all duration-200 group-hover:visible group-hover:opacity-100"
                        >
                            <Link
                                v-for="categoria in categorias"
                                :key="categoria.id"
                                :href="`/catalogo?categoria=${categoria.slug}`"
                                class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm text-texto transition hover:bg-[#f7efe2] hover:text-marca-escura"
                            >
                                {{ categoria.nome }}
                                <span class="text-[10px] text-texto-suave">{{ categoria.filhos?.length ?? 0 }}</span>
                            </Link>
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
                        WhatsApp
                    </a>
                    <a
                        v-else
                        href="/catalogo"
                        class="botao botao-contorno botao-pequeno hidden sm:inline-flex"
                    >
                        Ver catálogo
                    </a>
                </div>
            </div>

            <div v-if="menuAberto" class="border-t border-borda bg-superficie px-4 py-5 lg:hidden">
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
                <div class="grid grid-cols-2 gap-1">
                    <Link
                        v-for="categoria in categorias"
                        :key="categoria.id"
                        :href="`/catalogo?categoria=${categoria.slug}`"
                        class="rounded-xl px-3 py-2.5 text-sm text-texto transition hover:bg-[#f7efe2]"
                    >
                        {{ categoria.nome }}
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
                    Falar no WhatsApp
                </a>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-20 bg-menu text-[#e9dcc8]">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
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

                <div>
                    <p class="text-[10px] font-bold tracking-[0.2em] text-[#d9c3a0] uppercase">Atendimento</p>
                    <div class="mt-4 grid gap-3 text-sm text-[#c6b59d]">
                        <a v-if="loja.whatsapp" :href="linkContato" target="_blank" rel="noreferrer" class="flex items-center gap-2 transition hover:text-white">
                            <Icone nome="whatsapp" :tamanho="16" />
                            {{ loja.whatsapp }}
                        </a>
                        <a v-if="loja.email" :href="`mailto:${loja.email}`" class="flex items-center gap-2 transition hover:text-white">
                            <Icone nome="email" :tamanho="16" />
                            {{ loja.email }}
                        </a>
                        <p v-if="loja.endereco" class="flex items-start gap-2">
                            <Icone nome="local" :tamanho="16" class="mt-0.5 shrink-0" />
                            {{ loja.endereco }}
                        </p>
                    </div>
                </div>

                <div>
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
                        <p class="mt-2 text-xs leading-relaxed text-[#a9977f]">
                            Novidades, peças selecionadas e atendimento próximo.
                        </p>
                    </div>
                </div>
            </div>

            <div class="border-t border-white/10 px-4 py-5 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 text-[11px] text-[#a9977f] sm:flex-row">
                    <p>© {{ new Date().getFullYear() }} {{ loja.nome }}. Todos os direitos reservados.</p>
                    <Link href="/entrar" class="transition hover:text-white">Área administrativa</Link>
                </div>
            </div>
        </footer>

        <a
            v-if="linkContato"
            :href="linkContato"
            target="_blank"
            rel="noreferrer"
            class="fixed right-5 bottom-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#3f7a52] text-white shadow-[0_18px_35px_-12px_rgba(63,122,82,0.7)] transition hover:scale-105 hover:bg-[#356845]"
            aria-label="Falar no WhatsApp"
        >
            <Icone nome="whatsapp" :tamanho="24" />
        </a>
    </div>
</template>
