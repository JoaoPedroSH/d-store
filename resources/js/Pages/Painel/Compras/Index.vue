<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    compras: {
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
    busca: props.filtros.busca || '',
    status: props.filtros.status || '',
    fornecedor_id: props.filtros.fornecedor_id || '',
    inicio: props.filtros.inicio || '',
    fim: props.filtros.fim || '',
});

function aplicarFiltros() {
    router.get('/painel/compras', filtroForm, { preserveState: true, replace: true });
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Compras de Fornecedores" />

        <CabecalhoPagina
            olho="Estoque Próprio"
            titulo="Compras de Fornecedores"
            descricao="Registre compras de lotes de peças, custos de aquisição e contas a pagar aos fornecedores."
        >
            <template #acoes>
                <Link href="/painel/compras/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Compra</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Indicadores -->
        <div class="grid gap-4 sm:grid-cols-3">
            <CartaoIndicador
                titulo="Total de Compras"
                :valor="numero(resumo.total)"
                icone="compras"
                detalhe="Pedidos de reposição"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Valor Total Comprado"
                :valor="moeda(resumo.valor_total)"
                icone="financeiro"
                detalhe="Investimento em estoque"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Contas a Pagar"
                :valor="moeda(resumo.pendente)"
                icone="compras"
                detalhe="Valores pendentes com fornecedores"
                variacao="alerta"
            />
        </div>

        <!-- Filtros -->
        <div class="rounded-3xl border border-borda bg-superficie p-5 shadow-sm">
            <form class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="aplicarFiltros">
                <div>
                    <label class="rotulo text-xs">Pesquisar</label>
                    <input
                        v-model="filtroForm.busca"
                        type="text"
                        placeholder="Descrição ou fornecedor..."
                        class="campo text-xs py-2"
                    />
                </div>

                <div>
                    <label class="rotulo text-xs">Fornecedor</label>
                    <select v-model="filtroForm.fornecedor_id" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option v-for="f in fornecedores" :key="f.id" :value="f.id">
                            {{ f.nome_fantasia || f.nome }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="rotulo text-xs">Status do Pagamento</label>
                    <select v-model="filtroForm.status" class="campo text-xs py-2">
                        <option value="">Todos</option>
                        <option value="pendente">Totalmente Pendente</option>
                        <option value="parcial">Parcialmente Pago</option>
                        <option value="pago">Quitado / Pago</option>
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
            <div v-if="compras.data && compras.data.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Fornecedor</th>
                            <th>Produto / Descrição</th>
                            <th>Qtd</th>
                            <th>Total Compra</th>
                            <th>Valor Pago</th>
                            <th>Pendente</th>
                            <th>Status</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in compras.data" :key="c.id">
                            <td class="text-xs text-texto-suave">{{ c.comprada_em }}</td>
                            <td class="font-semibold text-texto">{{ c.fornecedor?.nome }}</td>
                            <td>
                                <div>
                                    <p class="font-medium text-texto">{{ c.produto?.nome || c.descricao }}</p>
                                    <p v-if="c.variacao" class="text-xs text-texto-suave">
                                        {{ c.variacao?.rotulo }}
                                    </p>
                                </div>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-texto">{{ numero(c.quantidade) }} un.</span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-texto">{{ moeda(c.custo_total) }}</span>
                            </td>
                            <td>
                                <span class="text-xs font-semibold text-emerald-700">{{ moeda(c.valor_pago) }}</span>
                            </td>
                            <td>
                                <span class="text-xs font-bold text-red-700">{{ moeda(c.valor_pendente) }}</span>
                            </td>
                            <td>
                                <span
                                    class="etiqueta"
                                    :class="{
                                        'etiqueta-verde': c.status === 'pago',
                                        'etiqueta-amarelo': c.status === 'parcial',
                                        'etiqueta-vermelho': c.status === 'pendente',
                                    }"
                                >
                                    {{ c.status_rotulo }}
                                </span>
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/compras/${c.id}`"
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
                titulo="Nenhuma compra registrada"
                descricao="Registre a entrada de peças compradas de fornecedores para abastecer seu estoque."
                icone="compras"
            />
        </div>

        <Paginacao :links="compras.links" />
    </div>
</template>

