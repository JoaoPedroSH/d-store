<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref } from 'vue';
import CartaoProduto from '../../Componentes/CartaoProduto.vue';
import EtiquetaStatus from '../../Componentes/EtiquetaStatus.vue';
import Icone from '../../Componentes/Icone.vue';
import LojaLayout from '../../Layouts/LojaLayout.vue';
import PrecoProduto from '../../Componentes/PrecoProduto.vue';
import { provadorAtivo } from '../../utilitarios/funcionalidades';

defineOptions({ layout: LojaLayout });

const ProvadorVirtual = provadorAtivo
    ? defineAsyncComponent(() => import('../../Componentes/ProvadorVirtual.vue'))
    : null;

const props = defineProps({
    produto: {
        type: Object,
        required: true,
    },
    relacionados: {
        type: Array,
        default: () => [],
    },
});

const imagemSelecionada = ref(props.produto.imagem_url || props.produto.imagens?.[0]?.url);
const variacaoSelecionadaId = ref(
    props.produto.variacoes?.find((v) => v.disponivel)?.id ?? props.produto.variacoes?.[0]?.id ?? null,
);

const variacaoAtual = computed(() => {
    if (!props.produto.variacoes?.length) {
        return null;
    }

    return (
        props.produto.variacoes.find((v) => v.id === variacaoSelecionadaId.value) ||
        props.produto.variacoes[0]
    );
});

const statusExibicao = computed(() => {
    if (variacaoAtual.value) {
        return {
            rotulo: variacaoAtual.value.status_rotulo,
            cor: variacaoAtual.value.status === 'disponivel' ? 'verde' : 'amarelo',
            disponivel: variacaoAtual.value.disponivel,
        };
    }

    return {
        rotulo: props.produto.status_rotulo,
        cor: props.produto.status_cor || 'verde',
        disponivel: props.produto.pode_solicitar,
    };
});

const linkWhatsAppFinal = computed(() => {
    if (!statusExibicao.value.disponivel) {
        return null;
    }

    if (variacaoAtual.value?.whatsapp_url) {
        return variacaoAtual.value.whatsapp_url;
    }

    return props.produto.whatsapp_url;
});
</script>

