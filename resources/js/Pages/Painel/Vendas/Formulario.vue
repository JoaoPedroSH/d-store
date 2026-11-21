<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    produtos: {
        type: Array,
        default: () => [],
    },
    clientes: {
        type: Array,
        default: () => [],
    },
    negociacao_pre_selecionada: {
        type: Object,
        default: null,
    },
});

const form = useForm({
    negociacao_id: props.negociacao_pre_selecionada?.id || null,
    produto_id: props.negociacao_pre_selecionada?.produto_id || '',
    variacao_id: props.negociacao_pre_selecionada?.variacao_id || '',
    cliente_id: props.negociacao_pre_selecionada?.cliente_id || '',
    consignacao_id: null,
    preco_venda: props.negociacao_pre_selecionada?.preco_venda ?? 0,
    desconto: props.negociacao_pre_selecionada?.desconto ?? 0,
    despesas_adicionais: 0,
    percentual_comissao: null,
    vendida_em: new Date().toISOString().substring(0, 10),
    observacoes_pagamento: '',
});

const produtoSelecionado = computed(() => {
    return props.produtos.find((p) => p.id === Number(form.produto_id));
});

// Atualiza valores padrão ao selecionar o produto
watch(
    () => form.produto_id,
    (novoId) => {
        if (!novoId) return;
        const prod = props.produtos.find((p) => p.id === Number(novoId));
        if (prod) {
            if (!props.negociacao_pre_selecionada) {
                form.preco_venda = prod.preco_venda;
                form.percentual_comissao = prod.percentual_comissao;
                form.variacao_id = '';
            }
        }
    },
    { immediate: true },
);

// Simulação em tempo real
const simulacao = computed(() => {
    const pVenda = Number(form.preco_venda || 0);
    const desc = Number(form.desconto || 0);
    const desp = Number(form.despesas_adicionais || 0);
    const valorEfetivo = Math.max(0, pVenda - desc);

    if (!produtoSelecionado.value) {
        return { valorEfetivo, lucro: 0, comissao: 0, repasse: 0 };
    }

    if (produtoSelecionado.value.tipo_aquisicao === 'proprio') {
        const custo = Number(produtoSelecionado.value.preco_custo || 0);
        const lucro = valorEfetivo - custo - desp;
        return {
            tipo: 'proprio',
            valorEfetivo,
            custo,
            lucro,
            comissao: 0,
            repasse: 0,
        };
    } else {
        const pctComissao = Number(form.percentual_comissao ?? produtoSelecionado.value.percentual_comissao ?? 0);
        const comissao = (valorEfetivo * pctComissao) / 100;
        const repasse = valorEfetivo - comissao;
        const lucro = comissao - desp;
        return {
            tipo: 'consignado',
            valorEfetivo,
            comissao,
            repasse,
            lucro,
        };
    }
});

