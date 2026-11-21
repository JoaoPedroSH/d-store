<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import EtiquetaStatus from '../../../Componentes/EtiquetaStatus.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    vendas: {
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
    tipo_aquisicao: props.filtros.tipo_aquisicao || '',
    status_repasse: props.filtros.status_repasse || '',
    inicio: props.filtros.inicio || '',
    fim: props.filtros.fim || '',
});

function aplicarFiltros() {
    router.get('/painel/vendas', filtroForm, { preserveState: true, replace: true });
}

function limparFiltros() {
    filtroForm.busca = '';
    filtroForm.tipo_aquisicao = '';
    filtroForm.status_repasse = '';
    filtroForm.inicio = '';
    filtroForm.fim = '';
    aplicarFiltros();
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Vendas Realizadas" />

        <CabecalhoPagina
            olho="Operação Comercial"
            titulo="Vendas Realizadas"
            descricao="Histórico de vendas concluídas, controle de comissões, repasses e apuração de lucro."
        >
            <template #acoes>
                <Link href="/painel/vendas/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Venda</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Indicadores -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CartaoIndicador
                titulo="Vendas no Período"
                :valor="numero(resumo.total)"
                icone="vendas"
                detalhe="Pedidos faturados"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Faturamento Bruto"
                :valor="moeda(resumo.faturamento)"
                icone="financeiro"
                detalhe="Total pago pelos clientes"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Comissões Retidas"
                :valor="moeda(resumo.comissoes)"
                icone="repasses"
                detalhe="Ganhos da loja em consignações"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Lucro Líquido"
                :valor="moeda(resumo.lucro)"
                icone="financeiro"
                detalhe="Descontados custos e despesas"
                variacao="positivo"
            />
        </div>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="aplicarFiltros">
                <div>
                    <label class="rotulo text-xs">Pesquisar</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Cliente ou produto..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div>
                    <label class="rotulo text-xs">Tipo de Estoque</label>
                    <select v-model="filtroForm.tipo_aquisicao" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="proprio">Estoque Próprio</option>
                        <option value="consignado">Consignado</option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Repasse Consignante</label>
                    <select v-model="filtroForm.status_repasse" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="pendente">Pendente de Repasse</option>
                        <option value="pago">Repasse Pago</option>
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

                <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-borda/50">
                    <button type="button" class="botao-secundario text-xs py-1.5 px-3" @click="limparFiltros">
                        Limpar
                    </button>
                    <button type="submit" class="botao text-xs py-1.5 px-4">
                        <Icone nome="busca" :tamanho="14" />
                        <span>Filtrar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabela -->
        <div class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm">
            <div v-if="vendas.data && vendas.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Produto</th>
                            <th>Cliente</th>
                            <th>Tipo</th>
                            <th>Valor Venda</th>
                            <th>Repasse / Custo</th>
                            <th>Lucro</th>
                            <th>Repasse</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="v in vendas.data" :key="v.id">
                            <td class="text-xs text-texto-suave">{{ v.vendida_em }}</td>
                            <td>
                                <div>
                                    <p class="font-medium text-texto">{{ v.produto?.nome }}</p>
                                    <p v-if="v.variacao" class="text-xs text-texto-suave">
                                        {{ v.variacao?.rotulo }}
                                    </p>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-texto">
                                    {{ v.cliente?.nome || 'Cliente Balcão' }}
                                </span>
                            </td>
                            <td>
                                <span
                                    class="text-xs font-medium"
                                    :class="v.tipo_aquisicao === 'proprio' ? 'text-blue-700' : 'text-purple-700'"
                                >
                                    {{ v.tipo_aquisicao_rotulo }}
                                </span>
                            </td>
                            <td>
                                <div class="text-xs">
                                    <span class="font-bold text-texto">{{ moeda(v.valor_venda) }}</span>
                                    <span v-if="v.desconto > 0" class="text-red-600 block">
                                        -{{ moeda(v.desconto) }} desc.
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="text-xs text-texto-suave">
                                    <span v-if="v.tipo_aquisicao === 'consignado'">
                                        Repasse: <strong class="text-amber-900">{{ moeda(v.repasse_consignante) }}</strong>
                                    </span>
                                    <span v-else>
                                        Custo: {{ moeda(v.preco_custo) }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-emerald-700">
                                    {{ moeda(v.lucro) }}
                                </span>
                            </td>
                            <td>
                                <span
                                    v-if="v.tipo_aquisicao === 'consignado'"
                                    class="etiqueta"
                                    :class="v.status_repasse === 'pago' ? 'etiqueta-verde' : 'etiqueta-amarelo'"
                                >
                                    {{ v.status_repasse_rotulo }}
                                </span>
                                <span v-else class="text-xs text-texto-suave">—</span>
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/vendas/${v.id}`"
                                    class="text-xs font-semibold text-marca-escura hover:underline"
                                >
                                    Ver Detalhes
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhuma venda encontrada"
                descricao="Registre uma nova venda para movimentar o faturamento e dar baixa no estoque."
                icone="vendas"
            />
        </div>

        <Paginacao :links="vendas.links" />
    </div>
</template>