<template>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <Head :title="produto.nome" />

        <!-- Migalhas de pão -->
        <nav class="mb-8 flex items-center gap-2 text-xs text-texto-suave">
            <Link href="/" class="hover:text-marca-escura transition">Início</Link>
            <Icone nome="seta_direita" :tamanho="12" />
            <Link href="/catalogo" class="hover:text-marca-escura transition">Catálogo</Link>
            <template v-if="produto.categoria">
                <Icone nome="seta_direita" :tamanho="12" />
                <Link
                    :href="`/catalogo?categoria=${produto.categoria.slug}`"
                    class="hover:text-marca-escura transition"
                >
                    {{ produto.categoria.nome }}
                </Link>
            </template>
            <Icone nome="seta_direita" :tamanho="12" />
            <span class="truncate font-medium text-texto">{{ produto.nome }}</span>
        </nav>

        <div class="grid gap-12 lg:grid-cols-2 lg:items-start">
            <!-- Galeria de Imagens -->
            <div class="space-y-4">
                <div class="overflow-hidden rounded-3xl border border-borda bg-superficie aspect-square shadow-sm">
                    <img
                        v-if="imagemSelecionada"
                        :src="imagemSelecionada"
                        :alt="produto.nome"
                        class="h-full w-full object-cover transition duration-300 hover:scale-105"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center bg-[#f0eae1] text-texto-suave"
                    >
                        <Icone nome="produtos" :tamanho="64" />
                    </div>
                </div>

                <!-- Miniaturas -->
                <div
                    v-if="produto.imagens && produto.imagens.length > 1"
                    class="flex items-center gap-3 overflow-x-auto pb-2"
                >
                    <button
                        v-for="img in produto.imagens"
                        :key="img.id"
                        type="button"
                        class="relative h-20 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition"
                        :class="imagemSelecionada === img.url ? 'border-marca shadow-md' : 'border-borda hover:border-marca/50'"
                        @click="imagemSelecionada = img.url"
                    >
                        <img :src="img.url" :alt="img.alt || produto.nome" class="h-full w-full object-cover" />
                    </button>
                </div>
            </div>

            <!-- Detalhes do Produto -->
            <div class="space-y-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="produto.categoria"
                            class="text-[11px] font-bold tracking-[0.2em] text-marca-escura uppercase"
                        >
                            {{ produto.categoria.nome }}
                        </span>
                        <span v-if="produto.sku" class="text-xs text-texto-suave">
                            • SKU: {{ produto.sku }}
                        </span>
                    </div>

                    <h1 class="mt-2 font-titulos text-3xl font-semibold tracking-tight text-texto sm:text-4xl">
                        {{ produto.nome }}
                    </h1>

                    <div class="mt-4 flex flex-wrap items-baseline gap-4">
                        <PrecoProduto :produto="produto" class="font-titulos text-3xl font-bold text-marca-escura" />
                        <EtiquetaStatus :cor="statusExibicao.cor" :texto="statusExibicao.rotulo" />
                    </div>
                </div>

                <!-- Variações de Tamanho / Cor -->
                <div v-if="produto.variacoes && produto.variacoes.length > 0" class="space-y-4 rounded-2xl border border-borda bg-superficie/60 p-5">
                    <p class="text-xs font-bold tracking-[0.16em] text-texto uppercase">
                        Escolha a opção desejada:
                    </p>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <button
                            v-for="v in produto.variacoes"
                            :key="v.id"
                            type="button"
                            class="flex flex-col items-start rounded-xl border p-3 text-left transition"
                            :class="[
                                variacaoSelecionadaId === v.id
                                    ? 'border-marca bg-marca/10 shadow-sm'
                                    : 'border-borda hover:border-marca/50 bg-superficie',
                                !v.disponivel ? 'opacity-60' : '',
                            ]"
                            @click="variacaoSelecionadaId = v.id"
                        >
                            <span class="text-sm font-semibold text-texto">
                                {{ v.tamanho || 'Único' }}
                            </span>
                            <span v-if="v.cor" class="text-xs text-texto-suave">
                                Cor: {{ v.cor }}
                            </span>
                            <span
                                class="mt-2 text-[10px] font-medium"
                                :class="v.disponivel ? 'text-emerald-700' : 'text-amber-700'"
                            >
                                {{ v.status_rotulo }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Botão Comprar / WhatsApp -->
                <div class="space-y-3 pt-2">
                    <ProvadorVirtual
                        v-if="provadorAtivo && (produto.provador_url || imagemSelecionada)"
                        :key="produto.id"
                        :imagem="produto.provador_url || imagemSelecionada"
                        :recorte="!!produto.provador_url"
                        :categoria="produto.categoria?.slug"
                        :nome="produto.nome"
                    />
                    <a
                        v-if="linkWhatsAppFinal"
                        :href="linkWhatsAppFinal"
                        target="_blank"
                        rel="noreferrer"
                        class="botao botao-primario w-full"
                    >
                        <Icone nome="whatsapp" :tamanho="20" />
                        <span>Demonstrar interesse</span>
                    </a>
                    <div
                        v-else-if="!statusExibicao.disponivel"
                        class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-center text-xs text-amber-800"
                    >
                        Peça indisponível para solicitação no momento.
                    </div>

                    <p v-else class="text-center text-sm text-texto-suave">
                        O atendimento pelo WhatsApp está indisponível no momento.
                    </p>

                    <p v-if="linkWhatsAppFinal" class="text-center text-xs text-texto-suave">
                        Atendimento exclusivo. Respondemos rapidamente com detalhes sobre envio ou retirada.
                    </p>
                </div>

                <!-- Descrição detalhada -->
                <div v-if="produto.descricao" class="border-t border-borda pt-6">
                    <h3 class="font-titulos text-lg font-semibold text-texto">Descrição da peça</h3>
                    <div class="mt-3 prose prose-stone max-w-none text-sm leading-relaxed text-texto-suave whitespace-pre-line">
                        {{ produto.descricao }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Produtos Relacionados -->
        <section v-if="relacionados && relacionados.length > 0" class="mt-20 border-t border-borda pt-12">
            <div class="text-center">
                <p class="text-[10px] font-bold tracking-[0.28em] text-marca-escura uppercase">
                    Você também pode gostar
                </p>
                <h2 class="mt-2 font-titulos text-3xl font-semibold text-texto">Peças Relacionadas</h2>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                <CartaoProduto
                    v-for="relacionado in relacionados"
                    :key="relacionado.id"
                    :produto="relacionado"
                />
            </div>
        </section>
    </div>
</template>

