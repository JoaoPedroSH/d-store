<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    valores: {
        type: Object,
        default: () => ({}),
    },
    fontes: {
        type: Object,
        default: () => ({}),
    },
    padroes: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    loja_nome: props.valores.loja_nome || 'Demari Store',
    loja_titulo: props.valores.loja_titulo || '',
    loja_descricao: props.valores.loja_descricao || '',
    loja_whatsapp: props.valores.loja_whatsapp || '',
    loja_email: props.valores.loja_email || '',
    loja_endereco: props.valores.loja_endereco || '',
    loja_instagram: props.valores.loja_instagram || '',
    loja_facebook: props.valores.loja_facebook || '',
    loja_tiktok: props.valores.loja_tiktok || '',
    seo_titulo: props.valores.seo_titulo || '',
    seo_descricao: props.valores.seo_descricao || '',
    site_cor_fundo: props.valores.site_cor_fundo || '#faf7f2',
    site_cor_superficie: props.valores.site_cor_superficie || '#ffffff',
    site_cor_primaria: props.valores.site_cor_primaria || '#c5a46d',
    site_cor_primaria_escura: props.valores.site_cor_primaria_escura || '#8c6d3f',
    site_cor_destaque: props.valores.site_cor_destaque || '#e6d3b5',
    site_cor_texto: props.valores.site_cor_texto || '#2e231c',
    site_cor_texto_suave: props.valores.site_cor_texto_suave || '#6d5a4d',
    painel_cor_fundo: props.valores.painel_cor_fundo || '#f7f4ee',
    painel_cor_superficie: props.valores.painel_cor_superficie || '#ffffff',
    painel_cor_primaria: props.valores.painel_cor_primaria || '#8c6d3f',
    painel_cor_destaque: props.valores.painel_cor_destaque || '#c5a46d',
    painel_cor_texto: props.valores.painel_cor_texto || '#231811',
    painel_cor_menu: props.valores.painel_cor_menu || '#241a12',
    site_fonte_titulos: props.valores.site_fonte_titulos || 'Cormorant Garamond',
    site_fonte_texto: props.valores.site_fonte_texto || 'Manrope',
    painel_fonte_titulos: props.valores.painel_fonte_titulos || 'Playfair Display',
    painel_fonte_texto: props.valores.painel_fonte_texto || 'Manrope',
    identidades_sincronizadas: props.valores.identidades_sincronizadas === '1' || props.valores.identidades_sincronizadas === true,
    logo: null,
    favicon: null,
});

const abaAtiva = ref('geral');

// Sincronização automática quando marcado
watch(
    () => form.identidades_sincronizadas,
    (sincronizado) => {
        if (sincronizado) {
            form.painel_cor_fundo = form.site_cor_fundo;
            form.painel_cor_superficie = form.site_cor_superficie;
            form.painel_cor_primaria = form.site_cor_primaria_escura;
            form.painel_cor_destaque = form.site_cor_destaque;
            form.painel_cor_texto = form.site_cor_texto;
            form.painel_fonte_titulos = form.site_fonte_titulos;
            form.painel_fonte_texto = form.site_fonte_texto;
        }
    },
);

function selecionarLogo(e) {
    form.logo = e.target.files[0] || null;
}

function selecionarFavicon(e) {
    form.favicon = e.target.files[0] || null;
}

function salvar() {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post('/painel/configuracoes', {
        forceFormData: true,
        preserveScroll: true,
    });
}

