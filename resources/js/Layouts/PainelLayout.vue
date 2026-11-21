<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icone from '../Componentes/Icone.vue';
import { iniciais, slugFonte } from '../utilitarios/formatacao';

const page = usePage();

const loja = computed(() => page.props.loja ?? {});
const tema = computed(() => page.props.tema_painel ?? {});
const usuario = computed(() => page.props.auth?.user ?? {});
const flash = computed(() => page.props.flash ?? {});

const menuAberto = ref(false);
const notificacoes = ref([]);

const estiloTema = computed(() => ({
    '--cor-fundo': tema.value.fundo,
    '--cor-superficie': tema.value.superficie,
    '--cor-primaria': tema.value.primaria,
    '--cor-primaria-escura': tema.value.primaria_escura,
    '--cor-destaque': tema.value.destaque,
    '--cor-texto': tema.value.texto,
    '--cor-texto-suave': tema.value.texto_suave,
    '--cor-menu': tema.value.menu,
    '--fonte-titulos-escolhida': `var(--font-${slugFonte(tema.value.fonte_titulos)})`,
    '--fonte-texto-escolhida': `var(--font-${slugFonte(tema.value.fonte_texto)})`,
}));

const grupos = [
    {
        titulo: 'Visão geral',
        itens: [{ rotulo: 'Dashboard', href: '/painel', icone: 'painel' }],
    },
    {
        titulo: 'Catálogo',
        itens: [
            { rotulo: 'Produtos', href: '/painel/produtos', icone: 'produtos' },
            { rotulo: 'Categorias', href: '/painel/categorias', icone: 'categorias' },
            { rotulo: 'Banners', href: '/painel/banners', icone: 'banners' },
        ],
    },
    {
        titulo: 'Relacionamento',
        itens: [
            { rotulo: 'Clientes', href: '/painel/clientes', icone: 'clientes' },
            { rotulo: 'Fornecedores', href: '/painel/fornecedores', icone: 'fornecedores' },
            { rotulo: 'Negociações', href: '/painel/negociacoes', icone: 'negociacoes' },
        ],
    },
    {
        titulo: 'Operação',
        itens: [
            { rotulo: 'Vendas', href: '/painel/vendas', icone: 'vendas' },
            { rotulo: 'Repasses', href: '/painel/repasses', icone: 'repasses' },
            { rotulo: 'Compras', href: '/painel/compras', icone: 'compras' },
            { rotulo: 'Consignações', href: '/painel/consignacoes', icone: 'consignacoes' },
        ],
    },
    {
        titulo: 'Financeiro',
        itens: [
            { rotulo: 'Financeiro', href: '/painel/financeiro', icone: 'financeiro' },
            { rotulo: 'Relatórios', href: '/painel/relatorios', icone: 'relatorios' },
        ],
    },
    {
        titulo: 'Sistema',
        itens: [{ rotulo: 'Configurações', href: '/painel/configuracoes', icone: 'configuracoes' }],
    },
];

const tituloAtual = computed(() => {
    const item = grupos
        .flatMap((grupo) => grupo.itens)
        .filter((entrada) => ativo(entrada.href))
        .sort((a, b) => b.href.length - a.href.length)[0];

    return item?.rotulo ?? 'Painel';
});

function ativo(href) {
    if (href === '/painel') {
        return page.url === '/painel' || page.url === '/painel/';
    }

    return page.url.startsWith(href);
}

function sair() {
    router.post('/sair');
}

function adicionarNotificacao(texto, tipo) {
    const id = Date.now() + Math.random();

    notificacoes.value.push({ id, texto, tipo });

    window.setTimeout(() => {
        notificacoes.value = notificacoes.value.filter((notificacao) => notificacao.id !== id);
    }, 5000);
}

watch(
    () => page.url,
    () => {
        menuAberto.value = false;
    },
);