function submeter() {
    form.post('/painel/vendas');
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Registrar Venda" />

        <CabecalhoPagina
            olho="Operação Comercial"
            titulo="Registrar Conclusão de Venda"
            descricao="Finalize uma venda efetuada pelo WhatsApp ou balcão, dando baixa automática no estoque."
        >
            <template #acoes>
                <Link href="/painel/vendas" class="botao-secundario text-xs">
                    ← Voltar às vendas
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-3xl border border-borda bg-superficie p-8 shadow-sm">
                <form class="space-y-6" @submit.prevent="submeter">
                    <div v-if="negociacao_pre_selecionada" class="rounded-2xl border border-marca/40 bg-[#f9f6f0] p-4 text-xs">
                        <span class="font-bold text-marca-escura uppercase block">Vinculada à Negociação:</span>
                        <p class="mt-0.5 text-texto">
                            Negociação #{{ negociacao_pre_selecionada.id }} — {{ negociacao_pre_selecionada.cliente_nome }} • {{ negociacao_pre_selecionada.produto_nome }}
                        </p>
                    </div>

                    <!-- Produto -->
                    <div>
                        <label class="rotulo">Peça / Produto Vendido *</label>
                        <select
                            v-model="form.produto_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.produto_id }"
                        >
                            <option value="">Selecione o produto</option>
                            <option v-for="p in produtos" :key="p.id" :value="p.id">
                                {{ p.nome }} — {{ moeda(p.preco_venda) }} [{{ p.tipo_aquisicao_rotulo }}] (Estoque: {{ p.estoque }})
                            </option>
                        </select>
                        <p v-if="form.errors.produto_id" class="mensagem-erro">{{ form.errors.produto_id }}</p>
                    </div>

                    <!-- Variação (se houver) -->
                    <div v-if="produtoSelecionado && produtoSelecionado.variacoes && produtoSelecionado.variacoes.length > 0">
                        <label class="rotulo">Variação Vendida (Tamanho / Cor) *</label>
                        <select
                            v-model="form.variacao_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.variacao_id }"
                        >
                            <option value="">Selecione a variação</option>
                            <option v-for="v in produtoSelecionado.variacoes" :key="v.id" :value="v.id">
                                {{ v.rotulo }} — Restam {{ v.estoque }} un.
                            </option>
                        </select>
                        <p v-if="form.errors.variacao_id" class="mensagem-erro">{{ form.errors.variacao_id }}</p>
                    </div>

                    <!-- Lote de Consignação (se produto for consignado e houver múltiplos lotes) -->
                    <div v-if="produtoSelecionado?.tipo_aquisicao === 'consignado' && produtoSelecionado?.consignacoes?.length > 1">
                        <label class="rotulo">Lote de Consignação (Opcional)</label>
                        <select v-model="form.consignacao_id" class="campo">
                            <option :value="null">Automático (Lote mais antigo)</option>
                            <option v-for="cons in produtoSelecionado.consignacoes" :key="cons.id" :value="cons.id">
                                {{ cons.rotulo }}
                            </option>
                        </select>
                    </div>

                    <!-- Cliente -->
                    <div>
                        <label class="rotulo">Cliente Comprador</label>
                        <select v-model="form.cliente_id" class="campo">
                            <option :value="null">Venda Balcão / Não identificado</option>
                            <option v-for="c in clientes" :key="c.id" :value="c.id">
                                {{ c.nome }} ({{ c.telefone || 'Sem telefone' }})
                            </option>
                        </select>
                        <p class="text-[11px] text-texto-suave mt-1">
                            Vincule ao cliente para alimentar o histórico de compras e estatísticas de fidelidade.
                        </p>
                    </div>

                    <!-- Valores da Venda -->
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 border-t border-borda/60 pt-4">
                        <div>
                            <label class="rotulo">Preço de Tabela (R$) *</label>
                            <input
                                v-model.number="form.preco_venda"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                class="campo"
                            />
                        </div>

                        <div>
                            <label class="rotulo">Desconto Concedido (R$)</label>
                            <input
                                v-model.number="form.desconto"
                                type="number"
                                step="0.01"
                                min="0"
                                class="campo"
                            />
                        </div>

                        <div>
                            <label class="rotulo">Despesas Extras (R$)</label>
                            <input
                                v-model.number="form.despesas_adicionais"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Frete, taxa cartão..."
                                class="campo"
                            />
                        </div>

                        <div v-if="produtoSelecionado?.tipo_aquisicao === 'consignado'">
                            <label class="rotulo">Comissão da Loja (%)</label>
                            <input
                                v-model.number="form.percentual_comissao"
                                type="number"
                                step="0.1"
                                min="0"
                                max="100"
                                class="campo"
                            />
                        </div>

                        <div>
                            <label class="rotulo">Data da Venda *</label>
                            <input
                                v-model="form.vendida_em"
                                type="date"
                                required
                                class="campo"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="rotulo">Forma de Pagamento / Observações</label>
                        <input
                            v-model="form.observacoes_pagamento"
                            type="text"
                            placeholder="Ex: Pix à vista, Cartão 3x, Transferência..."
                            class="campo"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                        <Link href="/painel/vendas" class="botao-secundario">
                            Cancelar
                        </Link>
                        <button
                            type="submit"
                            class="botao px-8 py-3 tracking-[0.16em]"
                            :disabled="form.processing"
                        >
                            <Icone nome="check" :tamanho="16" />
                            <span>Concluir e Baixar Estoque</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Resumo Financeiro da Venda -->
            <div class="space-y-6">
                <div class="rounded-3xl border border-borda bg-[#fcfaf7] p-6 shadow-sm space-y-4">
                    <h3 class="font-titulos text-xl font-semibold text-texto border-b border-borda/60 pb-3">
                        Fechamento da Venda
                    </h3>

                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-texto-suave">Valor Efetivo Cobrado:</span>
                            <span class="font-bold text-lg text-texto">{{ moeda(simulacao.valorEfetivo) }}</span>
                        </div>

                        <template v-if="simulacao.tipo === 'consignado'">
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-borda/50">
                                <span class="text-texto-suave">Comissão da Boutique:</span>
                                <span class="font-semibold text-emerald-800">{{ moeda(simulacao.comissao) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-texto-suave">Repasse ao Consignante:</span>
                                <span class="font-semibold text-amber-900">{{ moeda(simulacao.repasse) }}</span>
                            </div>
                        </template>

                        <template v-else-if="simulacao.tipo === 'proprio'">
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-borda/50">
                                <span class="text-texto-suave">Custo de Aquisição:</span>
                                <span class="font-semibold text-texto-suave">{{ moeda(simulacao.custo) }}</span>
                            </div>
                        </template>

                        <div class="flex items-center justify-between pt-3 border-t border-borda/60 text-base">
                            <span class="font-semibold text-texto">Lucro Líquido:</span>
                            <span class="font-bold text-emerald-700">{{ moeda(simulacao.lucro) }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 space-y-1">
                    <p class="font-bold">Aviso de Baixa:</p>
                    <p>Ao registrar esta venda, a unidade é subtraída automaticamente do estoque do produto ou da variação selecionada.</p>
                </div>
            </div>
        </div>
    </div>
</template>

