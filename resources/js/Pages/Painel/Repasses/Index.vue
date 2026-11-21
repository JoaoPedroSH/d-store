<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    repasses: {
        type: Object,
        required: true,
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
    busca: props.filtros.busca || '',
    status: props.filtros.status || '',
});

function aplicarFiltros() {
    router.get('/painel/repasses', filtroForm, { preserveState: true, replace: true });
}

function pagar(venda) {
    if (confirm(`Confirmar o pagamento do repasse de ${moeda(venda.repasse_consignante)} para "${venda.fornecedor?.nome}"?`)) {
        router.post(`/painel/repasses/${venda.id}/pagar`);
    }
}

function estornar(venda) {
    if (confirm(`Estornar o pagamento do repasse de "${venda.fornecedor?.nome}" para PENDENTE?`)) {
        router.post(`/painel/repasses/${venda.id}/estornar`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Repasses a Consignantes" />

        <CabecalhoPagina
            olho="Financeiro de Consignação"
            titulo="Repasses a Consignantes"
            descricao="Gerencie valores devidos aos parceiros pelas vendas concluídas de peças consignadas."
        />

        <!-- Indicadores -->
        <div class="grid gap-4 sm:grid-cols-3">
            <CartaoIndicador
                titulo="Total a Repassar (Pendente)"
                :valor="moeda(resumo.pendentes_valor)"
                icone="repasses"
                :detalhe="`${numero(resumo.pendentes_quantidade)} venda(s) aguardando acerto`"
                variacao="alerta"
            />
            <CartaoIndicador
                titulo="Repasses Já Realizados"
                :valor="moeda(resumo.pagos_valor)"
                icone="check"
                detalhe="Total quitado aos consignantes"
                variacao="positivo"
            />
        </div>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="aplicarFiltros">
                <div class="flex-1 min-w-[240px]">
                    <label class="rotulo text-xs">Pesquisar Consignante</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Nome do parceiro consignante..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div class="w-48">
                    <label class="rotulo text-xs">Status do Repasse</label>
                    <select v-model="filtroForm.status" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="pendente">Apenas Pendentes</option>
                        <option value="pago">Apenas Pagos</option>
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
            <div v-if="repasses.data && repasses.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data Venda</th>
                            <th>Consignante</th>
                            <th>Peça Vendida</th>
                            <th>Valor Venda</th>
                            <th>Comissão Loja</th>
                            <th>Valor Repasse</th>
                            <th>Status</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in repasses.data" :key="r.id">
                            <td class="text-xs text-texto-suave">{{ r.vendida_em }}</td>
                            <td>
                                <div>
                                    <p class="font-semibold text-texto">{{ r.fornecedor?.nome }}</p>
                                    <div v-if="r.fornecedor?.whatsapp" class="flex items-center gap-1 text-xs text-texto-suave">
                                        {{ r.fornecedor?.whatsapp }}
                                        <a
                                            v-if="linkWhatsApp(r.fornecedor?.whatsapp)"
                                            :href="linkWhatsApp(r.fornecedor?.whatsapp, `Olá ${r.fornecedor?.nome}! Segue comprovante do repasse da venda da peça ${r.produto?.nome}.`)"
                                            target="_blank"
                                            class="text-emerald-700 hover:text-emerald-900 ml-1"
                                            title="WhatsApp"
                                        >
                                            <Icone nome="whatsapp" :tamanho="13" />
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="font-medium text-texto">{{ r.produto?.nome }}</p>
                                <p v-if="r.variacao" class="text-xs text-texto-suave">{{ r.variacao?.rotulo }}</p>
                            </td>
                            <td>
                                <span class="text-xs font-medium text-texto">{{ moeda(r.valor_venda) }}</span>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-emerald-800">
                                    {{ moeda(r.valor_comissao) }} ({{ r.percentual_comissao }}%)
                                </span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-amber-900">
                                    {{ moeda(r.repasse_consignante) }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="etiqueta"
                                    :class="r.status_repasse === 'pago' ? 'etiqueta-verde' : 'etiqueta-amarelo'"
                                >
                                    {{ r.status_repasse_rotulo }}
                                </span>
                                <span v-if="r.repasse_pago_em" class="block text-[10px] text-texto-suave mt-0.5">
                                    em {{ r.repasse_pago_em }}
                                </span>
                            </td>
                            <td class="text-right">
                                <button
                                    v-if="r.status_repasse === 'pendente'"
                                    type="button"
                                    class="botao text-[11px] py-1 px-3"
                                    @click="pagar(r)"
                                >
                                    Marcar Pago
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    class="text-xs text-red-600 hover:underline"
                                    @click="estornar(r)"
                                >
                                    Estornar
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhum repasse encontrado"
                descricao="Quando peças consignadas forem vendidas, os valores a repassar aparecerão listados aqui."
                icone="repasses"
            />
        </div>

        <Paginacao :links="repasses.links" />
    </div>
</template>

