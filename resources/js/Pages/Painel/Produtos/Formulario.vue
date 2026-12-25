<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';
import { moeda } from '../../../utilitarios/formatacao';
import { provadorAtivo } from '../../../utilitarios/funcionalidades';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    produto: {
        type: Object,
        default: null,
    },
    categorias: {
        type: Array,
        default: () => [],
    },
    fornecedores: {
        type: Array,
        default: () => [],
    },
});

const isEdicao = computed(() => Boolean(props.produto?.id));

const form = useForm({
    nome: props.produto?.nome || '',
    sku: props.produto?.sku || '',
    descricao: props.produto?.descricao || '',
    categoria_id: props.produto?.categoria_id || '',
    fornecedor_id: props.produto?.fornecedor_id || '',
    tipo_aquisicao: props.produto?.tipo_aquisicao || 'proprio',
    preco_custo: props.produto?.preco_custo ?? 0,
    preco_venda: props.produto?.preco_venda ?? 0,
    preco_promocional: props.produto?.preco_promocional ?? '',
    percentual_comissao: props.produto?.percentual_comissao ?? null,
    despesas_adicionais: props.produto?.despesas_adicionais ?? 0,
    estoque: props.produto?.estoque ?? 1,
    status: props.produto?.status || 'disponivel',
    destaque: Boolean(props.produto?.destaque),
    publicado: props.produto ? Boolean(props.produto.publicado) : true,
    observacoes: props.produto?.observacoes || '',
    variacoes: props.produto?.variacoes?.length
        ? props.produto.variacoes.map((v) => ({
              id: v.id,
              tamanho: v.tamanho || '',
              cor: v.cor || '',
              sku: v.sku || '',
              estoque: v.estoque ?? 0,
          }))
        : [],
    remover_imagens: [],
    imagem_capa_id: props.produto?.imagens?.find((img) => img.capa)?.id || null,
    nova_capa: 0,
    imagens: [],
    recorte_provador: null,
    remover_recorte: false,
});

const novasImagensPreview = ref([]);

// Atualiza comissão ao trocar o fornecedor se for consignado
watch(
    () => form.fornecedor_id,
    (novoId) => {
        if (!novoId) return;
        const parceiro = props.fornecedores.find((f) => f.id === Number(novoId));
        if (parceiro && parceiro.percentual_comissao && !form.percentual_comissao) {
            form.percentual_comissao = parceiro.percentual_comissao;
        }
    },
);

// Cálculos em tempo real de margem e lucro
const calculos = computed(() => {
    const custo = Number(form.preco_custo || 0);
    const venda = Number(form.preco_promocional || form.preco_venda || 0);
    const despesas = Number(form.despesas_adicionais || 0);
    const comissaoPct = Number(form.percentual_comissao || 0);

    if (form.tipo_aquisicao === 'proprio') {
        const lucro = venda - custo - despesas;
        const margem = venda > 0 ? (lucro / venda) * 100 : 0;
        return {
            tipo: 'proprio',
            lucro,
            margem: margem.toFixed(1),
            repasse: 0,
            comissao: 0,
        };
    } else {
        const comissaoLoja = (venda * comissaoPct) / 100;
        const repasse = venda - comissaoLoja;
        const lucro = comissaoLoja - despesas;
        const margem = venda > 0 ? (lucro / venda) * 100 : 0;
        return {
            tipo: 'consignado',
            lucro,
            margem: margem.toFixed(1),
            repasse,
            comissao: comissaoLoja,
        };
    }
});

function adicionarVariacao() {
    form.variacoes.push({
        tamanho: '',
        cor: '',
        sku: '',
        estoque: 1,
    });
}

function removerVariacao(indice) {
    form.variacoes.splice(indice, 1);
}

function selecionarArquivos(e) {
    const arquivos = Array.from(e.target.files || []);
    form.imagens = arquivos;

    novasImagensPreview.value = arquivos.map((arq) => URL.createObjectURL(arq));
}

