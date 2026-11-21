<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    cliente: {
        type: Object,
        default: null,
    },
});

const isEdicao = computed(() => Boolean(props.cliente?.id));

const form = useForm({
    nome: props.cliente?.nome || '',
    telefone: props.cliente?.telefone || '',
    whatsapp: props.cliente?.whatsapp || '',
    email: props.cliente?.email || '',
    data_nascimento: props.cliente?.data_nascimento || '',
    cpf: props.cliente?.cpf || '',
    endereco: props.cliente?.endereco || '',
    observacoes: props.cliente?.observacoes || '',
    preferencias: props.cliente?.preferencias || '',
    ativo: props.cliente ? Boolean(props.cliente.ativo) : true,
});

function submeter() {
    if (isEdicao.value) {
        form.put(`/painel/clientes/${props.cliente.id}`);
    } else {
        form.post('/painel/clientes');
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? `Editar ${cliente.nome}` : 'Novo Cliente'" />

        <CabecalhoPagina
            olho="Relacionamento"
            :titulo="isEdicao ? `Editar Cliente: ${cliente.nome}` : 'Cadastrar Novo Cliente'"
            descricao="Preencha os dados de contato, WhatsApp e preferências para atendimento exclusivo."
        >
            <template #acoes>
                <Link href="/painel/clientes" class="botao-secundario text-xs">
                    ← Voltar aos clientes
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm max-w-4xl">
            <form class="space-y-6" @submit.prevent="submeter">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="rotulo">Nome Completo *</label>
                        <input
                            v-model="form.nome"
                            type="text"
                            required
                            placeholder="Ex: Maria Clara Fernandes"
                            class="campo"
                            :class="{ 'border-red-500': form.errors.nome }"
                        />
                        <p v-if="form.errors.nome" class="mensagem-erro">{{ form.errors.nome }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Data de Nascimento</label>
                        <input
                            v-model="form.data_nascimento"
                            type="date"
                            class="campo"
                        />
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
                        <label class="rotulo">Telefone Alternativo</label>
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
                            placeholder="cliente@email.com"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">CPF (Opcional)</label>
                        <input
                            v-model="form.cpf"
                            type="text"
                            placeholder="000.000.000-00"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="rotulo">Endereço de Entrega (Rua, nº, bairro, cidade/UF, CEP)</label>
                        <input
                            v-model="form.endereco"
                            type="text"
                            placeholder="Rua das Flores, 123, Apto 45 - São Paulo/SP"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Preferências & Tamanhos (Ex: Tamanho M, gosta de tons nudes, sem bojo)</label>
                        <textarea
                            v-model="form.preferencias"
                            rows="2"
                            placeholder="Anotações para sugestões personalizadas de looks..."
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Observações Internas</label>
                        <textarea
                            v-model="form.observacoes"
                            rows="2"
                            placeholder="Histórico ou particularidades do atendimento..."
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
                            Cliente ativo no sistema
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                    <Link href="/painel/clientes" class="botao-secundario">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao px-6 py-2.5"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>{{ isEdicao ? 'Salvar Alterações' : 'Cadastrar Cliente' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

