<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    categoria: {
        type: Object,
        default: null,
    },
    categorias_pai: {
        type: Array,
        default: () => [],
    },
});

const isEdicao = computed(() => Boolean(props.categoria?.id));

const form = useForm({
    nome: props.categoria?.nome || '',
    slug: props.categoria?.slug || '',
    descricao: props.categoria?.descricao || '',
    categoria_pai_id: props.categoria?.categoria_pai_id || '',
    ativo: props.categoria?.ativo ?? true,
    ordem: props.categoria?.ordem ?? 0,
    imagem: null,
});

function selecionarImagem(e) {
    form.imagem = e.target.files[0] || null;
}

function submeter() {
    if (isEdicao.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/painel/categorias/${props.categoria.id}`, {
            forceFormData: true,
        });
    } else {
        form.post('/painel/categorias', {
            forceFormData: true,
        });
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? `Editar ${categoria.nome}` : 'Nova Categoria'" />

        <CabecalhoPagina
            olho="Catálogo"
            :titulo="isEdicao ? `Editar Categoria: ${categoria.nome}` : 'Nova Categoria'"
            descricao="Defina o nome, descrição, categoria pai (se for subcategoria) e foto de capa."
        >
            <template #acoes>
                <Link href="/painel/categorias" class="botao botao-contorno">
                    ← Voltar às categorias
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="max-w-2xl cartao painel-bloco">
            <form class="space-y-6" @submit.prevent="submeter">
                <div>
                    <label class="rotulo">Nome da Categoria *</label>
                    <input
                        v-model="form.nome"
                        type="text"
                        required
                        placeholder="Ex: Fitness, Lingerie, Tops..."
                        class="campo"
                        :class="{ 'campo-erro': form.errors.nome }"
                    />
                    <p v-if="form.errors.nome" class="texto-erro">{{ form.errors.nome }}</p>
                </div>

                <div>
                    <label class="rotulo">Categoria Pai (Deixe vazio para categoria principal)</label>
                    <select v-model="form.categoria_pai_id" class="campo">
                        <option value="">Nenhuma (Categoria Principal)</option>
                        <option v-for="pai in categorias_pai" :key="pai.id" :value="pai.id">
                            {{ pai.nome }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="rotulo">Descrição (Opcional)</label>
                    <textarea
                        v-model="form.descricao"
                        rows="3"
                        placeholder="Texto para exibição e apresentação da categoria..."
                        class="campo"
                    />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="rotulo">Ordem de Exibição</label>
                        <input
                            v-model.number="form.ordem"
                            type="number"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Foto de Capa</label>
                        <input
                            type="file"
                            accept="image/*"
                            class="campo-arquivo"
                            @change="selecionarImagem"
                        />
                    </div>
                </div>

                <div v-if="categoria?.imagem_url" class="pt-2">
                    <p class="text-xs font-semibold text-texto-suave mb-2">Imagem Atual:</p>
                    <img :src="categoria.imagem_url" class="h-24 w-24 object-cover rounded-xl border border-borda" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.ativo" type="checkbox" class="size-4 accent-marca-escura" />
                    Categoria ativa
                </label>

                <div class="acoes-formulario">
                    <Link href="/painel/categorias" class="botao botao-contorno">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao botao-primario"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>{{ isEdicao ? 'Salvar Alterações' : 'Salvar Categoria' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

