<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    fornecedor: {
        type: Object,
        default: null,
    },
});

const isEdicao = computed(() => Boolean(props.fornecedor?.id));

const form = useForm({
    nome: props.fornecedor?.nome || '',
    nome_fantasia: props.fornecedor?.nome_fantasia || '',
    tipo: props.fornecedor?.tipo || 'fornecedor',
    cpf_cnpj: props.fornecedor?.cpf_cnpj || '',
    telefone: props.fornecedor?.telefone || '',
    whatsapp: props.fornecedor?.whatsapp || '',
    email: props.fornecedor?.email || '',
    endereco: props.fornecedor?.endereco || '',
    percentual_comissao: props.fornecedor?.percentual_comissao ?? null,
    observacoes: props.fornecedor?.observacoes || '',
    ativo: props.fornecedor ? Boolean(props.fornecedor.ativo) : true,
});

function submeter() {
    if (isEdicao.value) {
        form.put(`/painel/fornecedores/${props.fornecedor.id}`);
    } else {
        form.post('/painel/fornecedores');
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? `Editar ${fornecedor.nome}` : 'Novo Parceiro'" />

        <CabecalhoPagina
            olho="Parcerias"
            :titulo="isEdicao ? `Editar Parceiro: ${fornecedor.nome}` : 'Cadastrar Fornecedor / Consignante'"
            descricao="Defina os dados da empresa/pessoa, canal de comunicação e percentual de comissão se for consignante."
        >
            <template #acoes>
                <Link href="/painel/fornecedores" class="botao-secundario text-xs">
                    ← Voltar aos parceiros
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm max-w-4xl">
            <form class="space-y-6" @submit.prevent="submeter">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="rotulo">Razão Social / Nome Completo *</label>
                        <input
                            v-model="form.nome"
                            type="text"
                            required
                            placeholder="Ex: Confecções Luxo LTDA ou Ana Maria Joias"
                            class="campo"
                            :class="{ 'border-red-500': form.errors.nome }"
                        />
                        <p v-if="form.errors.nome" class="mensagem-erro">{{ form.errors.nome }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Nome Fantasia (Opcional)</label>
                        <input
                            v-model="form.nome_fantasia"
                            type="text"
                            placeholder="Nome comercial conhecido"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Tipo de Relacionamento *</label>
                        <select v-model="form.tipo" required class="campo">
                            <option value="fornecedor">Fornecedor (Estoque Próprio)</option>
                            <option value="consignante">Consignante (Venda Consignada)</option>
                            <option value="ambos">Ambos (Fornecedor e Consignante)</option>
                        </select>
                    </div>

                    <div>
                        <label class="rotulo">CPF ou CNPJ</label>
                        <input
                            v-model="form.cpf_cnpj"
                            type="text"
                            placeholder="00.000.000/0000-00"
                            class="campo"
                        />
                    </div>

                    <div v-if="form.tipo === 'consignante' || form.tipo === 'ambos'">
                        <label class="rotulo">Comissão Padrão da Loja (%)</label>
                        <input
                            v-model.number="form.percentual_comissao"
                            type="number"
                            step="0.1"
                            min="0"
                            max="100"
                            placeholder="Ex: 30 (30% para a loja)"
                            class="campo"
                        />
                        <p class="text-[11px] text-texto-suave mt-1">Preenchido automaticamente ao cadastrar produtos desta consignante.</p>
                    </div>

                    <div>
                        <label class="rotulo">WhatsApp</label>
                        <input
                            v-model="form.whatsapp"
                            type="text"
                            placeholder="(11) 98765-4321"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Telefone</label>
                        <input
                            v-model="form.telefone"
                            type="text"
                            placeholder="(11) 3456-7890"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">E-mail</label>
                        <input
                            v-model="form.email"
                            type="email"
                            placeholder="contato@fornecedor.com.br"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Endereço Comercial / Retirada</label>
                        <input
                            v-model="form.endereco"
                            type="text"
                            placeholder="Rua, número, bairro, cidade - UF, CEP"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Observações / Acordos Comerciais</label>
                        <textarea
                            v-model="form.observacoes"
                            rows="3"
                            placeholder="Condições de acerto, prazos de devolução, dados bancários para repasses..."
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 flex items-center pt-2">
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium text-texto">
                            <input
                                v-model="form.ativo"
                                type="checkbox"
                                class="h-4 w-4 rounded border-borda text-marca focus:ring-marca"
                            />
                            Parceiro ativo
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                    <Link href="/painel/fornecedores" class="botao-secundario">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao px-6 py-2.5"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>{{ isEdicao ? 'Salvar Alterações' : 'Cadastrar Parceiro' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