watch(
    () => [flash.value?.sucesso, flash.value?.erro],
    ([sucesso, erro]) => {
        if (sucesso) {
            adicionarNotificacao(sucesso, 'sucesso');
        }

        if (erro) {
            adicionarNotificacao(erro, 'erro');
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="min-h-screen bg-fundo font-texto text-texto" :style="estiloTema">
        <Head>
            <link v-if="loja.favicon_url" rel="icon" :href="loja.favicon_url" />
        </Head>

        <div
            v-if="menuAberto"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden"
            @click="menuAberto = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-menu text-[#e9dcc8] transition-transform duration-300 lg:translate-x-0"
            :class="menuAberto ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full border border-[#8c6d3f] bg-white">
                    <img
                        v-if="loja.logo_url"
                        :src="loja.logo_url"
                        :alt="loja.nome"
                        class="h-full w-full object-cover"
                    />
                    <span v-else class="font-titulos text-xl font-semibold text-marca-escura">L</span>
                </span>
                <div class="min-w-0">
                    <p class="truncate font-titulos text-lg font-semibold tracking-[0.06em] text-white uppercase">
                        {{ loja.nome }}
                    </p>
                    <p class="text-[9px] tracking-[0.24em] text-[#b8a488] uppercase">Painel administrativo</p>
                </div>
                <button
                    type="button"
                    class="ml-auto text-[#b8a488] transition hover:text-white lg:hidden"
                    aria-label="Fechar menu"
                    @click="menuAberto = false"
                >
                    <Icone nome="fechar" :tamanho="20" />
                </button>
            </div>

            <nav class="rolagem-fina flex-1 overflow-y-auto px-3 py-5">
                <div v-for="grupo in grupos" :key="grupo.titulo" class="mb-5">
                    <p class="mb-2 px-3 text-[9px] font-bold tracking-[0.22em] text-[#9b8970] uppercase">
                        {{ grupo.titulo }}
                    </p>
                    <div class="grid gap-0.5">
                        <Link
                            v-for="item in grupo.itens"
                            :key="item.href"
                            :href="item.href"
                            class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                            :class="
                                ativo(item.href)
                                    ? 'bg-white/10 font-semibold text-white shadow-inner'
                                    : 'text-[#cbbba3] hover:bg-white/5 hover:text-white'
                            "
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg transition"
                                :class="ativo(item.href) ? 'bg-[#b08d57] text-white' : 'bg-white/5 text-[#b8a488] group-hover:text-white'"
                            >
                                <Icone :nome="item.icone" :tamanho="17" />
                            </span>
                            {{ item.rotulo }}
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="border-t border-white/10 p-4">
                <Link
                    href="/"
                    target="_blank"
                    class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm text-[#cbbba3] transition hover:bg-white/5 hover:text-white"
                >
                    <Icone nome="loja" :tamanho="16" />
                    Ver loja
                </Link>
            </div>
        </aside>

        <div class="lg:pl-72">
            <header class="sticky top-0 z-30 border-b border-borda/70 bg-fundo/90 backdrop-blur-md">
                <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-borda text-texto-suave transition hover:border-marca hover:text-marca-escura lg:hidden"
                        aria-label="Abrir menu"
                        @click="menuAberto = true"
                    >
                        <Icone nome="menu" :tamanho="20" />
                    </button>

                    <div class="min-w-0">
                        <p class="text-[9px] font-bold tracking-[0.2em] text-texto-suave uppercase">
                            {{ loja.nome }}
                        </p>
                        <p class="truncate font-titulos text-xl leading-tight font-semibold text-texto">
                            {{ tituloAtual }}
                        </p>
                    </div>

                    <div class="ml-auto flex items-center gap-2 sm:gap-3">
                        <Link
                            href="/"
                            target="_blank"
                            class="hidden items-center gap-1.5 rounded-full border border-borda bg-white/70 px-3.5 py-2 text-xs font-semibold text-texto-suave transition hover:border-marca hover:text-marca-escura sm:inline-flex"
                        >
                            <Icone nome="loja" :tamanho="14" />
                            Ver loja
                        </Link>

                        <div class="hidden items-center gap-2 border-l border-borda pl-3 md:flex">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-menu text-xs font-bold text-[#f3e6d2]">
                                {{ iniciais(usuario.nome) }}
                            </span>
                            <div class="leading-tight">
                                <p class="max-w-32 truncate text-xs font-semibold text-texto">{{ usuario.nome }}</p>
                                <p class="max-w-32 truncate text-[10px] text-texto-suave">{{ usuario.email }}</p>
                            </div>
                        </div>

                        <button type="button" class="botao botao-contorno botao-pequeno" @click="sair">
                            <Icone nome="sair" :tamanho="14" />
                            <span class="hidden sm:inline">Sair</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1500px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </main>
        </div>

        <div class="pointer-events-none fixed top-20 right-4 z-[60] grid w-full max-w-sm gap-2">
            <TransitionGroup
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-x-6 opacity-0"
                enter-to-class="translate-x-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-x-0 opacity-100"
                leave-to-class="translate-x-6 opacity-0"
            >
                <div
                    v-for="notificacao in notificacoes"
                    :key="notificacao.id"
                    class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-white p-4 shadow-xl"
                    :class="notificacao.tipo === 'erro' ? 'border-perigo/30' : 'border-sucesso/30'"
                >
                    <span
                        class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
                        :class="notificacao.tipo === 'erro' ? 'bg-red-50 text-perigo' : 'bg-emerald-50 text-sucesso'"
                    >
                        <Icone :nome="notificacao.tipo === 'erro' ? 'fechar' : 'check'" :tamanho="15" />
                    </span>
                    <p class="flex-1 text-sm leading-relaxed text-texto">{{ notificacao.texto }}</p>
                    <button
                        type="button"
                        class="text-texto-suave transition hover:text-texto"
                        aria-label="Fechar notificação"
                        @click="notificacoes = notificacoes.filter((item) => item.id !== notificacao.id)"
                    >
                        <Icone nome="fechar" :tamanho="14" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </div>
</template>