function restaurarPadroes() {
    if (confirm('Tem certeza que deseja restaurar as configurações visuais para o padrão da boutique?')) {
        router.post('/painel/configuracoes/restaurar');
    }
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Configurações e Personalização" />

        <CabecalhoPagina
            olho="Personalização"
            titulo="Configurações da Loja & Identidade Visual"
            descricao="Administre informações de contato, logotipo, redes sociais, SEO e paleta de cores do site e painel."
        >
            <template #acoes>
                <button
                    type="button"
                    class="botao-secundario text-xs"
                    @click="restaurarPadroes"
                >
                    Restaurar Padrões da Boutique
                </button>
            </template>
        </CabecalhoPagina>

        <!-- Abas de Navegação -->
        <div class="flex items-center gap-2 border-b border-borda pb-1">
            <button
                type="button"
                class="px-4 py-2 text-xs font-semibold uppercase tracking-wider rounded-xl transition"
                :class="abaAtiva === 'geral' ? 'bg-marca text-white shadow-sm' : 'text-texto-suave hover:bg-[#f3ede3]'"
                @click="abaAtiva = 'geral'"
            >
                Informações da Loja
            </button>
            <button
                type="button"
                class="px-4 py-2 text-xs font-semibold uppercase tracking-wider rounded-xl transition"
                :class="abaAtiva === 'visual' ? 'bg-marca text-white shadow-sm' : 'text-texto-suave hover:bg-[#f3ede3]'"
                @click="abaAtiva = 'visual'"
            >
                Identidade Visual & Cores
            </button>
            <button
                type="button"
                class="px-4 py-2 text-xs font-semibold uppercase tracking-wider rounded-xl transition"
                :class="abaAtiva === 'seo' ? 'bg-marca text-white shadow-sm' : 'text-texto-suave hover:bg-[#f3ede3]'"
                @click="abaAtiva = 'seo'"
            >
                SEO & Redes Sociais
            </button>
        </div>

        <form class="space-y-8" @submit.prevent="salvar">
            <!-- ABA 1: Informações Gerais & Contatos -->
            <div v-show="abaAtiva === 'geral'" class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm space-y-6">
                <h2 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60">
                    Dados Principais da Boutique
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="rotulo">Nome da Loja *</label>
                        <input
                            v-model="form.loja_nome"
                            type="text"
                            required
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Slogan / Título Curto</label>
                        <input
                            v-model="form.loja_titulo"
                            type="text"
                            placeholder="Ex: Roupas Fitness, Lingerie e Semijoias"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Apresentação da Loja</label>
                        <textarea
                            v-model="form.loja_descricao"
                            rows="2"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">WhatsApp Principal para Vendas *</label>
                        <input
                            v-model="form.loja_whatsapp"
                            type="text"
                            placeholder="(11) 98765-4321"
                            class="campo"
                        />
                        <p class="text-[11px] text-texto-suave mt-1">
                            Número que receberá os pedidos com mensagens pré-preenchidas.
                        </p>
                    </div>

                    <div>
                        <label class="rotulo">E-mail de Contato</label>
                        <input
                            v-model="form.loja_email"
                            type="email"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Endereço Físico / Cidade</label>
                        <input
                            v-model="form.loja_endereco"
                            type="text"
                            placeholder="Ex: Rua Oscar Freire, 100 - São Paulo/SP"
                            class="campo"
                        />
                    </div>

                    <!-- Uploads de Logo e Favicon -->
                    <div class="border-t border-borda/60 pt-4 sm:col-span-2 lg:col-span-3 grid sm:grid-cols-2 gap-6">
                        <div>
                            <label class="rotulo">Logotipo da Boutique</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full text-xs text-texto-suave file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-marca file:text-white hover:file:bg-marca-escura cursor-pointer"
                                @change="selecionarLogo"
                            />
                            <p class="text-[11px] text-texto-suave mt-1">Recomendado: PNG ou JPG com fundo transparente ou quadrado.</p>
                        </div>

                        <div>
                            <label class="rotulo">Ícone do Navegador (Favicon)</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full text-xs text-texto-suave file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-marca file:text-white hover:file:bg-marca-escura cursor-pointer"
                                @change="selecionarFavicon"
                            />
                            <p class="text-[11px] text-texto-suave mt-1">Tamanho quadrado (32x32 ou 64x64).</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ABA 2: Identidade Visual & Cores -->
            <div v-show="abaAtiva === 'visual'" class="space-y-6">
                <!-- Sincronização de Identidades -->
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input
                            v-model="form.identidades_sincronizadas"
                            type="checkbox"
                            class="h-5 w-5 rounded border-borda text-marca focus:ring-marca"
                        />
                        <div>
                            <span class="font-semibold text-sm text-texto block">
                                Sincronizar Identidade Visual do Site e do Dashboard
                            </span>
                            <span class="text-xs text-texto-suave">
                                Mantém a mesma paleta boutique elegante e tipografia compartilhada entre a loja virtual e o painel administrativo.
                            </span>
                        </div>
                    </label>
                </div>

                <!-- Paleta da Loja Virtual -->
                <div class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                    <h3 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60 mb-4">
                        Cores da Loja Virtual (Catálogo Público)
                    </h3>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="rotulo text-xs">Fundo Principal</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.site_cor_fundo" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.site_cor_fundo" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Superfície / Cards</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.site_cor_superficie" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.site_cor_superficie" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Destaque Dourado/Champagne</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.site_cor_primaria" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.site_cor_primaria" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Texto Marrom Quente</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.site_cor_texto" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.site_cor_texto" type="text" class="campo text-xs" />
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 mt-4 pt-4 border-t border-borda/50">
                        <div>
                            <label class="rotulo text-xs">Tipografia de Títulos (Serifada Elegante)</label>
                            <select v-model="form.site_fonte_titulos" class="campo text-xs">
                                <option value="Cormorant Garamond">Cormorant Garamond (Boutique de Luxo)</option>
                                <option value="Playfair Display">Playfair Display (Moderna & Clássica)</option>
                            </select>
                        </div>
                        <div>
                            <label class="rotulo text-xs">Tipografia de Textos (Moderna & Legível)</label>
                            <select v-model="form.site_fonte_texto" class="campo text-xs">
                                <option value="Manrope">Manrope (Clean & Sofisticada)</option>
                                <option value="Inter">Inter (Alta Legibilidade)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Paleta do Painel Administrativo -->
                <div v-show="!form.identidades_sincronizadas" class="rounded-3xl border border-borda bg-superficie p-6 shadow-sm">
                    <h3 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60 mb-4">
                        Cores Personalizadas do Dashboard
                    </h3>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="rotulo text-xs">Fundo do Painel</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.painel_cor_fundo" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.painel_cor_fundo" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Menu Lateral</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.painel_cor_menu" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.painel_cor_menu" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Destaque de Ações</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.painel_cor_primaria" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.painel_cor_primaria" type="text" class="campo text-xs" />
                            </div>
                        </div>

                        <div>
                            <label class="rotulo text-xs">Texto</label>
                            <div class="flex items-center gap-2">
                                <input v-model="form.painel_cor_texto" type="color" class="h-9 w-12 rounded cursor-pointer border" />
                                <input v-model="form.painel_cor_texto" type="text" class="campo text-xs" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ABA 3: Redes Sociais & SEO -->
            <div v-show="abaAtiva === 'seo'" class="rounded-3xl border border-borda bg-superficie p-8 shadow-sm space-y-6">
                <h2 class="font-titulos text-xl font-semibold text-texto pb-2 border-b border-borda/60">
                    Redes Sociais & Otimização para Buscas (SEO)
                </h2>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="rotulo">Instagram (URL Completa)</label>
                        <input
                            v-model="form.loja_instagram"
                            type="text"
                            placeholder="https://instagram.com/demaristore"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">Facebook (URL Completa)</label>
                        <input
                            v-model="form.loja_facebook"
                            type="text"
                            placeholder="https://facebook.com/demaristore"
                            class="campo"
                        />
                    </div>

                    <div>
                        <label class="rotulo">TikTok (URL Completa)</label>
                        <input
                            v-model="form.loja_tiktok"
                            type="text"
                            placeholder="https://tiktok.com/@demaristore"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 border-t border-borda/60 pt-4">
                        <label class="rotulo">Título para Buscadores (Google SEO)</label>
                        <input
                            v-model="form.seo_titulo"
                            type="text"
                            placeholder="Ex: Demari Store | Moda Fitness, Lingerie & Semijoias Premium"
                            class="campo"
                        />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="rotulo">Descrição para Buscadores (Google SEO)</label>
                        <textarea
                            v-model="form.seo_descricao"
                            rows="2"
                            placeholder="Ex: Boutique feminina com roupas fitness sofisticadas, lingeries delicadas e semijoias com acabamento impecável."
                            class="campo"
                        />
                    </div>
                </div>
            </div>

            <!-- Botão de Salvar Geral -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-borda/60">
                <button
                    type="submit"
                    class="botao px-8 py-3 tracking-[0.16em]"
                    :disabled="form.processing"
                >
                    <Icone nome="check" :tamanho="16" />
                    <span>Salvar Configurações</span>
                </button>
            </div>
        </form>
    </div>
</template>

