<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    banners: {
        type: Array,
        default: () => [],
    },
});

function excluir(banner) {
    if (confirm(`Tem certeza que deseja excluir o banner "${banner.titulo}"?`)) {
        router.delete(`/painel/banners/${banner.id}`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Banners da Página Inicial" />

        <CabecalhoPagina
            olho="Personalização"
            titulo="Banners de Destaque"
            descricao="Gerencie as imagens, chamadas e links da vitrine inicial da loja."
        >
            <template #acoes>
                <Link href="/painel/banners/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Novo Banner</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <div v-if="banners.length > 0" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="b in banners"
                :key="b.id"
                class="overflow-hidden rounded-3xl border border-borda bg-superficie shadow-sm flex flex-col justify-between"
            >
                <div class="relative h-44 w-full bg-[#f0eae1] overflow-hidden">
                    <img
                        v-if="b.imagem_url"
                        :src="b.imagem_url"
                        :alt="b.titulo"
                        class="h-full w-full object-cover"
                    />
                    <div v-else class="flex h-full w-full items-center justify-center text-texto-suave">
                        <Icone nome="banners" :tamanho="32" />
                    </div>

                    <span
                        class="absolute top-3 right-3 text-[10px] font-bold px-2 py-0.5 rounded-full"
                        :class="b.ativo ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-700'"
                    >
                        {{ b.ativo ? 'Ativo' : 'Inativo' }}
                    </span>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="font-titulos text-lg font-semibold text-texto">{{ b.titulo }}</h3>
                        <p v-if="b.subtitulo" class="text-xs text-texto-suave mt-1 line-clamp-2">
                            {{ b.subtitulo }}
                        </p>
                        <p v-if="b.link" class="text-[11px] text-marca-escura mt-2 truncate">
                            Link: {{ b.link }}
                        </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-borda/60 flex items-center justify-between text-xs">
                        <span class="text-texto-suave">Ordem: {{ b.ordem }}</span>
                        <div class="flex items-center gap-2">
                            <Link
                                :href="`/painel/banners/${b.id}/editar`"
                                class="text-marca-escura font-semibold hover:underline"
                            >
                                Editar
                            </Link>
                            <button
                                type="button"
                                class="text-red-600 hover:underline"
                                @click="excluir(b)"
                            >
                                Excluir
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <EstadoVazio
            v-else
            titulo="Nenhum banner cadastrado"
            descricao="Crie banners atraentes para a página principal da sua boutique."
            icone="banners"
        >
            <template #acao>
                <Link href="/painel/banners/criar" class="botao text-xs">
                    <Icone nome="mais" :tamanho="14" />
                    <span>Cadastrar Banner</span>
                </Link>
            </template>
        </EstadoVazio>
    </div>
</template>

