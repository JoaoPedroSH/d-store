<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CabecalhoPagina from '../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../Componentes/EstadoVazio.vue';
import Icone from '../../Componentes/Icone.vue';
import PainelLayout from '../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    resumo: {
        type: Object,
        required: true,
    },
    vendas_mensais: {
        type: Array,
        default: () => [],
    },
    ultimas_vendas: {
        type: Array,
        default: () => [],
    },
    negociacoes_abertas: {
        type: Array,
        default: () => [],
    },
    estoque_baixo: {
        type: Array,
        default: () => [],
    },
    totais: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <div class="space-y-8">
        <Head title="Dashboard" />

        <CabecalhoPagina
            olho="Visão Geral"
            titulo="Dashboard Administrativo"
            descricao="Acompanhe o desempenho comercial, estoque e saúde financeira da boutique em tempo real."
        >
            <template #acoes>
                <Link href="/painel/vendas/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Registrar Venda</span>
                </Link>
                <Link href="/painel/produtos/criar" class="botao-secundario">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Novo Produto</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Indicadores Principais de Finanças -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CartaoIndicador
                titulo="Faturamento no Mês"
                :valor="moeda(resumo.faturamento)"
                icone="financeiro"
                :detalhe="`${numero(resumo.total_vendas)} venda(s) realizadas`"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Lucro Líquido Estimado"
                :valor="moeda(resumo.lucro)"
                icone="financeiro"
                :detalhe="`Margem média: ${resumo.margem}%`"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Repasses a Consignantes"
                :valor="moeda(resumo.repasses_pendentes)"
                icone="repasses"
                detalhe="Valores pendentes de acerto"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Contas com Fornecedores"
                :valor="moeda(resumo.contas_pendentes)"
                icone="compras"
                detalhe="Pagamentos pendentes"
                variacao="alerta"
            />
        </section>

        <!-- Indicadores de Estoque & Clientes -->
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CartaoIndicador
                titulo="Investimento em Estoque"
                :valor="moeda(resumo.valor_investido_estoque)"
                icone="produtos"
                :detalhe="`${numero(resumo.produtos_disponiveis)} peças disponíveis`"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Comissões Recebidas"
                :valor="moeda(resumo.comissoes)"
                icone="financeiro"
                detalhe="Ganhos da loja em consignados"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Clientes Cadastrados"
                :valor="numero(resumo.total_clientes)"
                icone="clientes"
                :detalhe="`${numero(resumo.clientes_recorrentes)} cliente(s) recorrentes`"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Negociações Abertas"
                :valor="numero(resumo.negociacoes_em_andamento)"
                icone="negociacoes"
                :detalhe="`${numero(resumo.produtos_reservados)} peça(s) reservada(s)`"
                variacao="neutro"
            />
        </section>

        <!-- Gráfico de Vendas Mensais (Mini gráfico de barras em CSS) -->
        <section class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-borda/60 pb-4">
                <div>
                    <h2 class="font-titulos text-xl font-semibold text-texto">Faturamento dos Últimos Meses</h2>
                    <p class="text-xs text-texto-suave">Histórico recente de vendas concluídas</p>
                </div>
            </div>

            <div class="mt-6 flex items-end justify-between gap-4 h-48 pt-4">
                <div
                    v-for="mes in vendas_mensais"
                    :key="mes.rotulo"
                    class="flex flex-1 flex-col items-center gap-2 h-full justify-end"
                >
                    <span class="text-[11px] font-semibold text-texto-suave truncate">
                        {{ moeda(mes.total) }}
                    </span>
                    <div
                        class="w-full max-w-[48px] rounded-t-xl bg-marca/80 transition-all hover:bg-marca"
                        :style="{
                            height: `${Math.max(12, Math.min(100, (mes.total / (Math.max(...vendas_mensais.map(m => m.total)) || 1)) * 100))}%`
                        }"
                    />
                    <span class="text-xs font-medium text-texto uppercase">{{ mes.rotulo }}</span>
                </div>
            </div>
        </section>

        <!-- Tabelas de Acompanhamento Rápido: Últimas Vendas & Negociações -->
        <div class="grid gap-8 lg:grid-cols-2">
            <!-- Últimas Vendas -->
            <section class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-borda/60 pb-4">
                        <div class="flex items-center gap-2">
                            <Icone nome="vendas" :tamanho="18" class="text-marca-escura" />
                            <h2 class="font-titulos text-lg font-semibold text-texto">Últimas Vendas</h2>
                        </div>
                        <Link href="/painel/vendas" class="text-xs font-semibold text-marca-escura hover:underline">
                            Ver todas →
                        </Link>
                    </div>

                    <div v-if="ultimas_vendas.length > 0" class="divide-y divide-borda/50">
                        <div
                            v-for="venda in ultimas_vendas"
                            :key="venda.id"
                            class="flex items-center justify-between py-3 text-sm"
                        >
                            <div class="min-w-0 pr-4">
                                <p class="font-medium text-texto truncate">{{ venda.produto }}</p>
                                <p class="text-xs text-texto-suave">
                                    {{ venda.cliente || 'Cliente balcão' }} • {{ venda.vendida_em }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-semibold text-texto">{{ moeda(venda.valor_venda) }}</p>
                                <p class="text-[11px] text-emerald-700">Lucro: {{ moeda(venda.lucro) }}</p>
                            </div>
                        </div>
                    </div>
                    <EstadoVazio
                        v-else
                        titulo="Nenhuma venda registrada"
                        descricao="Quando uma venda for concluída, ela aparecerá listada aqui."
                        icone="vendas"
                        class="py-8"
                    />
                </div>
            </section>

            <!-- Negociações em Andamento -->
            <section class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-borda/60 pb-4">
                        <div class="flex items-center gap-2">
                            <Icone nome="negociacoes" :tamanho="18" class="text-marca-escura" />
                            <h2 class="font-titulos text-lg font-semibold text-texto">Negociações em Aberto</h2>
                        </div>
                        <Link href="/painel/negociacoes" class="text-xs font-semibold text-marca-escura hover:underline">
                            Ver todas →
                        </Link>
                    </div>

                    <div v-if="negociacoes_abertas.length > 0" class="divide-y divide-borda/50">
                        <div
                            v-for="neg in negociacoes_abertas"
                            :key="neg.id"
                            class="flex items-center justify-between py-3 text-sm"
                        >
                            <div class="min-w-0 pr-4">
                                <p class="font-medium text-texto truncate">{{ neg.produto }}</p>
                                <p class="text-xs text-texto-suave">
                                    {{ neg.cliente }} • {{ neg.variacao || 'Padrão' }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="etiqueta etiqueta-amarelo">{{ neg.status }}</span>
                            </div>
                        </div>
                    </div>
                    <EstadoVazio
                        v-else
                        titulo="Sem negociações ativas"
                        descricao="Nenhuma conversa ou reserva aberta no momento."
                        icone="negociacoes"
                        class="py-8"
                    />
                </div>
            </section>
        </div>

        <!-- Alerta de Estoque Baixo -->
        <section v-if="estoque_baixo.length > 0" class="rounded-3xl border border-amber-200 bg-amber-50/50 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-amber-200 pb-3">
                <div class="flex items-center gap-2">
                    <Icone nome="produtos" :tamanho="18" class="text-amber-800" />
                    <h2 class="font-titulos text-lg font-semibold text-amber-950">Atenção ao Estoque Baixo</h2>
                </div>
                <Link href="/painel/produtos" class="text-xs font-semibold text-amber-800 hover:underline">
                    Gerenciar produtos →
                </Link>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="item in estoque_baixo"
                    :key="item.id"
                    class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm"
                >
                    <p class="font-semibold text-texto truncate">{{ item.nome }}</p>
                    <p class="text-xs text-texto-suave">{{ item.categoria }}</p>
                    <div class="mt-2 flex items-center justify-between text-xs">
                        <span class="text-amber-800 font-bold">Resta apenas {{ item.estoque }} un.</span>
                        <Link :href="`/painel/produtos/${item.id}/editar`" class="text-marca-escura font-medium hover:underline">
                            Repor estoque
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

