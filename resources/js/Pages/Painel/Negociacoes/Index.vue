<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import EtiquetaStatus from '../../../Componentes/EtiquetaStatus.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    negociacoes: {
        type: Object,
        required: true,
    },
    filtros: {
        type: Object,
        default: () => ({}),
    },
    status_opcoes: {
        type: Array,
        default: () => [],
    },
    totais: {
        type: Object,
        default: () => ({}),
    },
});

const filtroForm = reactive({
    busca: props.filtros.busca || '',
    status: props.filtros.status || '',
});

function aplicarFiltros() {
    router.get('/painel/negociacoes', filtroForm, { preserveState: true, replace: true });
}

// Modal rápido de alteração de status
const modalAberto = ref(false);
const negociacaoSelecionada = ref(null);
const novoStatus = ref('');
const observacaoStatus = ref('');

function abrirModalStatus(negociacao) {
    negociacaoSelecionada.value = negociacao;
    novoStatus.value = negociacao.status;
    observacaoStatus.value = '';
    modalAberto.value = true;
}

function salvarStatus() {
    if (!negociacaoSelecionada.value) return;

    router.patch(
        `/painel/negociacoes/${negociacaoSelecionada.value.id}/status`,
        {
            status: novoStatus.value,
            observacao: observacaoStatus.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                modalAberto.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Negociações e Reservas" />

        <CabecalhoPagina
            olho="Atendimento & Vendas"
            titulo="Negociações & Reservas"
            descricao="Controle clientes interessados, peças reservadas e transforme conversas do WhatsApp em vendas."
        >
            <template #acoes>
                <Link href="/painel/negociacoes/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Negociação</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Indicadores Rápidos -->
        <div class="grid gap-4 sm:grid-cols-3">
            <CartaoIndicador
                titulo="Negociações Ativas"
                :valor="numero(totais.abertas)"
                icone="negociacoes"
                detalhe="Interessados ou em conversa"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Peças Reservadas"
                :valor="numero(totais.reservadas)"
                icone="produtos"
                detalhe="Separadas aguardando pagamento/retirada"
                variacao="alerta"
            />
            <CartaoIndicador
                titulo="Convertidas no Mês"
                :valor="numero(totais.convertidas_mes)"
                icone="vendas"
                detalhe="Transformadas em vendas com sucesso"
                variacao="positivo"
            />
        </div>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="flex flex-wrap items-center gap-4" @submit.prevent="aplicarFiltros">
                <div class="flex-1 min-w-[240px]">
                    <label class="rotulo text-xs">Pesquisar</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Nome do cliente ou produto..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div class="w-48">
                    <label class="rotulo text-xs">Status</label>
                    <select v-model="filtroForm.status" class="campo text-xs py-2">
                        <option value="">Todos os status</option>
                        <option v-for="op in status_opcoes" :key="op.valor" :value="op.valor">
                            {{ op.rotulo }}
                        </option>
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
            <div v-if="negociacoes.data && negociacoes.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Cliente</th>
                            <th>Peça / Produto</th>
                            <th>Variação</th>
                            <th>Valor Base</th>
                            <th>Status Atual</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="n in negociacoes.data" :key="n.id">
                            <td class="text-xs text-texto-suave">{{ n.criado_em }}</td>
                            <td>
                                <div>
                                    <p class="font-semibold text-texto">{{ n.cliente?.nome || 'Cliente não identificado' }}</p>
                                    <div v-if="n.cliente?.whatsapp || n.cliente?.telefone" class="flex items-center gap-1 text-xs text-texto-suave">
                                        {{ n.cliente?.whatsapp || n.cliente?.telefone }}
                                        <a
                                            v-if="linkWhatsApp(n.cliente?.whatsapp || n.cliente?.telefone)"
                                            :href="linkWhatsApp(n.cliente?.whatsapp || n.cliente?.telefone, `Olá ${n.cliente?.nome}! Sobre sua reserva do ${n.produto?.nome}...`)"
                                            target="_blank"
                                            class="text-emerald-700 hover:text-emerald-900 ml-1"
                                            title="Conversar no WhatsApp"
                                        >
                                            <Icone nome="whatsapp" :tamanho="13" />
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="font-medium text-texto">
                                    {{ n.produto?.nome }}
                                </div>
                            </td>
                            <td>
                                <span class="text-xs text-texto-suave">
                                    {{ n.variacao?.rotulo || 'Padrão' }}
                                </span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-texto">
                                    {{ moeda(n.produto?.preco_venda) }}
                                </span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="cursor-pointer hover:opacity-80 transition"
                                    title="Clique para alterar status"
                                    @click="abrirModalStatus(n)"
                                >
                                    <EtiquetaStatus :cor="n.status_cor" :texto="n.status_rotulo" />
                                </button>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link
                                        v-if="n.status !== 'vendido'"
                                        :href="`/painel/vendas/criar?negociacao_id=${n.id}`"
                                        class="botao text-[11px] py-1 px-2.5"
                                        title="Concluir venda desta negociação"
                                    >
                                        Concluir Venda
                                    </Link>
                                    <Link
                                        :href="`/painel/negociacoes/${n.id}/editar`"
                                        title="Editar negociação e ver histórico"
                                        class="rounded-lg p-1.5 text-texto-suave hover:bg-[#f3ede3] hover:text-marca-escura"
                                    >
                                        <Icone nome="editar" :tamanho="16" />
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhuma negociação encontrada"
                descricao="Registre contatos de clientes interessados e reservas de produtos."
                icone="negociacoes"
            />
        </div>

        <Paginacao :links="negociacoes.links" />

        <!-- Modal de Atualização Rápida de Status -->
        <div
            v-if="modalAberto"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-3xl border border-borda bg-white p-6 shadow-2xl">
                <h3 class="font-titulos text-xl font-semibold text-texto">Alterar Status da Negociação</h3>
                <p class="text-xs text-texto-suave mt-1">
                    {{ negociacaoSelecionada?.produto?.nome }} • {{ negociacaoSelecionada?.cliente?.nome }}
                </p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="rotulo text-xs">Novo Status *</label>
                        <select v-model="novoStatus" class="campo">
                            <option v-for="op in status_opcoes" :key="op.valor" :value="op.valor">
                                {{ op.rotulo }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="rotulo text-xs">Observação sobre a mudança</label>
                        <textarea
                            v-model="observacaoStatus"
                            rows="2"
                            placeholder="Ex: Cliente pediu para segurar até sábado às 14h..."
                            class="campo"
                        />
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t border-borda/60">
                    <button
                        type="button"
                        class="botao-secundario text-xs"
                        @click="modalAberto = false"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="botao text-xs"
                        @click="salvarStatus"
                    >
                        Confirmar Alteração
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

