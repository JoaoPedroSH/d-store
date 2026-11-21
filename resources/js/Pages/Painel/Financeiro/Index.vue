<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    movimentacoes: {
        type: Object,
        required: true,
    },
    filtros: {
        type: Object,
        default: () => ({}),
    },
    totais: {
        type: Object,
        default: () => ({}),
    },
    resumo: {
        type: Object,
        default: () => ({}),
    },
    tipos: {
        type: Array,
        default: () => [],
    },
});

const filtroForm = reactive({
    tipo: props.filtros.tipo || '',
    inicio: props.filtros.inicio || '',
    fim: props.filtros.fim || '',
});

function aplicarFiltros() {
    router.get('/painel/financeiro', filtroForm, { preserveState: true, replace: true });
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Fluxo Financeiro" />

        <CabecalhoPagina
            olho="Gestão Financeira"
            titulo="Extrato Financeiro & Caixa"
            descricao="Movimentações de caixa, separando faturamento, comissões, repasses a consignantes e compras."
        />

        <!-- Separação Clara das 4 Grandezas Financeiras (Item 8 do briefing) -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CartaoIndicador
                titulo="Faturamento Bruto"
                :valor="moeda(resumo.faturamento)"
                icone="financeiro"
                detalhe="Total arrecadado em vendas"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Comissões da Loja"
                :valor="moeda(resumo.comissoes)"
                icone="repasses"
                detalhe="Ganhos da loja em consignações"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Repasses a Consignantes"
                :valor="moeda(resumo.repasses_pendentes)"
                icone="repasses"
                detalhe="Pendente de repasse aos parceiros"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Lucro Líquido Real"
                :valor="moeda(resumo.lucro)"
                icone="financeiro"
                :detalhe="`Margem média: ${resumo.margem}%`"
                variacao="positivo"
            />
        </div>

        <!-- Balanço de Caixa do Período -->
        <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <h2 class="font-titulos text-xl font-semibold text-texto pb-3 mb-4 border-b border-borda/60">
                Movimentação do Caixa no Período Selecionado
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center">
                <div class="rounded-2xl bg-emerald-50/70 border border-emerald-200 p-4">
                    <span class="text-xs font-bold text-emerald-800 uppercase block">Total de Entradas</span>
                    <span class="font-bold text-2xl text-emerald-700 mt-1 block">+{{ moeda(totais.entradas) }}</span>
                </div>

                <div class="rounded-2xl bg-amber-50/70 border border-amber-200 p-4">
                    <span class="text-xs font-bold text-amber-800 uppercase block">Total de Saídas</span>
                    <span class="font-bold text-2xl text-amber-900 mt-1 block">{{ moeda(totais.saidas) }}</span>
                </div>

                <div class="rounded-2xl bg-[#faf7f2] border border-borda p-4">
                    <span class="text-xs font-bold text-texto-suave uppercase block">Saldo Operacional</span>
                    <span
                        class="font-bold text-2xl mt-1 block"
                        :class="totais.saldo >= 0 ? 'text-emerald-700' : 'text-red-700'"
                    >
                        {{ moeda(totais.saldo) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Filtros do Extrato -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="aplicarFiltros">
                <div>
                    <label class="rotulo text-xs">Tipo de Lançamento</label>
                    <select v-model="filtroForm.tipo" class="campo text-xs py-2">
                        <option value="">Todos os tipos</option>
                        <option v-for="t in tipos" :key="t.tipo" :value="t.tipo">
                            {{ t.tipo }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Data Inicial</label>
                    <input
                        v-model="filtroForm.inicio"
                        type="date"
                        class="campo text-xs py-2"
                    />
                </div>

                <div>
                    <label class="rotulo text-xs">Data Final</label>
                    <input
                        v-model="filtroForm.fim"
                        type="date"
                        class="campo text-xs py-2"
                    />
                </div>

                <div class="flex items-center gap-2 pt-5">
                    <button type="submit" class="botao text-xs py-2 px-4">
                        <Icone nome="busca" :tamanho="14" />
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Extrato em Tabela -->
        <div class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm">
            <div v-if="movimentacoes.data && movimentacoes.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data e Hora</th>
                            <th>Tipo</th>
                            <th>Descrição / Origem</th>
                            <th class="text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in movimentacoes.data" :key="m.id">
                            <td class="text-xs text-texto-suave">{{ m.criado_em }}</td>
                            <td>
                                <span
                                    class="text-xs font-semibold px-2.5 py-0.5 rounded-full"
                                    :class="m.valor >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'"
                                >
                                    {{ m.tipo }}
                                </span>
                            </td>
                            <td class="text-sm font-medium text-texto">{{ m.descricao }}</td>
                            <td class="text-right">
                                <span
                                    class="font-bold text-sm"
                                    :class="m.valor >= 0 ? 'text-emerald-700' : 'text-amber-900'"
                                >
                                    {{ m.valor >= 0 ? '+' : '' }}{{ moeda(m.valor) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhum lançamento encontrado"
                descricao="As movimentações de vendas, pagamentos de compras e repasses aparecem aqui para auditoria."
                icone="financeiro"
            />
        </div>

        <Paginacao :links="movimentacoes.links" />
    </div>
</template>

