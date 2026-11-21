<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    fornecedores: {
        type: Array,
        default: () => [],
    },
    produtos: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    fornecedor_id: '',
    produto_id: '',
    variacao_id: '',
    descricao: '',
    quantidade: 1,
    custo_unitario: 0,
    despesas_adicionais: 0,
    valor_pago: 0,
    comprada_em: new Date().toISOString().substring(0, 10),
    condicoes_pagamento: '',
    observacoes: '',
});

const produtoSelecionado = computed(() => {
    return props.produtos.find((p) => p.id === Number(form.produto_id));
});

watch(
    () => form.produto_id,
    (novoId) => {
        if (!novoId) return;
        const p = props.produtos.find((prod) => prod.id === Number(novoId));
        if (p && p.preco_custo && !form.custo_unitario) {
            form.custo_unitario = p.preco_custo;
        }
    },
);

const custoTotal = computed(() => {
    const totalItens = Number(form.quantidade || 0) * Number(form.custo_unitario || 0);
    return totalItens + Number(form.despesas_adicionais || 0);
});

const valorPendente = computed(() => {
    return Math.max(0, custoTotal.value - Number(form.valor_pago || 0));
});

function submeter() {
    form.post('/painel/compras');
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Registrar Compra de Fornecedor" />

        <CabecalhoPagina
            olho="Estoque Próprio"
            titulo="Nova Compra de Fornecedor"
            descricao="Adicione novas peças ao estoque próprio e controle contas a pagar."
        >
            <template #acoes>
                <Link href="/painel/compras" class="botao-secundario text-xs">
                    ← Voltar às compras
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm max-w-4xl">
            <form class="space-y-6" @submit.prevent="submeter">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="rotulo">Fornecedor *</label>
                        <select
                            v-model="form.fornecedor_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.fornecedor_id }"
                        >
                            <option value="">Selecione o fornecedor</option>
                            <option v-for="f in fornecedores" :key="f.id" :value="f.id">
                                {{ f.nome_fantasia || f.nome }}
                            </option>
                        </select>
                        <p v-if="form.errors.fornecedor_id" class="mensagem-erro">{{ form.errors.fornecedor_id }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Vincular a Produto do Catálogo</label>
                        <select v-model="form.produto_id" class="campo">
                            <option value="">Sem produto vinculado (ou cadastrar depois)</option>
                            <option v-for="p in produtos" :key="p.id" :value="p.id">
                                {{ p.nome }} ({{ p.sku || 'Sem SKU' }})
                            </option>
                        </select>
                    </div>

                    <div v-if="produtoSelecionado?.variacoes?.length > 0">
                        <label class="rotulo">Variação Específica (Opcional)</label>
                        <select v-model="form.variacao_id" class="campo">
                            <option value="">Todas / Estoque geral</option>
                            <option v-for="v in produtoSelecionado.variacoes" :key="v.id" :value="v.id">
                                {{ v.rotulo }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Descrição / Lote *</label>
                        <input
                            v-model="form.descricao"
                            type="text"
                            required
                            placeholder="Ex: Lote de 20 tops fitness coleção outono..."
                            class="campo"
                            :class="{ 'border-red-500': form.errors.descricao }"
                        />
                        <p v-if="form.errors.descricao" class="mensagem-erro">{{ form.errors.descricao }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Quantidade Adquirida *</label>
                        <input
                            v-model.number="form.quantidade"
                            type="number"
                            min="1"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Custo Unitário (R$) *</label>
                        <input
                            v-model.number="form.custo_unitario"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Frete / Despesas Extras (R$)</label>
                        <input
                            v-model.number="form.despesas_adicionais"
                            type="number"
                            step="0.01"
                            min="0"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Valor Já Pago (R$)</label>
                        <input
                            v-model.number="form.valor_pago"
                            type="number"
                            step="0.01"
                            min="0"
                            placeholder="0,00 se a prazo"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Data da Compra *</label>
                        <input
                            v-model="form.comprada_em"
                            type="date"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Condições de Pagamento</label>
                        <input
                            v-model="form.condicoes_pagamento"
                            type="text"
                            placeholder="Ex: 30/60 dias, Boleto, Pix..."
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Observações Internas</label>
                        <textarea
                            v-model="form.observacoes"
                            rows="2"
                            placeholder="Anotações de nota fiscal, prazos de entrega..."
                            class="campo"
                        />
                    </div>
                </div>

                <!-- Painel de Fechamento -->
                <div class="rounded-2xl border border-borda/60 bg-[#fbf9f5] p-5">
                    <div class="flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <span class="text-xs text-texto-suave block">Total da Compra:</span>
                            <span class="font-bold text-lg text-texto">{{ moeda(custoTotal) }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-texto-suave block">Valor Pago Inicial:</span>
                            <span class="font-bold text-emerald-700">{{ moeda(form.valor_pago) }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-texto-suave block">Saldo a Pagar (Contas a Pagar):</span>
                            <span
                                class="font-bold text-lg"
                                :class="valorPendente > 0 ? 'text-red-700' : 'text-emerald-700'"
                            >
                                {{ moeda(valorPendente) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                    <Link href="/painel/compras" class="botao-secundario">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao px-8 py-2.5"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>Salvar Compra</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

