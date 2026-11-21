<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    venda: {
        type: Object,
        required: true,
    },
    movimentacoes: {
        type: Array,
        default: () => [],
    },
});

function marcarRepassePago() {
    if (confirm('Deseja registrar o repasse desta venda ao consignante como PAGO?')) {
        router.post(`/painel/repasses/${props.venda.id}/pagar`);
    }
}

function estornarRepasse() {
    if (confirm('Deseja estornar o pagamento do repasse para PENDENTE?')) {
        router.post(`/painel/repasses/${props.venda.id}/estornar`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="`Venda #${venda.id}`" />

        <CabecalhoPagina
            olho="Auditoria de Venda"
            :titulo="`Venda #${venda.id} — ${venda.produto?.nome}`"
            descricao="Detalhamento financeiro, margem, comissões, repasses e movimentações de caixa."
        >
            <template #acoes>
                <Link href="/painel/vendas" class="botao-secundario text-xs">
                    ← Voltar às vendas
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Ficha de Detalhes da Venda -->
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-3xl border border-borda bg-superficie p-8 shadow-sm space-y-6">
                <div>
                    <h2 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60">
                        Dados da Operação
                    </h2>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Peça:</span>
                            <span class="font-semibold text-texto">{{ venda.produto?.nome }}</span>
                            <span v-if="venda.variacao" class="text-xs text-texto-suave block">
                                Variação: {{ venda.variacao?.rotulo }}
                            </span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Cliente:</span>
                            <span class="font-semibold text-texto">{{ venda.cliente?.nome || 'Venda Balcão' }}</span>
                            <span v-if="venda.cliente?.whatsapp || venda.cliente?.telefone" class="text-xs text-texto-suave block">
                                {{ venda.cliente?.whatsapp || venda.cliente?.telefone }}
                            </span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Tipo de Estoque:</span>
                            <span
                                class="inline-block mt-0.5 text-xs font-semibold px-2.5 py-0.5 rounded-full"
                                :class="venda.tipo_aquisicao === 'proprio' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800'"
                            >
                                {{ venda.tipo_aquisicao_rotulo }}
                            </span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Fornecedor / Consignante:</span>
                            <span class="font-semibold text-texto">{{ venda.fornecedor?.nome || '—' }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Data e Hora da Venda:</span>
                            <span class="font-medium text-texto">{{ venda.vendida_em }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Pagamento / Obs:</span>
                            <span class="font-medium text-texto">{{ venda.observacoes_pagamento || '—' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Detalhamento de Valores e Comissões -->
                <div class="border-t border-borda/60 pt-6">
                    <h3 class="font-titulos text-lg font-semibold text-texto mb-4">
                        Composição Financeira
                    </h3>

                    <div class="rounded-2xl border border-borda/70 bg-[#faf7f2] p-5 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-texto-suave">Preço Original:</span>
                            <span class="font-medium text-texto">{{ moeda(venda.preco_venda) }}</span>
                        </div>

                        <div v-if="venda.desconto > 0" class="flex justify-between text-red-600">
                            <span>Desconto Concedido:</span>
                            <span>-{{ moeda(venda.desconto) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-base border-t border-borda/60 pt-2 text-texto">
                            <span>Valor Efetivo da Venda:</span>
                            <span>{{ moeda(venda.valor_venda) }}</span>
                        </div>

                        <template v-if="venda.tipo_aquisicao === 'consignado'">
                            <div class="flex justify-between text-xs pt-2 border-t border-borda/50 text-emerald-800">
                                <span>Comissão da Loja ({{ venda.percentual_comissao }}%):</span>
                                <span class="font-bold">{{ moeda(venda.valor_comissao) }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-amber-900">
                                <span>Valor a Repassar ao Consignante:</span>
                                <span class="font-bold">{{ moeda(venda.repasse_consignante) }}</span>
                            </div>
                        </template>

                        <template v-else>
                            <div class="flex justify-between text-xs pt-2 border-t border-borda/50 text-texto-suave">
                                <span>Custo de Aquisição da Peça:</span>
                                <span>{{ moeda(venda.preco_custo) }}</span>
                            </div>
                        </template>

                        <div v-if="venda.despesas_adicionais > 0" class="flex justify-between text-xs text-stone-500">
                            <span>Despesas Extras Deduzidas:</span>
                            <span>-{{ moeda(venda.despesas_adicionais) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-lg border-t-2 border-borda pt-2 text-emerald-700">
                            <span>Lucro Líquido Apurado:</span>
                            <span>{{ moeda(venda.lucro) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna Lateral: Status do Repasse & Movimentações -->
            <div class="space-y-6">
                <!-- Painel de Repasse (apenas se consignado) -->
                <div
                    v-if="venda.tipo_aquisicao === 'consignado'"
                    class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm space-y-4"
                >
                    <h3 class="font-titulos text-lg font-semibold text-texto border-b border-borda/60 pb-2">
                        Situação do Repasse
                    </h3>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-texto-suave">Status Atual:</span>
                            <span
                                class="etiqueta"
                                :class="venda.status_repasse === 'pago' ? 'etiqueta-verde' : 'etiqueta-amarelo'"
                            >
                                {{ venda.status_repasse_rotulo }}
                            </span>
                        </div>

                        <div v-if="venda.repasse_pago_em" class="text-xs text-texto-suave">
                            Pago em: <strong class="text-texto">{{ venda.repasse_pago_em }}</strong>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            v-if="venda.status_repasse === 'pendente'"
                            type="button"
                            class="botao w-full justify-center text-xs py-2.5"
                            @click="marcarRepassePago"
                        >
                            <Icone nome="check" :tamanho="14" />
                            <span>Confirmar Repasse Realizado</span>
                        </button>
                        <button
                            v-else
                            type="button"
                            class="botao-secundario w-full justify-center text-xs py-2 text-red-700 border-red-300 hover:bg-red-50"
                            @click="estornarRepasse"
                        >
                            Estornar para Pendente
                        </button>
                    </div>
                </div>

                <!-- Movimentações de Caixa Geradas -->
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm space-y-4">
                    <h3 class="font-titulos text-lg font-semibold text-texto border-b border-borda/60 pb-2">
                        Lançamentos no Caixa
                    </h3>

                    <div v-if="movimentacoes.length > 0" class="space-y-3">
                        <div
                            v-for="mov in movimentacoes"
                            :key="mov.id"
                            class="rounded-xl border border-borda/70 bg-[#faf7f2] p-3 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-texto">{{ mov.descricao }}</span>
                                <span
                                    class="font-bold"
                                    :class="mov.tipo.startsWith('entrada') ? 'text-emerald-700' : 'text-amber-800'"
                                >
                                    {{ mov.tipo.startsWith('entrada') ? '+' : '-' }}{{ moeda(mov.valor) }}
                                </span>
                            </div>
                            <span class="text-[10px] text-texto-suave block mt-1">{{ mov.criado_em }}</span>
                        </div>
                    </div>
                    <p v-else class="text-xs text-texto-suave">Nenhuma movimentação de caixa vinculada.</p>
                </div>
            </div>
        </div>
    </div>
</template>

