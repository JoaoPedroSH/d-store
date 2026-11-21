<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    consignacoes: {
        type: Object,
        required: true,
    },
    fornecedores: {
        type: Array,
        default: () => [],
    },
    filtros: {
        type: Object,
        default: () => ({}),
    },
    resumo: {
        type: Object,
        default: () => ({}),
    },
});

const filtroForm = reactive({
    fornecedor_id: props.filtros.fornecedor_id || '',
    situacao: props.filtros.situacao || '',
});

function aplicarFiltros() {
    router.get('/painel/consignacoes', filtroForm, { preserveState: true, replace: true });
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Controle de Consignações" />

        <CabecalhoPagina
            olho="Consignações"
            titulo="Gestão de Peças Consignadas"
            descricao="Acompanhe lotes entregues por consignantes, peças vendidas, saldo em loja e devoluções."
        >
            <template #acoes>
                <Link href="/painel/consignacoes/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Entrada Consignada</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Indicadores -->
        <div class="grid gap-4 sm:grid-cols-2">
            <CartaoIndicador
                titulo="Peças em Consignação Ativas"
                :valor="`${numero(resumo.pecas_em_consignacao)} peças`"
                icone="consignacoes"
                detalhe="Disponíveis na boutique para venda"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Consignantes Parceiros Ativos"
                :valor="numero(resumo.consignantes_ativos)"
                icone="fornecedores"
                detalhe="Fornecedores de peças consignadas"
                variacao="neutro"
            />
        </div>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="aplicarFiltros">
                <div class="flex-1 min-w-[240px]">
                    <label class="rotulo text-xs">Consignante</label>
                    <select v-model="filtroForm.fornecedor_id" class="campo text-xs py-2">
                        <option value="">Todos os parceiros</option>
                        <option v-for="f in fornecedores" :key="f.id" :value="f.id">
                            {{ f.nome_fantasia || f.nome }}
                        </option>
                    </select>
                </div>

                <div class="w-48">
                    <label class="rotulo text-xs">Situação do Lote</label>
                    <select v-model="filtroForm.situacao" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="abertas">Com Peças Disponíveis</option>
                        <option value="encerradas">Encerradas (Tudo vendido/devolvido)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 pt-5">
                    <button type="submit" class="botao text-xs py-2 px-4">
                        <Icone nome="busca" :tamanho="14" />
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabela -->
        <div class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm">
            <div v-if="consignacoes.data && consignacoes.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data Entrada</th>
                            <th>Consignante</th>
                            <th>Produto / Peça</th>
                            <th>Entregues</th>
                            <th>Vendidas</th>
                            <th>Devolvidas</th>
                            <th>Disponíveis</th>
                            <th>Comissão Loja</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in consignacoes.data" :key="c.id">
                            <td class="text-xs text-texto-suave">{{ c.entregue_em }}</td>
                            <td class="font-semibold text-texto">{{ c.fornecedor?.nome }}</td>
                            <td>
                                <div>
                                    <p class="font-medium text-texto">{{ c.produto?.nome }}</p>
                                    <p v-if="c.variacao" class="text-xs text-texto-suave">
                                        {{ c.variacao?.rotulo }}
                                    </p>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-texto">{{ c.quantidade_entregue }} un.</span>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-emerald-700">{{ c.quantidade_vendida }} un.</span>
                            </td>
                            <td>
                                <span class="text-xs font-medium text-stone-500">{{ c.quantidade_devolvida }} un.</span>
                            </td>
                            <td>
                                <span
                                    class="text-xs font-bold"
                                    :class="c.quantidade_disponivel > 0 ? 'text-marca-escura' : 'text-stone-400'"
                                >
                                    {{ c.quantidade_disponivel }} un.
                                </span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-texto">{{ c.percentual_comissao }}%</span>
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/consignacoes/${c.id}`"
                                    class="text-xs font-semibold text-marca-escura hover:underline"
                                >
                                    Prestar Contas
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhuma consignação encontrada"
                descricao="Cadastre entradas de peças consignadas para comercializar sem custo inicial de estoque."
                icone="consignacoes"
            />
        </div>

        <Paginacao :links="consignacoes.links" />
    </div>
</template>

