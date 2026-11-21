<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    consignacao: {
        type: Object,
        required: true,
    },
    vendas: {
        type: Array,
        default: () => [],
    },
});

const modalDevolucaoAberto = ref(false);

const formDevolucao = useForm({
    quantidade: props.consignacao.quantidade_disponivel > 0 ? props.consignacao.quantidade_disponivel : 1,
    motivo: '',
});

function registrarDevolucao() {
    formDevolucao.post(`/painel/consignacoes/${props.consignacao.id}/devolucao`, {
        preserveScroll: true,
        onSuccess: () => {
            modalDevolucaoAberto.value = false;
        },
    });
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="`Consignação #${consignacao.id}`" />

        <CabecalhoPagina
            olho="Prestação de Contas"
            :titulo="`Consignação #${consignacao.id} — ${consignacao.fornecedor?.nome}`"
            descricao="Prestação de contas do lote consignado, controle de vendas realizadas e devoluções."
        >
            <template #acoes>
                <a
                    v-if="linkWhatsApp(consignacao.fornecedor?.whatsapp)"
                    :href="linkWhatsApp(consignacao.fornecedor?.whatsapp, `Olá ${consignacao.fornecedor?.nome}! Segue o balanço das suas peças consignadas na Demari Store.`)"
                    target="_blank"
                    class="botao bg-emerald-600 hover:bg-emerald-700 text-white"
                >
                    <Icone nome="whatsapp" :tamanho="16" />
                    <span>WhatsApp</span>
                </a>
                <button
                    v-if="consignacao.quantidade_disponivel > 0"
                    type="button"
                    class="botao-secundario text-xs"
                    @click="modalDevolucaoAberto = true"
                >
                    Devolver Peças
                </button>
                <Link href="/painel/consignacoes" class="botao-secundario text-xs">
                    ← Voltar às consignações
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Detalhes do Acordo -->
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-3xl border border-borda bg-superficie p-8 shadow-sm space-y-6">
                <div>
                    <h2 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60">
                        Termos do Lote Consignado
                    </h2>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Consignante:</span>
                            <span class="font-semibold text-texto">{{ consignacao.fornecedor?.nome }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Produto:</span>
                            <span class="font-semibold text-texto">{{ consignacao.produto?.nome }}</span>
                            <span v-if="consignacao.variacao" class="text-xs text-texto-suave block">
                                Variação: {{ consignacao.variacao?.rotulo }}
                            </span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Preço de Venda Acordado:</span>
                            <span class="font-bold text-texto">{{ moeda(consignacao.preco_venda_acordado) }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Comissão da Loja:</span>
                            <span class="font-bold text-marca-escura">{{ consignacao.percentual_comissao }}%</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Data de Entrega:</span>
                            <span class="font-medium text-texto">{{ consignacao.entregue_em }}</span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-texto-suave uppercase block">Limite para Devolução:</span>
                            <span class="font-medium text-texto">{{ consignacao.data_limite_devolucao || 'Indeterminado' }}</span>
                        </div>

                        <div v-if="consignacao.observacoes" class="sm:col-span-2">
                            <span class="text-xs font-bold text-texto-suave uppercase block">Observações do Acordo:</span>
                            <p class="font-medium text-texto text-xs">{{ consignacao.observacoes }}</p>
                        </div>
                    </div>
                </div>

                <!-- Balanço de Quantidades -->
                <div class="border-t border-borda/60 pt-6">
                    <h3 class="font-titulos text-lg font-semibold text-texto mb-4">
                        Balanço Físico do Lote
                    </h3>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="rounded-2xl border border-borda bg-[#faf7f2] p-4 text-center">
                            <span class="text-xs text-texto-suave uppercase font-bold block">Entregues:</span>
                            <span class="font-bold text-2xl text-texto">{{ numero(consignacao.quantidade_entregue) }}</span>
                        </div>

                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 text-center">
                            <span class="text-xs text-emerald-800 uppercase font-bold block">Vendidas:</span>
                            <span class="font-bold text-2xl text-emerald-700">{{ numero(consignacao.quantidade_vendida) }}</span>
                        </div>

                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4 text-center">
                            <span class="text-xs text-stone-600 uppercase font-bold block">Devolvidas:</span>
                            <span class="font-bold text-2xl text-stone-700">{{ numero(consignacao.quantidade_devolvida) }}</span>
                        </div>

                        <div class="rounded-2xl border border-marca/40 bg-marca/10 p-4 text-center">
                            <span class="text-xs text-marca-escura uppercase font-bold block">Disponíveis:</span>
                            <span class="font-bold text-2xl text-marca-escura">{{ numero(consignacao.quantidade_disponivel) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna Lateral: Resumo Financeiro & Vendas do Lote -->
            <div class="space-y-6">
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm space-y-4">
                    <h3 class="font-titulos text-lg font-semibold text-texto border-b border-borda/60 pb-2">
                        Prestação de Contas
                    </h3>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-texto-suave">Total Faturado no Lote:</span>
                            <span class="font-bold text-texto">
                                {{ moeda(vendas.reduce((acc, v) => acc + Number(v.valor_venda), 0)) }}
                            </span>
                        </div>

                        <div class="flex justify-between text-xs text-emerald-800 pt-2 border-t border-borda/50">
                            <span>Comissão Total da Loja:</span>
                            <span class="font-bold">
                                {{ moeda(vendas.reduce((acc, v) => acc + Number(v.valor_comissao), 0)) }}
                            </span>
                        </div>

                        <div class="flex justify-between text-xs text-amber-900">
                            <span>Total Devido ao Consignante:</span>
                            <span class="font-bold">
                                {{ moeda(vendas.reduce((acc, v) => acc + Number(v.repasse_consignante), 0)) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Peças Vendidas deste Lote -->
        <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <h3 class="font-titulos text-xl font-semibold text-texto mb-4 pb-2 border-b border-borda/60">
                Peças Vendidas deste Lote
            </h3>

            <div v-if="vendas.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Valor de Venda</th>
                            <th>Comissão Loja</th>
                            <th>Repasse ao Parceiro</th>
                            <th>Status do Repasse</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="v in vendas" :key="v.id">
                            <td class="text-xs text-texto-suave">{{ v.vendida_em }}</td>
                            <td class="font-medium text-texto">{{ v.cliente?.nome || 'Cliente Balcão' }}</td>
                            <td class="font-bold text-texto">{{ moeda(v.valor_venda) }}</td>
                            <td class="text-emerald-700 font-semibold">{{ moeda(v.valor_comissao) }}</td>
                            <td class="text-amber-900 font-bold">{{ moeda(v.repasse_consignante) }}</td>
                            <td>
                                <span
                                    class="etiqueta"
                                    :class="v.status_repasse === 'pago' ? 'etiqueta-verde' : 'etiqueta-amarelo'"
                                >
                                    {{ v.status_repasse_rotulo }}
                                </span>
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/vendas/${v.id}`"
                                    class="text-xs font-semibold text-marca-escura hover:underline"
                                >
                                    Ver Venda
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhuma venda concluída deste lote"
                descricao="As vendas associadas a esta remessa aparecerão listadas aqui para prestação de contas."
                icone="vendas"
                class="py-6"
            />
        </div>

        <!-- Modal de Devolução -->
        <div
            v-if="modalDevolucaoAberto"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-3xl border border-borda bg-white p-6 shadow-2xl">
                <h3 class="font-titulos text-xl font-semibold text-texto">Devolver Peças ao Consignante</h3>
                <p class="text-xs text-texto-suave mt-1">
                    {{ consignacao.produto?.nome }} • Restam {{ consignacao.quantidade_disponivel }} un. em loja
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="registrarDevolucao">
                    <div>
                        <label class="rotulo text-xs">Quantidade a Devolver *</label>
                        <input
                            v-model.number="formDevolucao.quantidade"
                            type="number"
                            min="1"
                            :max="consignacao.quantidade_disponivel"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo text-xs">Motivo da Devolução</label>
                        <input
                            v-model="formDevolucao.motivo"
                            type="text"
                            placeholder="Ex: Fim do prazo acordado, troca de coleção..."
                            class="campo"
                        />
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-borda/60">
                        <button
                            type="button"
                            class="botao-secundario text-xs"
                            @click="modalDevolucaoAberto = false"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="botao text-xs"
                            :disabled="formDevolucao.processing"
                        >
                            Confirmar Devolução
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

