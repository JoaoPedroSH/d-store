<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    clientes: {
        type: Object,
        required: true,
    },
    filtros: {
        type: Object,
        default: () => ({}),
    },
});

const filtroForm = reactive({
    busca: props.filtros.busca || '',
    ativo: props.filtros.ativo || '',
});

function aplicarFiltros() {
    router.get('/painel/clientes', filtroForm, { preserveState: true, replace: true });
}

function alternarSituacao(cliente) {
    router.patch(`/painel/clientes/${cliente.id}/situacao`, {}, { preserveScroll: true });
}

function excluir(cliente) {
    if (confirm(`Deseja excluir o cadastro de "${cliente.nome}"?`)) {
        router.delete(`/painel/clientes/${cliente.id}`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Gerenciamento de Clientes" />

        <CabecalhoPagina
            olho="Relacionamento"
            titulo="Clientes & Contatos"
            descricao="Histórico de compras, preferências, preferências de contato e WhatsApp."
        >
            <template #acoes>
                <Link href="/painel/clientes/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Novo Cliente</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="aplicarFiltros">
                <div class="flex-1 min-w-[240px]">
                    <label class="rotulo text-xs">Pesquisar</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Nome, telefone, e-mail ou CPF..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div class="w-48">
                    <label class="rotulo text-xs">Situação</label>
                    <select v-model="filtroForm.ativo" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="sim">Ativos</option>
                        <option value="nao">Inativos</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 pt-5">
                    <button type="submit" class="botao text-xs py-2 px-4">
                        <Icone nome="busca" :tamanho="14" />
                        <span>Buscar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabela -->
        <div class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm">
            <div v-if="clientes.data && clientes.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Contato</th>
                            <th>Compras</th>
                            <th>Total Gasto</th>
                            <th>Perfil</th>
                            <th>Situação</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in clientes.data" :key="c.id">
                            <td>
                                <div>
                                    <Link
                                        :href="`/painel/clientes/${c.id}`"
                                        class="font-semibold text-texto hover:text-marca-escura transition"
                                    >
                                        {{ c.nome }}
                                    </Link>
                                    <p v-if="c.cpf" class="text-xs text-texto-suave">CPF: {{ c.cpf }}</p>
                                </div>
                            </td>
                            <td>
                                <div class="text-xs space-y-0.5">
                                    <p v-if="c.whatsapp || c.telefone" class="flex items-center gap-1 text-texto">
                                        <Icone nome="telefone" :tamanho="12" class="text-texto-suave" />
                                        {{ c.whatsapp || c.telefone }}
                                        <a
                                            v-if="linkWhatsApp(c.whatsapp || c.telefone)"
                                            :href="linkWhatsApp(c.whatsapp || c.telefone, 'Olá! Sou da Demari Store.')"
                                            target="_blank"
                                            class="text-emerald-700 hover:text-emerald-900 ml-1"
                                            title="Conversar no WhatsApp"
                                        >
                                            <Icone nome="whatsapp" :tamanho="13" />
                                        </a>
                                    </p>
                                    <p v-if="c.email" class="text-texto-suave truncate max-w-[200px]">
                                        {{ c.email }}
                                    </p>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-texto">
                                    {{ numero(c.vendas_count) }} pedido(s)
                                </span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-marca-escura">
                                    {{ moeda(c.total_compras) }}
                                </span>
                            </td>
                            <td>
                                <span
                                    v-if="c.recorrente"
                                    class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 uppercase"
                                >
                                    ★ Recorrente
                                </span>
                                <span v-else class="text-xs text-texto-suave">Novo</span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="text-xs font-semibold"
                                    :class="c.ativo ? 'text-emerald-700' : 'text-stone-400'"
                                    @click="alternarSituacao(c)"
                                >
                                    {{ c.ativo ? 'Ativo' : 'Inativo' }}
                                </button>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link
                                        :href="`/painel/clientes/${c.id}`"
                                        title="Ver histórico e perfil"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-texto"
                                    >
                                        <Icone nome="olho" :tamanho="16" />
                                    </Link>
                                    <Link
                                        :href="`/painel/clientes/${c.id}/editar`"
                                        title="Editar dados"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-marca-escura"
                                    >
                                        <Icone nome="editar" :tamanho="16" />
                                    </Link>
                                    <button
                                        type="button"
                                        title="Excluir cliente"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-red-50 hover:text-red-700"
                                        @click="excluir(c)"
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
                titulo="Nenhum cliente cadastrado"
                descricao="Cadastre novos clientes ou registre compras para acompanhar o relacionamento."
                icone="clientes"
            />
        </div>

        <Paginacao :links="clientes.links" />
    </div>
</template>

