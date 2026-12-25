<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import CabecalhoPagina from '../../../Componentes/CabecalhoPagina.vue';
import Icone from '../../../Componentes/Icone.vue';
import MidiaUniverso from '../../../Componentes/MidiaUniverso.vue';
import PainelLayout from '../../../Layouts/PainelLayout.vue';

defineOptions({ layout: PainelLayout });

const props = defineProps({
    midia_url: { type: String, default: null },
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
    site_cor_fundo: props.valores.site_cor_fundo || props.padroes.site_cor_fundo,
    site_cor_superficie: props.valores.site_cor_superficie || props.padroes.site_cor_superficie,
    site_cor_primaria: props.valores.site_cor_primaria || props.padroes.site_cor_primaria,
    site_cor_primaria_escura: props.valores.site_cor_primaria_escura || props.padroes.site_cor_primaria_escura,
    site_cor_destaque: props.valores.site_cor_destaque || props.padroes.site_cor_destaque,
    site_cor_texto: props.valores.site_cor_texto || props.padroes.site_cor_texto,
    site_cor_texto_suave: props.valores.site_cor_texto_suave || props.padroes.site_cor_texto_suave,
    painel_cor_fundo: props.valores.painel_cor_fundo || props.padroes.painel_cor_fundo,
    painel_cor_superficie: props.valores.painel_cor_superficie || props.padroes.painel_cor_superficie,
    painel_cor_primaria: props.valores.painel_cor_primaria || props.padroes.painel_cor_primaria,
    painel_cor_destaque: props.valores.painel_cor_destaque || props.padroes.painel_cor_destaque,
    painel_cor_texto: props.valores.painel_cor_texto || props.padroes.painel_cor_texto,
    painel_cor_menu: props.valores.painel_cor_menu || props.padroes.painel_cor_menu,
    site_fonte_titulos: props.valores.site_fonte_titulos || props.padroes.site_fonte_titulos,
    site_fonte_texto: props.valores.site_fonte_texto || props.padroes.site_fonte_texto,
    painel_fonte_titulos: props.valores.painel_fonte_titulos || props.padroes.painel_fonte_titulos,
    painel_fonte_texto: props.valores.painel_fonte_texto || props.padroes.painel_fonte_texto,
    identidades_sincronizadas: props.valores.identidades_sincronizadas === '1' || props.valores.identidades_sincronizadas === true,
    midia_universo: null,
    remover_midia: false,
    logo: null,
    favicon: null,
});

const campoMidia = ref(null);
const abas = {
    geral: 'Informações da loja',
    visual: 'Identidade visual',
    seo: 'SEO e redes sociais',
};
const abaAtiva = ref('geral');

const paletas = [
    {
        chave: 'site',
        titulo: 'Loja virtual',
        cores: {
            fundo: 'Fundo',
            superficie: 'Cartões',
            primaria: 'Principal',
            primaria_escura: 'Principal escura',
            destaque: 'Destaque',
            texto: 'Texto',
            texto_suave: 'Texto secundário',
        },
    },
    {
        chave: 'painel',
        titulo: 'Painel administrativo',
        cores: {
            fundo: 'Fundo',
            superficie: 'Cartões',
            primaria: 'Principal',
            destaque: 'Destaque',
            texto: 'Texto',
            menu: 'Menu',
        },
    },
];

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
        onSuccess: () => {
            form.midia_universo = null;
            form.remover_midia = false;
            campoMidia.value.value = '';
        },
    });
}

