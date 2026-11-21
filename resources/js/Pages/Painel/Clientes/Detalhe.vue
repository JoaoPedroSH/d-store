<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import CartaoIndicador from '../../../Componentes/CartaoIndicador.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { linkWhatsApp, moeda, numero } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    cliente: {
        type: Object,
        required: true,
    },
    vendas: {
        type: Array,
        default: () => [],
    },
    negociacoes: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="space-y-8">
        <Head :title="`Perfil: ${cliente.nome}`" />

        <CabecalhoPagina
            olho="Perfil do Cliente"
            :titulo="cliente.nome"
            descricao="Histórico de compras, negociações em andamento e preferências do cliente."
        >
            <template #acoes>
                <a
                    v-if="linkWhatsApp(cliente.whatsapp || cliente.telefone)"
                    :href="linkWhatsApp(cliente.whatsapp || cliente.telefone, `Olá ${cliente.nome}! Tudo bem?`)"
                    target="_blank"
                    class="botao bg-emerald-600 hover:bg-emerald-700 text-white"
                >
                    <Icone nome="whatsapp" :tamanho="16" />
                    <span>WhatsApp</span>
                </a>
                <Link :href="`/painel/vendas/criar?cliente_id=${cliente.id}`" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Venda</span>
                </Link>
                <Link :href="`/painel/clientes/${cliente.id}/editar`" class="botao-secundario">
                    <Icone nome="editar" :tamanho="16" />
                    <span>Editar Dados</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <!-- Métricas do Cliente -->
        <div class="grid gap-4 sm:grid-cols-3">
            <CartaoIndicador
                titulo="Total em Compras"
                :valor="moeda(cliente.total_compras)"
                icone="financeiro"
                detalhe="Valor acumulado pago"
                variacao="positivo"
            />
            <CartaoIndicador
                titulo="Pedidos Concluídos"
                :valor="`${numero(cliente.vendas_count)} pedido(s)`"
                icone="vendas"
                :detalhe="cliente.recorrente ? 'Cliente fiel e recorrente' : 'Primeira compra recente'"
                variacao="neutro"
            />
            <CartaoIndicador
                titulo="Ticket Médio"
                :valor="moeda(cliente.vendas_count > 0 ? cliente.total_compras / cliente.vendas_count : 0)"
                icone="financeiro"
                detalhe="Média por pedido"
                variacao="neutro"
            />
        </div>

        <!-- Ficha de Informações Cadastrais e Preferências -->
        <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <h2 class="font-titulos text-xl font-semibold text-texto mb-4 pb-2 border-b border-borda/60">
                Dados e Preferências
            </h2>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 text-sm">
                <div>
                    <span class="text-xs font-bold text-texto-suave uppercase block">WhatsApp / Telefone:</span>
                    <span class="font-medium text-texto">{{ cliente.whatsapp || cliente.telefone || '—' }}</span>
                </div>
                <div>
                    <span class="text-xs font-bold text-texto-suave uppercase block">E-mail:</span>
                    <span class="font-medium text-texto">{{ cliente.email || '—' }}</span>
                </div>
                <div>
                    <span class="text-xs font-bold text-texto-suave uppercase block">Data de Nascimento:</span>
                    <span class="font-medium text-texto">{{ cliente.data_nascimento_formatada || '—' }}</span>
                </div>
                <div>
                    <span class="text-xs font-bold text-texto-suave uppercase block">CPF:</span>
                    <span class="font-medium text-texto">{{ cliente.cpf || '—' }}</span>
                </div>
                <div class="sm:col-span-2">
                    <span class="text-xs font-bold text-texto-suave uppercase block">Endereço de Entrega:</span>
                    <span class="font-medium text-texto">{{ cliente.endereco || '—' }}</span>
                </div>
                <div class="sm:col-span-2 lg:col-span-3 rounded-2xl bg-[#f9f6f0] p-4 border border-borda/60">
                    <span class="text-xs font-bold text-marca-escura uppercase block">Preferências de Peças & Estilo:</span>
                    <p class="mt-1 text-sm text-texto leading-relaxed">
                        {{ cliente.preferencias || 'Nenhuma preferência anotada ainda.' }}
                    </p>
                </div>
                <div v-if="cliente.observacoes" class="sm:col-span-2 lg:col-span-3 text-xs text-texto-suave">
                    <span class="font-bold uppercase block">Observações Internas:</span>
                    <p class="mt-0.5">{{ cliente.observacoes }}</p>
                </div>
            </div>
        </div>

        <!-- Histórico de Vendas Concluídas -->
        <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <h2 class="font-titulos text-xl font-semibold text-texto mb-4 pb-2 border-b border-borda/60">
                Histórico de Vendas Concluídas
            </h2>

            <div v-if="vendas.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Produto</th>
                            <th>Variação</th>
                            <th>Valor Efetivo</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="venda in vendas" :key="venda.id">
                            <td class="text-xs text-texto-suave">{{ venda.vendida_em }}</td>
                            <td class="font-medium text-texto">{{ venda.produto?.nome }}</td>
                            <td class="text-xs text-texto-suave">{{ venda.variacao?.rotulo || 'Padrão' }}</td>
                            <td class="font-bold text-texto">{{ moeda(venda.valor_venda) }}</td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/vendas/${venda.id}`"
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
                descricao="Este cliente ainda não possui compras registradas no sistema."
                icone="vendas"
                class="py-6"
            />
        </div>

        <!-- Negociações e Reservas -->
        <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
            <h2 class="font-titulos text-xl font-semibold text-texto mb-4 pb-2 border-b border-borda/60">
                Negociações e Peças de Interesse
            </h2>

            <div v-if="negociacoes.length > 0" class="overflow-x-auto">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Produto de Interesse</th>
                            <th>Variação</th>
                            <th>Status da Negociação</th>
                            <th class="text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="neg in negociacoes" :key="neg.id">
                            <td class="text-xs text-texto-suave">{{ neg.criado_em }}</td>
                            <td class="font-medium text-texto">{{ neg.produto }}</td>
                            <td class="text-xs text-texto-suave">{{ neg.variacao || '—' }}</td>
                            <td>
                                <span class="etiqueta etiqueta-amarelo">{{ neg.status }}</span>
                            </td>
                            <td class="text-right">
                                <Link
                                    :href="`/painel/negociacoes/${neg.id}/editar`"
                                    class="text-xs font-semibold text-marca-escura hover:underline"
                                >
                                    Acessar
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EstadoVazio
                v-else
                titulo="Nenhuma negociação recente"
                descricao="Nenhum interesse ou reserva ativa registrado para este cliente."
                icone="negociacoes"
                class="py-6"
            />
        </div>
    </div>
</template>

