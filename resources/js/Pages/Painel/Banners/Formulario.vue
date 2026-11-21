<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    banner: {
        type: Object,
        default: null,
    },
});

const isEdicao = computed(() => Boolean(props.banner?.id));

const form = useForm({
    titulo: props.banner?.titulo || '',
    subtitulo: props.banner?.subtitulo || '',
    link: props.banner?.link || '',
    ordem: props.banner?.ordem ?? 0,
    ativo: props.banner ? Boolean(props.banner.ativo) : true,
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
        })).post(`/painel/banners/${props.banner.id}`, {
            forceFormData: true,
        });
    } else {
        form.post('/painel/banners', {
            forceFormData: true,
        });
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? `Editar ${banner.titulo}` : 'Novo Banner'" />

        <CabecalhoPagina
            olho="Personalização"
            :titulo="isEdicao ? `Editar Banner: ${banner.titulo}` : 'Criar Novo Banner'"
            descricao="Defina o título, chamada, link de destino e foto para a vitrine."
        >
            <template #acoes>
                <Link href="/painel/banners" class="botao-secundario text-xs">
                    ← Voltar aos banners
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="max-w-2xl rounded-3xl border border-borda bg-superficie p-8 shadow-sm">
            <form class="space-y-6" @submit.prevent="submeter">
                <div>
                    <label class="rotulo">Título Principal *</label>
                    <input
                        v-model="form.titulo"
                        type="text"
                        required
                        placeholder="Ex: Nova Coleção Elegance"
                        class="campo"
                        :class="{ 'border-red-500': form.errors.titulo }"
                    />
                    <p v-if="form.errors.titulo" class="mensagem-erro">{{ form.errors.titulo }}</p>
                </div>

                <div>
                    <label class="rotulo">Subtítulo / Chamada</label>
                    <input
                        v-model="form.subtitulo"
                        type="text"
                        placeholder="Ex: Roupas fitness e lingerie com toque acetinado e máximo conforto."
                        class="campo"
                    />
                </div>

                <div>
                    <label class="rotulo">Link de Destino</label>
                    <input
                        v-model="form.link"
                        type="text"
                        placeholder="Ex: /catalogo?categoria=fitness ou link externo"
                        class="campo"
                    />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="rotulo">Ordem</label>
                        <input
                            v-model.number="form.ordem"
                            type="number"
                            class="campo"
                        />
                    </div>

                    <div class="flex items-center pt-6">
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium text-texto">
                            <input
                                v-model="form.ativo"
                                type="checkbox"
                                class="h-4 w-4 rounded border-borda text-marca focus:ring-marca"
                            />
                            Banner ativo na loja
                        </label>
                    </div>
                </div>

                <div>
                    <label class="rotulo">Imagem do Banner {{ isEdicao ? '(opcional se já possui)' : '*' }}</label>
                    <input
                        type="file"
                        accept="image/*"
                        :required="!isEdicao"
                        class="block w-full text-xs text-texto-suave file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-marca file:text-white hover:file:bg-marca-escura cursor-pointer"
                        @change="selecionarImagem"
                    />
                </div>

                <div v-if="banner?.imagem_url" class="pt-2">
                    <p class="text-xs font-semibold text-texto-suave mb-2">Imagem Atual:</p>
                    <img :src="banner.imagem_url" class="h-32 w-full object-cover rounded-2xl border border-borda" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                    <Link href="/painel/banners" class="botao-secundario">
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        class="botao px-6 py-2.5"
                        :disabled="form.processing"
                    >
                        <Icone nome="check" :tamanho="16" />
                        <span>{{ isEdicao ? 'Salvar Alterações' : 'Salvar Banner' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

