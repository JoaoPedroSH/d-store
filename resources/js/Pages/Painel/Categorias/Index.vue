<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Paginacao from '../../../Componentes/Paginacao.vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import EstadoVazio from '../../../Componentes/EstadoVazio.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    categorias: {
        type: Object,
        required: true,
    },
    filtros: {
        type: Object,
        required: true,
    },
});

const busca = ref(props.filtros.busca);

function pesquisar() {
    router.get('/painel/categorias', { busca: busca.value.trim() }, { replace: true });
}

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
                <Link href="/painel/categorias/criar" class="botao botao-primario">
                    <Icone nome="mais" :tamanho="16" />
                    <span>Nova Categoria</span>
                </Link>
            </template>
        </CabecalhoPagina>

        <form class="cartao painel-bloco flex flex-wrap items-end gap-3" @submit.prevent="pesquisar">
            <label class="min-w-48 flex-1">
                <span class="rotulo">Buscar categoria</span>
                <input v-model="busca" type="search" class="campo" placeholder="Nome da categoria" />
            </label>
            <Link v-if="filtros.busca" class="botao botao-contorno" href="/painel/categorias">Limpar</Link>
            <button class="botao botao-primario" type="submit">
                <Icone nome="busca" :tamanho="16" />
                Buscar
            </button>
        </form>

        <div v-if="categorias.data.length" class="cartao overflow-x-auto">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Categoria</th>
                        <th>Categoria pai</th>
                        <th>Produtos</th>
                        <th>Situação</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="categoria in categorias.data" :key="categoria.id">
                        <td>
                            <div class="flex items-center gap-3">
                                <img v-if="categoria.imagem_url" :src="categoria.imagem_url" alt="" class="size-12 rounded-xl object-cover" />
                                <div>
                                    <p class="font-semibold">{{ categoria.nome }}</p>
                                    <p v-if="categoria.descricao" class="mt-1 max-w-sm text-xs text-texto-suave">{{ categoria.descricao }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ categoria.pai?.nome ?? '—' }}</td>
                        <td>{{ categoria.produtos_count }}</td>
                        <td>
                            <span class="etiqueta" :class="categoria.ativo ? 'etiqueta-verde' : 'etiqueta-cinza'">
                                {{ categoria.ativo ? 'Ativa' : 'Inativa' }}
                            </span>
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <Link :href="`/painel/categorias/${categoria.id}/editar`" class="botao-icone" :aria-label="`Editar ${categoria.nome}`">
                                    <Icone nome="editar" :tamanho="16" />
                                </Link>
                                <button type="button" class="botao-icone botao-icone-perigo" :aria-label="`Excluir ${categoria.nome}`" @click="excluir(categoria)">
                                    <Icone nome="lixo" :tamanho="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EstadoVazio
            v-else
            titulo="Nenhuma categoria encontrada"
            :descricao="filtros.busca ? 'Tente outro nome ou limpe a busca.' : 'Cadastre uma categoria para organizar os produtos.'"
            icone="categorias"
        />
        <Paginacao :links="categorias.links" />
    </div>
</template>