function toggleRemoverImagem(id) {
    const index = form.remover_imagens.indexOf(id);
    if (index > -1) {
        form.remover_imagens.splice(index, 1);
    } else {
        form.remover_imagens.push(id);
    }
}

function submeter() {
    if (isEdicao.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/painel/produtos/${props.produto.id}`, {
            preserveScroll: true,
            forceFormData: true,
        });
    } else {
        form.post('/painel/produtos', {
            preserveScroll: true,
            forceFormData: true,
        });
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="isEdicao ? `Editar ${produto.nome}` : 'Novo Produto'" />

        <CabecalhoPagina
            olho="Catálogo"
            :titulo="isEdicao ? `Editar Produto: ${produto.nome}` : 'Cadastrar Nova Peça'"
            descricao="Preencha os detalhes do produto, fotos, preços, tipo de estoque e variações."
        >
            <template #acoes>
                <Link href="/painel/produtos" class="botao botao-contorno">
                    ← Voltar à listagem
                </Link>
            </template>
        </CabecalhoPagina>

        <form class="space-y-8" @submit.prevent="submeter">
            <!-- Bloco 1: Informações Gerais -->
            <div class="cartao painel-bloco">
                <h2 class="titulo-secao titulo-dividido mb-4">
                    Informações Principais
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="rotulo">Nome da Peça *</label>
                        <input
                            v-model="form.nome"
                            type="text"
                            required
                            placeholder="Ex: Conjunto Fitness Canelado Champagne"
                            class="campo"
                            :class="{ 'campo-erro': form.errors.nome }"
                        />
                        <p v-if="form.errors.nome" class="texto-erro">{{ form.errors.nome }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Código / SKU</label>
                        <input
                            v-model="form.sku"
                            type="text"
                            placeholder="Ex: DEM-FIT-001"
                            class="campo"
                            :class="{ 'campo-erro': form.errors.sku }"
                        />
                        <p v-if="form.errors.sku" class="texto-erro">{{ form.errors.sku }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Categoria *</label>
                        <select
                            v-model="form.categoria_id"
                            required
                            class="campo"
                            :class="{ 'campo-erro': form.errors.categoria_id }"
                        >
                            <option value="">Selecione uma categoria</option>
                            <option v-for="cat in categorias" :key="cat.id" :value="cat.id">
                                {{ cat.nome }}
                            </option>
                        </select>
                        <p v-if="form.errors.categoria_id" class="texto-erro">{{ form.errors.categoria_id }}</p>
                    </div>

                    <div>
                        <label class="rotulo">Tipo de Aquisição *</label>
                        <select
                            v-model="form.tipo_aquisicao"
                            required
                            class="campo"
                            :class="{ 'campo-erro': form.errors.tipo_aquisicao }"
                        >
                            <option value="proprio">Estoque Próprio</option>
                            <option value="consignado">Consignado</option>
                        </select>
                    </div>

                    <div>
                        <label class="rotulo">Fornecedor / Consignante</label>
                        <select
                            v-model="form.fornecedor_id"
                            class="campo"
                            :class="{ 'campo-erro': form.errors.fornecedor_id }"
                        >
                            <option value="">Sem vínculo</option>
                            <option v-for="f in fornecedores" :key="f.id" :value="f.id">
                                {{ f.nome_fantasia || f.nome }} ({{ f.tipo }})
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Descrição Detalhada</label>
                        <textarea
                            v-model="form.descricao"
                            rows="4"
                            placeholder="Tecido, composição, caimento, detalhes de acabamento e orientações de uso..."
                            class="campo"
                        />
                    </div>
                </div>
            </div>

            <!-- Bloco 2: Preços, Custos & Calculadora de Margem -->
            <div class="cartao painel-bloco">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-borda/60 pb-3 mb-4">
                    <h2 class="titulo-secao">
                        Preços e Rentabilidade
                    </h2>
                    <span class="text-xs font-semibold text-marca-escura bg-marca/10 px-3 py-1 rounded-full">
                        Cálculo Automático
                    </span>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="rotulo">Preço de Custo (R$) *</label>
                        <input
                            v-model.number="form.preco_custo"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Preço de Venda (R$) *</label>
                        <input
                            v-model.number="form.preco_venda"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="campo"
                        />
                        <p v-if="form.errors.preco_venda" class="texto-erro">{{ form.errors.preco_venda }}</p>
                    </div>

                    <div>
                        <label for="preco-promocional" class="rotulo">Preço promocional (R$)</label>
                        <input
                            id="preco-promocional"
                            v-model.number="form.preco_promocional"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="Sem promoção"
                            class="campo"
                            :class="{ 'campo-erro': form.errors.preco_promocional }"
                            aria-describedby="ajuda-promocao"
                        />
                        <p id="ajuda-promocao" class="mt-1 text-xs text-texto-suave">
                            Use um valor menor que o preço de venda. Apague para encerrar a promoção.
                        </p>
                        <p v-if="form.errors.preco_promocional" class="texto-erro" role="alert">
                            {{ form.errors.preco_promocional }}
                        </p>
                    </div>

                    <div v-if="form.tipo_aquisicao === 'consignado'">
                        <label class="rotulo">Comissão da Loja (%)</label>
                        <input
                            v-model.number="form.percentual_comissao"
                            type="number"
                            step="0.1"
                            min="0"
                            max="100"
                            placeholder="Ex: 30"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Despesas Adicionais (R$)</label>
                        <input
                            v-model.number="form.despesas_adicionais"
                            type="number"
                            step="0.01"
                            min="0"
                            placeholder="Embalagem, tags, frete..."
                            class="campo"
                        />
                    </div>
                </div>

                <!-- Painel Informativo da Simulação Financeira -->
                <div class="mt-6 rounded-2xl border border-marca/30 bg-[#f9f6f0] p-4">
                    <h3 class="text-xs font-bold tracking-[0.16em] text-marca-escura uppercase mb-3">
                        Simulação por Peça Vendida ({{ form.tipo_aquisicao === 'proprio' ? 'Estoque Próprio' : 'Consignado' }})
                    </h3>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                        <div v-if="form.tipo_aquisicao === 'consignado'">
                            <span class="text-xs text-texto-suave block">Comissão da Loja:</span>
                            <span class="font-bold text-texto">{{ moeda(calculos.comissao) }}</span>
                        </div>
                        <div v-if="form.tipo_aquisicao === 'consignado'">
                            <span class="text-xs text-texto-suave block">Repasse ao Consignante:</span>
                            <span class="font-bold text-amber-900">{{ moeda(calculos.repasse) }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-texto-suave block">Lucro Líquido Unitário:</span>
                            <span
                                class="font-bold"
                                :class="calculos.lucro >= 0 ? 'text-emerald-700' : 'text-red-700'"
                            >
                                {{ moeda(calculos.lucro) }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-texto-suave block">Margem de Lucro:</span>
                            <span
                                class="font-bold"
                                :class="calculos.margem >= 0 ? 'text-emerald-700' : 'text-red-700'"
                            >
                                {{ calculos.margem }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bloco 3: Variações (Tamanho / Cor / Estoque) -->
            <div class="cartao painel-bloco">
                <div class="flex items-center justify-between border-b border-borda/60 pb-3 mb-4">
                    <div>
                        <h2 class="titulo-secao">
                            Variações de Tamanho e Cor
                        </h2>
                        <p class="text-xs text-texto-suave">
                            Se a peça tiver múltiplos tamanhos ou cores, adicione aqui para controle detalhado.
                        </p>
                    </div>
                    <button type="button" class="botao botao-contorno" @click="adicionarVariacao">
                        <Icone nome="mais" :tamanho="14" />
                        <span>Adicionar Variação</span>
                    </button>
                </div>

                <div v-if="form.variacoes.length > 0" class="space-y-3">
                    <div
                        v-for="(variacao, index) in form.variacoes"
                        :key="index"
                        class="grid gap-3 sm:grid-cols-5 items-center rounded-2xl border border-borda/70 bg-[#faf7f2] p-3"
                    >
                        <div>
                            <label class="text-xs uppercase font-bold text-texto-suave block">Tamanho</label>
                            <input
                                v-model="variacao.tamanho"
                                type="text"
                                placeholder="P, M, G, 38..."
                                class="campo"
                            />
                        </div>
                        <div>
                            <label class="text-xs uppercase font-bold text-texto-suave block">Cor</label>
                            <input
                                v-model="variacao.cor"
                                type="text"
                                placeholder="Nude, Marrom, Preto..."
                                class="campo"
                            />
                        </div>
                        <div>
                            <label class="text-xs uppercase font-bold text-texto-suave block">SKU Específico</label>
                            <input
                                v-model="variacao.sku"
                                type="text"
                                placeholder="Opcional"
                                class="campo"
                            />
                        </div>
                        <div>
                            <label class="text-xs uppercase font-bold text-texto-suave block">Estoque</label>
                            <input
                                v-model.number="variacao.estoque"
                                type="number"
                                min="0"
                                class="campo"
                            />
                        </div>
                        <div class="flex items-center justify-end pt-3 sm:pt-0">
                            <button
                                type="button"
                                class="text-xs text-red-600 hover:text-red-800 transition p-1"
                                @click="removerVariacao(index)"
                            >
                                <Icone nome="lixo" :tamanho="16" />
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="rotulo">Quantidade em Estoque (Peça Única)</label>
                        <input
                            v-model.number="form.estoque"
                            type="number"
                            min="0"
                            class="campo"
                        />
                        <p class="text-xs text-texto-suave mt-1">
                            Usado apenas quando a peça não tem variações cadastradas.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Bloco 4: Fotos da Peça -->
            <div class="cartao painel-bloco">
                <h2 class="titulo-secao titulo-dividido mb-4">
                    Fotos do Produto
                </h2>

                <div class="space-y-4">
                    <div>
                        <label class="rotulo">Upload de Novas Imagens</label>
                        <input
                            type="file"
                            multiple
                            accept="image/png,image/jpeg,image/webp"
                            class="campo-arquivo"
                            @change="selecionarArquivos"
                        />
                        <p class="text-xs text-texto-suave mt-1">Formatos aceitos: JPG, PNG, WEBP até 5MB.</p>
                    </div>

                    <div v-if="provadorAtivo" class="border-t border-borda pt-4">
                        <label for="recorte-provador" class="rotulo">Imagem do provador virtual</label>
                        <p class="mb-3 text-xs text-texto-suave">
                            Use apenas a peça de frente, sem modelo, com fundo transparente e sem margens.
                            PNG ou WebP até 5 MB e 4096 pixels por lado. Sem recorte, o provador usa a foto selecionada da galeria.
                        </p>
                        <input
                            id="recorte-provador"
                            type="file"
                            accept="image/png,image/webp"
                            class="campo-arquivo"
                            @change="form.recorte_provador = $event.target.files[0] ?? null"
                        />
                        <p v-if="form.errors.recorte_provador" class="texto-erro">{{ form.errors.recorte_provador }}</p>
                        <label v-if="produto?.provador_url && !form.recorte_provador" class="mt-3 flex items-center gap-3 text-sm">
                            <img :src="produto.provador_url" alt="Recorte atual" class="size-16 rounded-lg bg-fundo object-contain" />
                            <input v-model="form.remover_recorte" type="checkbox" />
                            Remover recorte
                        </label>
                    </div>

                    <!-- Pré-visualização de novas imagens -->
                    <div v-if="novasImagensPreview.length > 0" class="flex flex-wrap gap-3 pt-2">
                        <div
                            v-for="(preview, idx) in novasImagensPreview"
                            :key="idx"
                            class="relative h-24 w-24 overflow-hidden rounded-xl border border-borda bg-white shadow-sm"
                        >
                            <img :src="preview" class="h-full w-full object-cover" />
                            <label class="absolute bottom-1 left-1 right-1 bg-black/60 text-xs text-white text-center py-0.5 rounded cursor-pointer">
                                <input
                                    v-model="form.nova_capa"
                                    type="radio"
                                    :value="idx"
                                    class="hidden"
                                />
                                {{ form.nova_capa === idx ? '★ Capa' : 'Definir Capa' }}
                            </label>
                        </div>
                    </div>

                    <!-- Imagens já existentes (na edição) -->
                    <div v-if="produto?.imagens && produto.imagens.length > 0" class="pt-4 border-t border-borda/60">
                        <p class="text-xs font-bold text-texto uppercase mb-3">Imagens Cadastradas:</p>
                        <div class="flex flex-wrap gap-4">
                            <div
                                v-for="img in produto.imagens"
                                :key="img.id"
                                class="relative h-28 w-28 overflow-hidden rounded-xl border transition"
                                :class="form.remover_imagens.includes(img.id) ? 'opacity-40 border-red-500' : 'border-borda'"
                            >
                                <img :src="img.url" class="h-full w-full object-cover" />
                                <div class="absolute inset-x-0 bottom-0 bg-black/70 p-1 flex items-center justify-between text-white text-xs">
                                    <label class="flex items-center gap-1 cursor-pointer">
                                        <input
                                            v-model="form.imagem_capa_id"
                                            type="radio"
                                            :value="img.id"
                                            class="text-marca"
                                        />
                                        Capa
                                    </label>
                                    <button
                                        type="button"
                                        class="text-red-400 hover:text-red-200"
                                        @click="toggleRemoverImagem(img.id)"
                                    >
                                        {{ form.remover_imagens.includes(img.id) ? 'Desfazer' : 'Excluir' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bloco 5: Status e Publicação -->
            <div class="cartao painel-bloco">
                <h2 class="titulo-secao titulo-dividido mb-4">
                    Status Comercial & Exibição
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="rotulo">Status Comercial</label>
                        <select v-model="form.status" class="campo">
                            <option value="disponivel">Disponível</option>
                            <option value="com_interessados">Com Interessados</option>
                            <option value="em_negociacao">Em Negociação</option>
                            <option value="reservado">Reservado</option>
                            <option value="vendido">Vendido</option>
                        </select>
                    </div>

                    <div class="flex flex-col justify-center space-y-3">
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium text-texto">
                            <input
                                v-model="form.publicado"
                                type="checkbox"
                                class="h-4 w-4 rounded border-borda text-marca focus:ring-marca"
                            />
                            Publicar na loja virtual
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-medium text-texto">
                            <input
                                v-model="form.destaque"
                                type="checkbox"
                                class="h-4 w-4 rounded border-borda text-marca focus:ring-marca"
                            />
                            Destacar na página inicial
                        </label>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Observações Internas (Não visível ao cliente)</label>
                        <input
                            v-model="form.observacoes"
                            type="text"
                            placeholder="Anotações de negociação, lote, detalhes do consignante..."
                            class="campo"
                        />
                    </div>
                </div>
            </div>

            <!-- Ações -->
            <div class="flex items-center justify-end gap-3 pt-4">
                <Link href="/painel/produtos" class="botao botao-contorno">
                    Cancelar
                </Link>
                <button
                    type="submit"
                    class="botao botao-primario"
                    :disabled="form.processing"
                >
                    <Icone nome="check" :tamanho="16" />
                    <span>{{ isEdicao ? 'Salvar Alterações' : 'Cadastrar Peça' }}</span>
                </button>
            </div>
        </form>
    </div>
</template>