function restaurarPadroes() {
    if (confirm('Restaurar todas as configurações? Nome, contatos, redes sociais, SEO, logo, favicon, mídia da vitrine e identidade visual voltarão aos valores padrão.')) {
        router.post('/painel/configuracoes/restaurar', {}, { preserveState: false });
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
                    class="botao botao-contorno"
                    @click="restaurarPadroes"
                >
                    Restaurar todas as configurações
                </button>
            </template>
        </CabecalhoPagina>

        <div class="flex flex-wrap items-center gap-2 border-b border-borda pb-3">
            <button
                v-for="(rotulo, aba) in abas"
                :key="aba"
                type="button"
                class="botao"
                :aria-pressed="abaAtiva === aba"
                :class="abaAtiva === aba ? 'botao-primario' : 'botao-sutil'"
                @click="abaAtiva = aba"
            >
                {{ rotulo }}
            </button>
        </div>

        <form class="space-y-6" @submit.prevent="salvar">
            <!-- ABA 1: Informações Gerais & Contatos -->
            <div v-show="abaAtiva === 'geral'" class="cartao painel-bloco space-y-6">
                <h2 class="titulo-secao titulo-dividido">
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
                        <p class="text-xs text-texto-suave mt-1">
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

                    <div class="col-span-full grid gap-6 border-t border-borda pt-5 sm:grid-cols-[1fr_10rem]">
                        <div class="min-w-0">
                            <label for="midia-universo" class="rotulo">Encontre o seu universo</label>
                            <input
                                id="midia-universo"
                                ref="campoMidia"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
                                class="campo-arquivo"
                                :disabled="form.remover_midia"
                                @change="form.midia_universo = $event.target.files[0] ?? null"
                            />
                            <p class="texto-ajuda">Foto JPG, PNG ou WebP ou vídeo MP4 ou WebM de até 30 MB. Sem mídia, as categorias ocupam toda a largura.</p>
                            <p v-if="form.errors.midia_universo" class="texto-erro">{{ form.errors.midia_universo }}</p>
                            <label v-if="midia_url && !form.midia_universo" class="mt-4 flex items-center gap-2 text-sm">
                                <input v-model="form.remover_midia" type="checkbox" />
                                Remover mídia ao salvar
                            </label>
                        </div>
                        <MidiaUniverso v-if="midia_url && !form.remover_midia" :key="midia_url" :url="midia_url" />
                    </div>

                    <!-- Uploads de Logo e Favicon -->
                    <div class="border-t border-borda/60 pt-4 sm:col-span-2 lg:col-span-3 grid sm:grid-cols-2 gap-6">
                        <div>
                            <label class="rotulo">Logotipo da Boutique</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="campo-arquivo"
                                @change="selecionarLogo"
                            />
                            <p class="text-xs text-texto-suave mt-1">Recomendado: PNG ou JPG com fundo transparente ou quadrado.</p>
                        </div>

                        <div>
                            <label class="rotulo">Ícone do Navegador (Favicon)</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="campo-arquivo"
                                @change="selecionarFavicon"
                            />
                            <p class="text-xs text-texto-suave mt-1">Tamanho quadrado (32x32 ou 64x64).</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ABA 2: Identidade Visual & Cores -->
            <div v-show="abaAtiva === 'visual'" class="space-y-6">
                <!-- Sincronização de Identidades -->
                <div class="cartao painel-bloco">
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

                <section
                    v-for="paleta in paletas"
                    v-show="paleta.chave === 'site' || !form.identidades_sincronizadas"
                    :key="paleta.chave"
                    class="cartao painel-bloco space-y-4"
                >
                    <h3 class="titulo-secao titulo-dividido">{{ paleta.titulo }}</h3>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div v-for="(rotulo, cor) in paleta.cores" :key="cor">
                            <label :for="`${paleta.chave}_cor_${cor}`" class="rotulo">{{ rotulo }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="form[`${paleta.chave}_cor_${cor}`]"
                                    type="color"
                                    :aria-label="`Escolher cor — ${rotulo}`"
                                    class="size-11 shrink-0 cursor-pointer rounded-xl border border-borda bg-white p-1"
                                />
                                <input
                                    :id="`${paleta.chave}_cor_${cor}`"
                                    v-model="form[`${paleta.chave}_cor_${cor}`]"
                                    class="campo min-w-0"
                                    maxlength="7"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label v-for="(opcoes, tipo) in fontes" :key="tipo">
                            <span class="rotulo">{{ tipo === 'titulos' ? 'Fonte dos títulos' : 'Fonte do texto' }}</span>
                            <select v-model="form[`${paleta.chave}_fonte_${tipo}`]" class="campo">
                                <option v-for="(rotulo, nome) in opcoes" :key="nome" :value="nome">{{ rotulo }}</option>
                            </select>
                        </label>
                    </div>
                </section>
            </div>

            <!-- ABA 3: Redes Sociais & SEO -->
            <div v-show="abaAtiva === 'seo'" class="cartao painel-bloco space-y-6">
                <h2 class="titulo-secao titulo-dividido">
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
            <div class="acoes-formulario">
                <button
                    type="submit"
                    class="botao botao-primario"
                    :disabled="form.processing"
                >
                    <Icone nome="check" :tamanho="16" />
                    <span>Salvar Configurações</span>
                </button>
            </div>
        </form>
    </div>
</template>

