<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EtiquetaStatus from '../../../Componentes/EtiquetaStatus.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    negociacao: {
        type: Object,
        default: null,
    },
    produtos: {
        type: Array,
        default: () => [],
    },
    clientes: {
        type: Array,
        default: () => [],
    },
    status_opcoes: {
        type: Array,
        default: () => [],
    },
});

const isEdicao = computed(() => Boolean(props.negociacao?.id));

const form = useForm({
    produto_id: props.negociacao?.produto?.id || '',
    variacao_id: props.negociacao?.variacao?.id || '',
    cliente_id: props.negociacao?.cliente?.id || '',
    status: props.negociacao?.status || 'com_interessados',
    observacoes: props.negociacao?.observacoes || '',
    observacao_mudanca: '',
});

const produtoSelecionado = computed(() => {
    return props.produtos.find((p) => p.id === Number(form.produto_id));
});

watch(
    () => form.produto_id,
    () => {
        if (!isEdicao.value) {
            form.variacao_id = '';
        }
    },
);

function submeter() {
    if (isEdicao.value) {
        form.put(`/painel/negociacoes/${props.negociacao.id}`);
    } else {
        form.post('/painel/negociacoes');
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? 'Editar Negociação' : 'Nova Negociação'" />

        <CabecalhoPagina
            olho="Atendimento & Vendas"
            :titulo="isEdicao ? `Negociação #${negociacao.id}` : 'Registrar Negociação / Reserva'"
            descricao="Vincule um cliente a um produto de interesse, acompanhe o status da conversa e registre o histórico."
        >
            <template #acoes>
                <Link
                    v-if="isEdicao && negociacao.status !== 'vendido'"
                    :href="`/painel/vendas/criar?negociacao_id=${negociacao.id}`"
                    class="botao"
                >
                    <Icone nome="vendas" :tamanho="16" />
                    <span>Concluir Venda</span>
                </Link>
                <Link href="/painel/negociacoes" class="botao-secundario text-xs">
                    ← Voltar às negociações
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-3xl border border-borda bg-superficie p-8 shadow-sm">
                <form class="space-y-6" @submit.prevent="submeter">
                    <div>
                        <label class="rotulo">Cliente Interessado *</label>
                        <select
                            v-model="form.cliente_id"
                            required
                            class="campo"
                            :class="{ 'border-red-500': form.errors.cliente_id }"
                        >
                            <option value="">Selecione o cliente</option>
                            <option v-for="c in clientes" :key="c.id" :value="c.id">
                                {{ c.nome }} ({{ c.whatsapp || c.telefone || 'Sem telefone' }})
                            </option>
                        </select>
                        <p v-if="form.errors.cliente_id" class="mensagem-erro">{{ form.errors.cliente_id }}</p>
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
                                {{ p.nome }} — {{ moeda(p.preco_venda) }} (Estoque: {{ p.estoque }})
                            </option>
                        </select>
                        <p v-if="form.errors.produto_id" class="mensagem-erro">{{ form.errors.produto_id }}</p>
                    </div>

                    <div v-if="produtoSelecionado && produtoSelecionado.variacoes && produtoSelecionado.variacoes.length > 0">
                        <label class="rotulo">Variação (Tamanho / Cor) *</label>
                        <select
                            v-model="form.variacao_id"
                            class="campo"
                            :class="{ 'border-red-500': form.errors.variacao_id }"
                        >
                            <option value="">Selecione a variação</option>
                            <option v-for="v in produtoSelecionado.variacoes" :key="v.id" :value="v.id">
                                {{ v.rotulo }} — Estoque: {{ v.estoque }}
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="rotulo">Status da Negociação *</label>
                            <select v-model="form.status" required class="campo">
                                <option v-for="op in status_opcoes" :key="op.valor" :value="op.valor">
                                    {{ op.rotulo }}
                                </option>
                            </select>
                        </div>

                        <div v-if="isEdicao">
                            <label class="rotulo">Motivo / Observação da Mudança</label>
                            <input
                                v-model="form.observacao_mudanca"
                                type="text"
                                placeholder="Anotação para o histórico..."
                                class="campo"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="rotulo">Observações Gerais da Negociação</label>
                        <textarea
                            v-model="form.observacoes"
                            rows="3"
                            placeholder="Data combinada para pagamento, preferências de envio ou entrega..."
                            class="campo"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                        <Link href="/painel/negociacoes" class="botao-secundario">
                            Cancelar
                        </Link>
                        <button
                            type="submit"
                            class="botao px-6 py-2.5"
                            :disabled="form.processing"
                        >
                            <Icone nome="check" :tamanho="16" />
                            <span>{{ isEdicao ? 'Atualizar Negociação' : 'Salvar Negociação' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Coluna Lateral: Histórico de Alterações de Status -->
            <div class="space-y-6">
                <div v-if="isEdicao && negociacao?.historicos?.length > 0" class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                    <h3 class="font-titulos text-lg font-semibold text-texto mb-4 pb-2 border-b border-borda/60">
                        Linha do Tempo
                    </h3>

                    <div class="space-y-4">
                        <div
                            v-for="h in negociacao.historicos"
                            :key="h.id"
                            class="relative pl-6 pb-4 border-l-2 border-marca/40 last:border-l-0 last:pb-0"
                        >
                            <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-marca" />
                            <p class="text-xs font-semibold text-texto">
                                {{ h.status_anterior_rotulo }} → <span class="text-marca-escura">{{ h.status_novo_rotulo }}</span>
                            </p>
                            <p v-if="h.observacao" class="text-xs text-texto-suave mt-0.5">
                                "{{ h.observacao }}"
                            </p>
                            <p class="text-[10px] text-texto-suave/80 mt-1">
                                {{ h.usuario_nome }} • {{ h.criado_em }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-borda bg-[#faf7f2] p-6 shadow-sm text-xs space-y-2">
                    <p class="font-bold tracking-[0.16em] text-marca-escura uppercase">Dica de Atendimento:</p>
                    <p class="text-texto-suave leading-relaxed">
                        Ao mudar o status para <strong class="text-amber-800">"Reservado"</strong>, a peça fica separada no estoque e a loja exibe o status correspondente para evitar vendas duplicadas.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

