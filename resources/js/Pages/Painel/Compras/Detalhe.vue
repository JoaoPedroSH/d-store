<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    compra: {
        type: Object,
        required: true,
    },
});

const formPagamento = useForm({
    valor: props.compra.valor_pendente > 0 ? props.compra.valor_pendente : 0,
    observacoes: '',
});

const modalPagamentoAberto = ref(false);

function registrarPagamento() {
    formPagamento.post(`/painel/compras/${props.compra.id}/pagamento`, {
        preserveScroll: true,
        onSuccess: () => {
            modalPagamentoAberto.value = false;
        },
    });
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="`Compra #${compra.id}`" />

        <CabecalhoPagina
            olho="Auditoria de Compra"
            :titulo="`Compra #${compra.id} — ${compra.fornecedor?.nome}`"
            descricao="Detalhamento do lote adquirido, pagamentos realizados e saldo devedor."
        >
            <template #acoes>
                <button
                    v-if="compra.valor_pendente > 0"
                    type="button"
                    class="botao"
                    @click="modalPagamentoAberto = true"
                >
                    <Icone nome="mais" :tamanho="16" />
                    <span>Lançar Pagamento</span>
                </button>
                <Link href="/painel/compras" class="botao-secundario text-xs">
                    ← Voltar às compras
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-3xl border border-borda bg-superficie p-8 shadow-sm space-y-6">
                <div>
                    <h2 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60">
                        Dados do Lote e Fornecedor
                    </h2>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Fornecedor:</span>
                            <span class="font-semibold text-texto">{{ compra.fornecedor?.nome }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Produto Vinculado:</span>
                            <span class="font-medium text-texto">{{ compra.produto?.nome || '—' }}</span>
                            <span v-if="compra.variacao" class="text-xs text-texto-suave block">
                                Variação: {{ compra.variacao?.rotulo }}
                            </span>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="text-xs font-bold text-texto-suave uppercase block">Descrição da Compra:</span>
                            <p class="font-medium text-texto">{{ compra.descricao }}</p>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Data da Compra:</span>
                            <span class="font-medium text-texto">{{ compra.comprada_em }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Quantidade de Peças:</span>
                            <span class="font-bold text-texto">{{ numero(compra.quantidade) }} unidades</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Condições de Pagamento:</span>
                            <span class="font-medium text-texto">{{ compra.condicoes_pagamento || '—' }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Observações:</span>
                            <span class="font-medium text-texto">{{ compra.observacoes || '—' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Detalhamento de Valores -->
                <div class="border-t border-borda/60 pt-6">
                    <h3 class="font-titulos text-lg font-semibold text-texto mb-4">
                        Valores e Quitação
                    </h3>

                    <div class="rounded-2xl border border-borda/70 bg-[#faf7f2] p-5 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-texto-suave">Custo Unitário:</span>
                            <span class="font-medium text-texto">{{ moeda(compra.custo_unitario) }}</span>
                        </div>

                        <div v-if="compra.despesas_adicionais > 0" class="flex justify-between">
                            <span class="text-texto-suave">Frete / Despesas Extras:</span>
                            <span class="font-medium text-texto">{{ moeda(compra.despesas_adicionais) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-base border-t border-borda/60 pt-2 text-texto">
                            <span>Total Geral da Compra:</span>
                            <span>{{ moeda(compra.custo_total) }}</span>
                        </div>

                        <div class="flex justify-between text-xs pt-2 border-t border-borda/50 text-emerald-800">
                            <span>Total Pago até o Momento:</span>
                            <span class="font-bold">{{ moeda(compra.valor_pago) }}</span>
                        </div>

                        <div class="flex justify-between font-bold text-base border-t border-borda pt-2">
                            <span>Saldo Devedor / A Pagar:</span>
                            <span :class="compra.valor_pendente > 0 ? 'text-red-700' : 'text-emerald-700'">
                                {{ moeda(compra.valor_pendente) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna Lateral: Status & Lançamentos -->
            <div class="space-y-6">
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm space-y-4">
                    <h3 class="font-titulos text-lg font-semibold text-texto border-b border-borda/60 pb-2">
                        Situação da Conta
                    </h3>

                    <div class="flex items-center justify-between">
                        <span class="text-xs text-texto-suave">Status do Pagamento:</span>
                        <span
                            class="etiqueta"
                            :class="{
                                'etiqueta-verde': compra.status === 'pago',
                                'etiqueta-amarelo': compra.status === 'parcial',
                                'etiqueta-vermelho': compra.status === 'pendente',
                            }"
                        >
                            {{ compra.status_rotulo }}
                        </span>
                    </div>

                    <button
                        v-if="compra.valor_pendente > 0"
                        type="button"
                        class="botao w-full justify-center text-xs py-2.5"
                        @click="modalPagamentoAberto = true"
                    >
                        Registrar Pagamento
                    </button>
                </div>

                <!-- Histórico de Movimentações -->
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm space-y-4">
                    <h3 class="font-titulos text-lg font-semibold text-texto border-b border-borda/60 pb-2">
                        Saídas do Caixa Registradas
                    </h3>

                    <div v-if="compra.movimentacoes && compra.movimentacoes.length > 0" class="space-y-3">
                        <div
                            v-for="mov in compra.movimentacoes"
                            :key="mov.id"
                            class="rounded-xl border border-borda/70 bg-[#faf7f2] p-3 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-texto">{{ mov.descricao }}</span>
                                <span class="font-bold text-amber-800">-{{ moeda(mov.valor) }}</span>
                            </div>
                            <span class="text-[10px] text-texto-suave block mt-1">{{ mov.criado_em }}</span>
                        </div>
                    </div>
                    <p v-else class="text-xs text-texto-suave">Nenhum pagamento registrado no caixa ainda.</p>
                </div>
            </div>
        </div>

        <!-- Modal de Pagamento -->
        <div
            v-if="modalPagamentoAberto"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-3xl border border-borda bg-white p-6 shadow-2xl">
                <h3 class="font-titulos text-xl font-semibold text-texto">Lançar Pagamento a Fornecedor</h3>
                <p class="text-xs text-texto-suave mt-1">
                    {{ compra.fornecedor?.nome }} • Saldo pendente: {{ moeda(compra.valor_pendente) }}
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="registrarPagamento">
                    <div>
                        <label class="rotulo text-xs">Valor do Pagamento (R$) *</label>
                        <input
                            v-model.number="formPagamento.valor"
                            type="number"
                            step="0.01"
                            min="0.01"
                            :max="compra.valor_pendente"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo text-xs">Observações / Comprovante</label>
                        <input
                            v-model="formPagamento.observacoes"
                            type="text"
                            placeholder="Ex: Pix banco Inter, TED, etc."
                            class="campo"
                        />
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-borda/60">
                        <button
                            type="button"
                            class="botao-secundario text-xs"
                            @click="modalPagamentoAberto = false"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="botao text-xs"
                            :disabled="formPagamento.processing"
                        >
                            Confirmar Pagamento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

