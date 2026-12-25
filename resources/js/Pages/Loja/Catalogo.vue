<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import CartaoProduto from '../../Componentes/CartaoProduto.vue';
import EstadoVazio from '../../Componentes/EstadoVazio.vue';
import Icone from '../../Componentes/Icone.vue';
import Paginacao from '../../Componentes/Paginacao.vue';
import LojaLayout from '../../Layouts/LojaLayout.vue';
import { linkWhatsApp } from '../../utilitarios/formatacao';

defineOptions({ layout: LojaLayout });

const props = defineProps({
    produtos: {
        type: Object,
        required: true,
    },

    filtros: {
        type: Object,
        default: () => ({ busca: '', categoria: '', ordenar: 'recentes' }),
    },
    categoria_selecionada: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const categorias = computed(() => page.props.categorias_loja ?? []);
const loja = computed(() => page.props.loja ?? {});

const busca = ref(props.filtros.busca ?? '');
const filtros = reactive({
    destaques: props.filtros.destaques,
    busca: props.filtros.busca ?? '',
    categoria: props.filtros.categoria ?? '',
    ordenar: props.filtros.ordenar ?? 'recentes',
});

const linkContato = computed(() =>
    linkWhatsApp(loja.value.whatsapp, 'Olá! Estou navegando pelo catálogo e gostaria de tirar uma dúvida.'),
);

const ordenacoes = [
    { valor: 'recentes', rotulo: 'Recentes' },
    { valor: 'menor_preco', rotulo: 'Menor preço' },
    { valor: 'maior_preco', rotulo: 'Maior preço' },
    { valor: 'nome', rotulo: 'Nome A–Z' },
];

function filtrar() {
    filtros.busca = busca.value;
    router.get('/catalogo', {
        destaques: filtros.destaques ? 1 : undefined,
        busca: filtros.busca || undefined,
        categoria: filtros.categoria || undefined,
        ordenar: filtros.ordenar !== 'recentes' ? filtros.ordenar : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function selecionarCategoria(slug) {
    filtros.categoria = slug;
    filtrar();
}

function limpar() {
    filtros.destaques = false;
    busca.value = '';
    filtros.busca = '';
    filtros.categoria = '';
    filtros.ordenar = 'recentes';
    filtrar();
}

watch(
    () => props.filtros,
    (novos) => {
        filtros.destaques = novos.destaques;
        busca.value = novos.busca ?? '';
        filtros.busca = novos.busca ?? '';
        filtros.categoria = novos.categoria ?? '';
        filtros.ordenar = novos.ordenar ?? 'recentes';
    },
);
</script>

<template>
    <div>
        <Head :title="filtros.destaques ? 'Peças em destaque' : categoria_selecionada?.nome ?? 'Catálogo'" />

        <section class="border-b border-borda/70 bg-[#fbf7f0]">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
                <p class="flex items-center gap-2 text-[10px] font-bold tracking-[0.26em] text-marca-escura uppercase">
                    <span class="h-px w-8 bg-marca" />
                    Coleção Demari
                </p>
                <div class="mt-4 flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <h1 class="font-titulos text-5xl leading-none font-semibold tracking-tight text-texto sm:text-6xl">
                            {{ filtros.destaques ? 'Peças em destaque' : categoria_selecionada?.nome ?? 'Nosso catálogo' }}
                        </h1>
                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-texto-suave">
                            {{ categoria_selecionada?.descricao || 'Peças selecionadas com carinho: fitness, lingerie, moda casual e semijoias para todos os momentos.' }}
                        </p>
                    </div>
                    <p class="text-[10px] font-bold tracking-[0.16em] text-texto-suave uppercase">
                        {{ produtos.total ?? 0 }} peça{{ (produtos.total ?? 0) === 1 ? '' : 's' }} encontrada{{ (produtos.total ?? 0) === 1 ? '' : 's' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[240px_1fr]">
                <aside>
                    <div class="lg:sticky lg:top-28">
                        <p class="text-[10px] font-bold tracking-[0.2em] text-texto-suave uppercase">Categorias</p>
                        <div class="mt-3 grid gap-1">
                            <button
                                type="button"
                                class="flex items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm transition"
                                :class="!filtros.categoria ? 'bg-menu font-semibold text-white' : 'text-texto-suave hover:bg-[#f5ecdf] hover:text-texto'"
                                @click="selecionarCategoria('')"
                            >
                                Todas as peças
                                <span class="text-[10px] opacity-70">{{ categorias.reduce((total, categoria) => total + (categoria.produtos_count ?? 0), 0) }}</span>
                            </button>
                            <div v-for="categoria in categorias" :key="categoria.id" class="group">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm transition"
                                    :class="filtros.categoria === categoria.slug ? 'bg-menu font-semibold text-white' : 'text-texto-suave hover:bg-[#f5ecdf] hover:text-texto'"
                                    @click="selecionarCategoria(categoria.slug)"
                                >
                                    {{ categoria.nome }}
                                    <span class="text-[10px] opacity-70">{{ categoria.produtos_count ?? 0 }}</span>
                                </button>
                                <div v-if="categoria.filhos?.length"
                                    class="ml-3 gap-0.5 border-l border-borda pl-3 group-hover:grid group-focus-within:grid [@media(hover:none)]:grid"
                                    :class="filtros.categoria === categoria.slug || categoria.filhos.some(f => f.slug === filtros.categoria) ? 'grid' : 'hidden'"
                                >
                                    <button
                                        v-for="filho in categoria.filhos"
                                        :key="filho.id"
                                        type="button"
                                        class="rounded-lg px-2 py-1.5 text-left text-xs text-texto-suave transition hover:text-marca-escura"
                                        :aria-pressed="filtros.categoria === filho.slug"
                                        :class="{ 'bg-fundo font-bold text-marca-escura': filtros.categoria === filho.slug }"
                                        @click="selecionarCategoria(filho.slug)"
                                    >
                                        {{ filho.nome }} <span class="opacity-60">({{ filho.produtos_count ?? 0 }})</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="separador my-6" />

                        <a
                            v-if="linkContato"
                            :href="linkContato"
                            target="_blank"
                            rel="noreferrer"
                            class="flex items-center gap-2 text-xs font-semibold text-marca-escura transition hover:underline"
                        >
                            <Icone nome="whatsapp" :tamanho="15" />
                            Não achou o que procura?
                        </a>
                    </div>
                </aside>

                <div>
                    <form class="flex flex-wrap items-center gap-2" @submit.prevent="filtrar">
                        <label class="relative flex-1 min-w-56">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-texto-suave">
                                <Icone nome="busca" :tamanho="16" />
                            </span>
                            <input
                                v-model="busca"
                                type="search"
                                placeholder="Buscar por nome ou código"
                                class="campo pl-9"
                            />
                        </label>

                        <label class="sr-only" for="ordenar-catalogo">Ordenar por</label>
                        <select
                            id="ordenar-catalogo"
                            v-model="filtros.ordenar"
                            class="campo w-auto min-w-40 cursor-pointer"
                            @change="filtrar"
                        >
                            <option v-for="opcao in ordenacoes" :key="opcao.valor" :value="opcao.valor">
                                {{ opcao.rotulo }}
                            </option>
                        </select>

                        <button type="submit" class="botao botao-primario">Buscar</button>
                        <button
                            v-if="filtros.destaques || filtros.busca || filtros.categoria || filtros.ordenar !== 'recentes'"
                            type="button"
                            class="botao botao-sutil botao-pequeno"
                            @click="limpar"
                        >
                            Limpar filtros
                        </button>
                    </form>

                    <div v-if="produtos.data?.length" class="mt-8 grid grid-cols-2 gap-x-4 gap-y-9 md:grid-cols-3 xl:grid-cols-4">
                        <CartaoProduto v-for="produto in produtos.data" :key="produto.id" :produto="produto" />
                    </div>
                    <EstadoVazio
                        v-else
                        class="mt-8"
                        titulo="Nenhuma peça encontrada"
                        descricao="Tente outro termo ou categoria. Se desejar, fale com a gente no WhatsApp que ajudamos a encontrar a peça ideal."
                    >
                        <template #icone><Icone nome="busca" :tamanho="24" /></template>
                        <template v-if="linkContato" #acao>
                            <a :href="linkContato" target="_blank" rel="noreferrer" class="botao botao-escuro">
                                <Icone nome="whatsapp" :tamanho="15" />
                                Falar no WhatsApp
                            </a>
                        </template>
                    </EstadoVazio>

                    <div class="mt-12 flex justify-center">
                        <Paginacao :links="produtos.links ?? []" />
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
