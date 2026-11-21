<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import EtiquetaStatus from '../../../Componentes/EtiquetaStatus.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    produtos: {
        type: Object,
        required: true,
    },
    categorias: {
        type: Array,
        default: () => [],
    },
    filtros: {
        type: Object,
        default: () => ({}),
    },
});

const filtroForm = reactive({
    busca: props.filtros.busca || '',
    categoria_id: props.filtros.categoria_id || '',
    tipo_aquisicao: props.filtros.tipo_aquisicao || '',
    status: props.filtros.status || '',
    publicado: props.filtros.publicado || '',
});

function aplicarFiltros() {
    router.get('/painel/produtos', filtroForm, { preserveState: true, replace: true });
}

function limparFiltros() {
    filtroForm.busca = '';
    filtroForm.categoria_id = '';
    filtroForm.tipo_aquisicao = '';
    filtroForm.status = '';
    filtroForm.publicado = '';
    aplicarFiltros();
}

function alternarPublicacao(produto) {
    router.patch(`/painel/produtos/${produto.id}/publicacao`, {}, { preserveScroll: true });
}

function excluir(produto) {
    if (confirm(`Tem certeza que deseja excluir "${produto.nome}"?`)) {
        router.delete(`/painel/produtos/${produto.id}`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Gerenciamento de Produtos" />

        <CabecalhoPagina
            olho="Catálogo"
            titulo="Produtos & Estoque"
            descricao="Gerencie catálogo, variações de peças, estoque próprio ou consignado e preços."
        >
            <template #acoes>
                <Link href="/painel/produtos/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Novo Produto</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Filtros de Pesquisa -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5" @submit.prevent="aplicarFiltros">
                <div>
                    <label class="rotulo text-xs">Pesquisar</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Nome, código SKU..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div>
                    <label class="rotulo text-xs">Categoria</label>
                    <select v-model="filtroForm.categoria_id" class="campo text-xs py-2">
                        <option value="">Todas as categorias</option>
                        <option v-for="cat in categorias" :key="cat.id" :value="cat.id">
                            {{ cat.nome }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Tipo de Aquisição</label>
                    <select v-model="filtroForm.tipo_aquisicao" class="campo text-xs py-2">
                        <option value="">Todos os tipos</option>
                        <option value="proprio">Estoque Próprio</option>
                        <option value="consignado">Consignado</option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Status Comercial</label>
                    <select v-model="filtroForm.status" class="campo text-xs py-2">
                        <option value="">Todos os status</option>
                        <option value="disponivel">Disponível</option>
                        <option value="com_interessados">Com Interessados</option>
                        <option value="em_negociacao">Em Negociação</option>
                        <option value="reservado">Reservado</option>
                        <option value="vendido">Vendido</option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Publicação</label>
                    <select v-model="filtroForm.publicado" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="sim">Publicados na Loja</option>
                        <option value="nao">Ocultos</option>
                    </select>
                </div>

                <div class="sm:col-span-2 md:col-span-3 lg:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-borda/50">
                    <button type="button" class="botao-secundario text-xs py-2 px-3" @click="limparFiltros">
                        Limpar
                    </button>
                    <button type="submit" class="botao text-xs py-2 px-4">
                        <Icone nome="busca" :tamanho="14" />
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabela de Produtos -->
        <div class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm">
            <div v-if="produtos.data && produtos.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th class="w-16">Item</th>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Aquisição</th>
                            <th>Preço Custo / Venda</th>
                            <th>Estoque</th>
                            <th>Status</th>
                            <th>Publicado</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="produto in produtos.data" :key="produto.id">
                            <td>
                                <div class="h-12 w-12 overflow-hidden rounded-xl border border-borda bg-[#f0eae1] shrink-0">
                                    <img
                                        v-if="produto.imagem_url"
                                        :src="produto.imagem_url"
                                        :alt="produto.nome"
                                        class="h-full w-full object-cover"
                                    />
                                    <div v-else class="flex h-full w-full items-center justify-center text-texto-suave">
                                        <Icone nome="produtos" :tamanho="18" />
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="min-w-0">
                                    <p class="font-medium text-texto truncate">{{ produto.nome }}</p>
                                    <p class="text-xs text-texto-suave">
                                        SKU: {{ produto.sku || '—' }}
                                        <span v-if="produto.destaque" class="ml-1 text-marca-escura font-semibold">★ Destaque</span>
                                    </p>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs text-texto-suave">
                                    {{ produto.categoria?.nome || '—' }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="text-xs font-medium"
                                    :class="produto.tipo_aquisicao === 'proprio' ? 'text-blue-700' : 'text-purple-700'"
                                >
                                    {{ produto.tipo_aquisicao_rotulo }}
                                </span>
                            </td>
                            <td>
                                <div class="text-xs">
                                    <p class="font-bold text-texto">{{ moeda(produto.preco_venda) }}</p>
                                    <p class="text-texto-suave">Custo: {{ moeda(produto.preco_custo) }}</p>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="text-xs font-semibold"
                                    :class="produto.estoque <= 2 ? 'text-amber-700' : 'text-texto'"
                                >
                                    {{ numero(produto.estoque) }} un.
                                </span>
                            </td>
                            <td>
                                <EtiquetaStatus :cor="produto.status_cor" :texto="produto.status_rotulo" />
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="cursor-pointer text-xs font-semibold transition"
                                    :class="produto.publicado ? 'text-emerald-700 hover:text-emerald-900' : 'text-stone-400 hover:text-stone-600'"
                                    @click="alternarPublicacao(produto)"
                                >
                                    {{ produto.publicado ? 'Visível' : 'Oculto' }}
                                </button>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                        v-if="produto.publicado"
                                        :href="`/produto/${produto.slug}`"
                                        target="_blank"
                                        title="Ver na loja pública"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-texto transition"
                                    >
                                        <Icone nome="olho" :tamanho="16" />
                                    </a>
                                    <Link
                                        :href="`/painel/produtos/${produto.id}/editar`"
                                        title="Editar produto"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-marca-escura transition"
                                    >
                                        <Icone nome="editar" :tamanho="16" />
                                    </Link>
                                    <button
                                        type="button"
                                        title="Excluir produto"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-red-50 hover:text-red-700 transition"
                                        @click="excluir(produto)"
                                    >
                                        <Icone nome="lixo" :tamanho="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhum produto encontrado"
                descricao="Tente ajustar os filtros ou cadastre uma nova peça para o seu catálogo."
                icone="produtos"
            >
                <template #acao>
                    <Link href="/painel/produtos/criar" class="botao text-xs">
                        <Icone nome="mais" :tamanho="14" />
                        <span>Novo Produto</span>
                    </Link>
                </template>
            </EstadoVazio>
        </div>

        <Paginacao :links="produtos.links" />
    </div>
</template>

