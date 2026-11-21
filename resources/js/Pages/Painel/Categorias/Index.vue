<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    categorias: {
        type: Array,
        default: () => [],
    },
});

function excluir(categoria) {
    if (confirm(`Tem certeza que deseja excluir a categoria "${categoria.nome}"?`)) {
        router.delete(`/painel/categorias/${categoria.id}`);
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Categorias" />

        <CabecalhoPagina
            olho="Catálogo"
            titulo="Categorias e Subcategorias"
            descricao="Organize a vitrine da loja: Fitness, Lingerie, Moda Casual, Semijoias e suas ramificações."
        >
            <template #acoes>
                <Link href="/painel/categorias/criar" class="botao">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Categoria</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <div class="space-y-4">
            <div
                v-for="cat in categorias"
                :key="cat.id"
                class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm"
            >
                <!-- Categoria Principal -->
                <div class="flex items-center justify-between pb-4 border-b border-borda/60">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 overflow-hidden rounded-2xl border border-borda bg-[#f0eae1] shrink-0">
                            <img
                                v-if="cat.imagem_url"
                                :src="cat.imagem_url"
                                :alt="cat.nome"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center text-texto-suave">
                                <Icone nome="categorias" :tamanho="20" />
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-titulos text-xl font-semibold text-texto">{{ cat.nome }}</h2>
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#f3ede3] text-texto-suave font-medium">
                                    {{ cat.produtos_count ?? 0 }} produto(s)
                                </span>
                            </div>
                            <p v-if="cat.descricao" class="text-xs text-texto-suave mt-0.5 max-w-xl">
                                {{ cat.descricao }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Link
                            :href="`/painel/categorias/${cat.id}/editar`"
                            title="Editar Categoria"
                            class="rounded-lg p-2 text-texto-suave hover:bg-[#f3ede3] hover:text-marca-escura transition"
                        >
                            <Icone nome="editar" :tamanho="16" />
                        </Link>
                        <button
                            type="button"
                            title="Excluir Categoria"
                            class="rounded-lg p-2 text-texto-suave hover:bg-red-50 hover:text-red-700 transition"
                            @click="excluir(cat)"
                        >
                            <Icone nome="lixo" :tamanho="16" />
                        </button>
                    </div>
                </div>

                <!-- Subcategorias -->
                <div v-if="cat.subcategorias && cat.subcategorias.length > 0" class="mt-4 pl-4 sm:pl-16 space-y-2">
                    <p class="text-[10px] font-bold tracking-[0.2em] text-marca-escura uppercase">
                        Subcategorias:
                    </p>
                    <div class="grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                        <div
                            v-for="sub in cat.subcategorias"
                            :key="sub.id"
                            class="flex items-center justify-between rounded-xl border border-borda/70 bg-[#faf7f2] px-3 py-2 text-xs"
                        >
                            <span class="font-medium text-texto truncate">{{ sub.nome }}</span>
                            <div class="flex items-center gap-1 shrink-0">
                                <span class="text-[10px] text-texto-suave">
                                    {{ sub.produtos_count ?? 0 }} un.
                                </span>
                                <Link
                                    :href="`/painel/categorias/${sub.id}/editar`"
                                    class="p-1 text-texto-suave hover:text-marca-escura"
                                >
                                    <Icone nome="editar" :tamanho="13" />
                                </Link>
                                <button
                                    type="button"
                                    class="p-1 text-texto-suave hover:text-red-700"
                                    @click="excluir(sub)"
                                >
                                    <Icone nome="lixo" :tamanho="13" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <EstadoVazio
                v-if="categorias.length === 0"
                titulo="Nenhuma categoria encontrada"
                descricao="Cadastre as categorias para organizar os produtos da loja."
                icone="categorias"
            />
        </div>
    </div>
</template>

