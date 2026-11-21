<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    filtros: {
        type: Object,
        default: () => ({}),
    },
    resumo: {
        type: Object,
        required: true,
    },
    vendas_mensais: {
        type: Array,
        default: () => [],
    },
    produtos: {
        type: Array,
        default: () => [],
    },
    clientes: {
        type: Array,
        default: () => [],
    },
    fornecedores: {
        type: Array,
        default: () => [],
    },
});

const filtroForm = reactive({
    inicio: props.filtros.inicio || '',
    fim: props.filtros.fim || '',
});

function filtrar() {
    router.get('/painel/relatorios', filtroForm, { preserveState: true, replace: true });
}
</script>

<template>
    <div class="space-y-8">
        <Head title="Relatórios Comerciais" />

        <CabecalhoPagina
            olho="Inteligência de Vendas"
            titulo="Relatórios de Desempenho"
            descricao="Relatórios consolidados por período, peças mais vendidas, melhores clientes e consignantes."
        >
            <template #acoes>
                <a
                    :href="`/painel/relatorios/exportar?inicio=${filtroForm.inicio}&fim=${filtroForm.fim}`"
                    class="botao-secundario text-xs"
                    target="_blank"
                >
                    <Icone nome="financeiro" :tamanho="16" />
                    <span>Exportar Vendas (.CSV)</span>
                </a>
            </template>
        </CabecalhoPagina>

        <!-- Filtro por Período -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="filtrar">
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
                        <span>Filtrar Período</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Indicadores do Período -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CartaoIndicador
                titulo="Faturamento"
                :valor="moeda(resumo.faturamento)"
                icone="financeiro"
                :detalhe="`${numero(resumo.total_vendas)} pedidos faturados`"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Ticket Médio"
                :valor="moeda(resumo.ticket_medio)"
                icone="vendas"
                detalhe="Valor médio por venda"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Comissões Retidas"
                :valor="moeda(resumo.comissoes)"
                icone="repasses"
                detalhe="Receita de consignação"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Lucro Líquido"
                :valor="moeda(resumo.lucro)"
                icone="financeiro"
                :detalhe="`Margem média: ${resumo.margem}%`"
                variacao="positivo"
            />
        </div>

        <!-- Tabelas de Desempenho Segmentado -->
        <div class="grid gap-8 lg:grid-cols-3">
            <!-- Top Peças / Produtos -->
            <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                <h3 class="font-titulos text-lg font-semibold text-texto pb-3 mb-4 border-b border-borda/60">
                    Peças Mais Vendidas
                </h3>

                <div v-if="produtos.length > 0" class="divide-y divide-borda/50">
                    <div
                        v-for="p in produtos"
                        :key="p.nome"
                        class="py-3 flex items-center justify-between text-xs"
                    >
                        <div class="min-w-0 pr-2">
                            <p class="font-semibold text-texto truncate">{{ p.nome }}</p>
                            <p class="text-[11px] text-texto-suave">{{ numero(p.quantidade) }} unidade(s)</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-bold text-texto block">{{ moeda(p.total) }}</span>
                            <span class="text-[10px] text-emerald-700">Lucro: {{ moeda(p.lucro) }}</span>
                        </div>
                    </div>
                </div>
                <EstadoVazio
                    v-else
                    titulo="Sem dados"
                    descricao="Nenhuma peça vendida no período."
                    icone="produtos"
                    class="py-4"
                />
            </div>

            <!-- Melhores Clientes -->
            <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                <h3 class="font-titulos text-lg font-semibold text-texto pb-3 mb-4 border-b border-borda/60">
                    Clientes com Maior Volume
                </h3>

                <div v-if="clientes.length > 0" class="divide-y divide-borda/50">
                    <div
                        v-for="c in clientes"
                        :key="c.nome"
                        class="py-3 flex items-center justify-between text-xs"
                    >
                        <div class="min-w-0 pr-2">
                            <p class="font-semibold text-texto truncate">{{ c.nome }}</p>
                            <p class="text-[11px] text-texto-suave">{{ numero(c.quantidade) }} pedido(s)</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-bold text-texto block">{{ moeda(c.total) }}</span>
                            <span class="text-[10px] text-emerald-700">Lucro: {{ moeda(c.lucro) }}</span>
                        </div>
                    </div>
                </div>
                <EstadoVazio
                    v-else
                    titulo="Sem dados"
                    descricao="Nenhum cliente com compra identificada."
                    icone="clientes"
                    class="py-4"
                />
            </div>

            <!-- Desempenho por Fornecedor / Consignante -->
            <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                <h3 class="font-titulos text-lg font-semibold text-texto pb-3 mb-4 border-b border-borda/60">
                    Por Fornecedor / Consignante
                </h3>

                <div v-if="fornecedores.length > 0" class="divide-y divide-borda/50">
                    <div
                        v-for="f in fornecedores"
                        :key="f.nome"
                        class="py-3 flex items-center justify-between text-xs"
                    >
                        <div class="min-w-0 pr-2">
                            <p class="font-semibold text-texto truncate">{{ f.nome }}</p>
                            <p class="text-[11px] text-texto-suave">{{ numero(f.quantidade) }} peça(s)</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-bold text-texto block">{{ moeda(f.total) }}</span>
                            <span class="text-[10px] text-emerald-700">Lucro: {{ moeda(f.lucro) }}</span>
                        </div>
                    </div>
                </div>
                <EstadoVazio
                    v-else
                    titulo="Sem dados"
                    descricao="Nenhum parceiro movimentado no período."
                    icone="fornecedores"
                    class="py-4"
                />
            </div>
        </div>
    </div>
</template>

