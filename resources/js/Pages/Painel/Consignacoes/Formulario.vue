<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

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
    quantidade_entregue: 1,
    preco_venda_acordado: 0,
    percentual_comissao: 30,
    entregue_em: new Date().toISOString().substring(0, 10),
    data_limite_devolucao: '',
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
        if (p) {
            if (p.preco_venda && !form.preco_venda_acordado) {
                form.preco_venda_acordado = p.preco_venda;
            }
            if (p.percentual_comissao) {
                form.percentual_comissao = p.percentual_comissao;
            }
        }
    },
);

watch(
    () => form.fornecedor_id,
    (novoId) => {
        if (!novoId) return;
        const f = props.fornecedores.find((forn) => forn.id === Number(novoId));
        if (f && f.percentual_comissao && !form.percentual_comissao) {
            form.percentual_comissao = f.percentual_comissao;
        }
    },
);

function submeter() {
    form.post('/painel/consignacoes');
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Registrar Entrada de Consignação" />

        <CabecalhoPagina
            olho="Consignações"
            titulo="Nova Entrada em Consignação"
            descricao="Registre o recebimento de peças de consignantes para comercialização na boutique."
        >
            <template #acoes>
                <Link href="/painel/consignacoes" class="botao-secundario text-xs">
                    ← Voltar às consignações
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm max-w-4xl">
            <form class="space-y-6" @submit.prevent="submeter">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="rotulo">Consignante (Parceiro) *</label>
                        <select
                            v-model="form.fornecedor_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.fornecedor_id }"
                        >
                            <option value="">Selecione o parceiro</option>
                            <option v-for="f in fornecedores" :key="f.id" :value="f.id">
                                {{ f.nome_fantasia || f.nome }}
                            </option>
                        </select>
                        <p v-if="form.errors.fornecedor_id" class="mensagem-erro">{{ form.errors.fornecedor_id }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Peça / Produto *</label>
                        <select
                            v-model="form.produto_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.produto_id }"
                        >
                            <option value="">Selecione o produto</option>
                            <option v-for="p in produtos" :key="p.id" :value="p.id">
                                {{ p.nome }} ({{ p.sku || 'Sem SKU' }})
                            </option>
                        </select>
                        <p v-if="form.errors.produto_id" class="mensagem-erro">{{ form.errors.produto_id }}</p>
                    </div>

                    <div v-if="produtoSelecionado?.variacoes?.length > 0">
                        <label class="rotulo">Variação (Tamanho / Cor)</label>
                        <select v-model="form.variacao_id" class="campo">
                            <option value="">Geral / Sem variação</option>
                            <option v-for="v in produtoSelecionado.variacoes" :key="v.id" :value="v.id">
                                {{ v.rotulo }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="rotulo">Quantidade Recebida *</label>
                        <input
                            v-model.number="form.quantidade_entregue"
                            type="number"
                            min="1"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Preço de Venda Acordado (R$) *</label>
                        <input
                            v-model.number="form.preco_venda_acordado"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Comissão da Loja (%) *</label>
                        <input
                            v-model.number="form.percentual_comissao"
                            type="number"
                            step="0.1"
                            min="0"
                            max="100"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Data de Recebimento *</label>
                        <input
                            v-model="form.entregue_em"
                            type="date"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Data Limite para Devolução (Opcional)</label>
                        <input
                            v-model="form.data_limite_devolucao"
                            type="date"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Observações / Acordo do Lote</label>
                        <textarea
                            v-model="form.observacoes"
                            rows="2"
                            placeholder="Anotações de condições de devolução, conservação das peças..."
                            class="campo"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                    <Link href="/painel/consignacoes" class="botao-secundario">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao px-8 py-2.5"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>Registrar Consignação</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

