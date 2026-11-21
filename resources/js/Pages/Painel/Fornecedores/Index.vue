<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    fornecedores: {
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
    tipo: props.filtros.tipo || '',
    ativo: props.filtros.ativo || '',
});

function aplicarFiltros() {
    router.get('/painel/fornecedores', filtroForm, { preserveState: true, replace: true });
}

function alternarSituacao(fornecedor) {
    router.patch(`/painel/fornecedores/${fornecedor.id}/situacao`, {}, { preserveScroll: true });
}

function excluir(fornecedor) {
    if (confirm(`Deseja excluir o cadastro de "${fornecedor.nome}"?`)) {
        router.delete(`/painel/fornecedores/${fornecedor.id}`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Fornecedores e Consignantes" />

        <CabecalhoPagina
            olho="Parcerias"
            titulo="Fornecedores & Consignantes"
            descricao="Gerencie fornecedores de mercadorias próprias e parceiros consignantes da boutique."
        >
            <template #acoes>
                <Link href="/painel/fornecedores/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Novo Parceiro</span>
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
                        placeholder="Nome, nome fantasia, documento..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div class="w-48">
                    <label class="rotulo text-xs">Tipo de Parceiro</label>
                    <select v-model="filtroForm.tipo" class="campo text-xs py-2">
                        <option value="">Todos os tipos</option>
                        <option value="fornecedor">Apenas Fornecedor</option>
                        <option value="consignante">Apenas Consignante</option>
                        <option value="ambos">Ambos (Fornecedor + Consignante)</option>
                    </select>
                </div>

                <div class="w-36">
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
            <div v-if="fornecedores.data && fornecedores.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Parceiro / Razão Social</th>
                            <th>Tipo de Relação</th>
                            <th>Contato & WhatsApp</th>
                            <th>Comissão Padrão</th>
                            <th>Produtos Vinculados</th>
                            <th>Situação</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="f in fornecedores.data" :key="f.id">
                            <td>
                                <div>
                                    <p class="font-semibold text-texto">{{ f.nome_exibicao }}</p>
                                    <p v-if="f.documento" class="text-xs text-texto-suave">Doc: {{ f.documento }}</p>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="text-xs font-semibold px-2.5 py-0.5 rounded-full"
                                    :class="{
                                        'bg-blue-100 text-blue-800': f.tipo === 'fornecedor',
                                        'bg-purple-100 text-purple-800': f.tipo === 'consignante',
                                        'bg-amber-100 text-amber-800': f.tipo === 'ambos',
                                    }"
                                >
                                    {{ f.tipo_rotulo }}
                                </span>
                            </td>
                            <td>
                                <div class="text-xs space-y-0.5">
                                    <p v-if="f.whatsapp || f.telefone" class="flex items-center gap-1 text-texto">
                                        {{ f.whatsapp || f.telefone }}
                                        <a
                                            v-if="linkWhatsApp(f.whatsapp || f.telefone)"
                                            :href="linkWhatsApp(f.whatsapp || f.telefone, 'Olá! Sou da Demari Store.')"
                                            target="_blank"
                                            class="text-emerald-700 hover:text-emerald-900 ml-1"
                                            title="WhatsApp"
                                        >
                                            <Icone nome="whatsapp" :tamanho="13" />
                                        </a>
                                    </p>
                                    <p v-if="f.email" class="text-texto-suave truncate max-w-[180px]">{{ f.email }}</p>
                                </div>
                            </td>
                            <td>
                                <span v-if="f.percentual_comissao" class="text-xs font-bold text-marca-escura">
                                    {{ f.percentual_comissao }}%
                                </span>
                                <span v-else class="text-xs text-texto-suave">—</span>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-texto">
                                    {{ numero(f.produtos_count) }} produto(s)
                                </span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="text-xs font-semibold"
                                    :class="f.ativo ? 'text-emerald-700' : 'text-stone-400'"
                                    @click="alternarSituacao(f)"
                                >
                                    {{ f.ativo ? 'Ativo' : 'Inativo' }}
                                </button>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link
                                        :href="`/painel/fornecedores/${f.id}/editar`"
                                        title="Editar dados"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-marca-escura"
                                    >
                                        <Icone nome="editar" :tamanho="16" />
                                    </Link>
                                    <button
                                        type="button"
                                        title="Excluir parceiro"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-red-50 hover:text-red-700"
                                        @click="excluir(f)"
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
                titulo="Nenhum fornecedor ou consignante cadastrado"
                descricao="Cadastre parceiros para abastecer o estoque ou gerenciar peças consignadas."
                icone="fornecedores"
            />
        </div>

        <Paginacao :links="fornecedores.links" />
    </div>
</template>

