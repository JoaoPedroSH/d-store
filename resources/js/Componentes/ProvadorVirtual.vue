<script setup>
import { onBeforeUnmount, ref } from 'vue';
import Icone from './Icone.vue';
import { posicionarPeca, regiaoInicial, suavizar } from '../utilitarios/provador';

const props = defineProps({
    imagem: { type: String, required: true },
    recorte: Boolean,
    nome: { type: String, required: true },
    categoria: String,
});

const janela = ref(null);
const tela = ref(null);
const video = ref(null);
const ativo = ref(false);
const aviso = ref('');
const erro = ref('');
const regiao = ref(regiaoInicial(props.categoria));
const automatico = ref(true);
const escala = ref(100);
const opacidade = ref(100);
const gravando = ref(false);
const permiteVideo = ref(false);
const arquivo = ref(null);
let sessao = 0;
let quadroId;
let worker;
let ocupado = true;
let ultimaLeitura = 0;
let pose;
let arrasto;
let deslocamento;
let gravador;
let limite;

function centralizar() {
    pose = null;
    deslocamento = { x: 0, y: 0 };
    escala.value = 100;
}

function pararRastreamento() {
    worker?.terminate();
    worker = null;
    ocupado = true;
}

function modoManual() {
    pararRastreamento();
    automatico.value = false;
    aviso.value = 'Rastreamento indisponível. Arraste a peça para posicionar.';
}

function rastrear() {
    if (!automatico.value) {
        pararRastreamento();
        aviso.value = 'Arraste a peça para posicionar.';
        return;
    }
    if (!window.createImageBitmap || !window.OffscreenCanvas) return modoManual();
    aviso.value = 'Carregando rastreamento…';
    try {
        worker = new Worker(new URL('../utilitarios/pose.worker.js', import.meta.url), { type: 'module' });
        const detector = worker;
        worker.onerror = () => {
            if (worker === detector) modoManual();
        };
        worker.onmessage = ({ data }) => {
            if (worker !== detector) return;
            if (data.erro) return modoManual();
            ocupado = false;
            const { width, height } = tela.value;
            const atual = posicionarPeca(data.pontos ?? [], regiao.value, width, height);
            if (atual) pose = suavizar(pose, atual);
            aviso.value = atual ? 'Acompanhando seus movimentos' : 'Enquadre o corpo de frente ou ajuste manualmente.';
        };
    } catch {
        modoManual();
    }
}

async function detectar(tempo) {
    const destino = worker;
    ocupado = true;
    ultimaLeitura = tempo;
    try {
        const quadro = await createImageBitmap(video.value);
        if (destino !== worker) return quadro.close();
        destino.postMessage({ quadro, tempo }, [quadro]);
    } catch {
        if (destino === worker) modoManual();
    }
}

function desenhar(contexto, imagem, tempo) {
    const { width, height } = contexto.canvas;
    if (video.value.readyState >= 2) {
        contexto.save();
        contexto.translate(width, 0);
        contexto.scale(-1, 1);
        contexto.drawImage(video.value, 0, 0, width, height);
        contexto.restore();
        if (worker && !ocupado && tempo - ultimaLeitura > 65) detectar(tempo);

        const base = pose ?? { x: width / 2, y: height * 0.28, largura: Math.min(width * 0.55, height * 0.4), angulo: 0 };
        const largura = base.largura * escala.value / 100;
        contexto.save();
        contexto.translate(base.x + deslocamento.x, base.y + deslocamento.y);
        contexto.rotate(base.angulo);
        contexto.globalAlpha = opacidade.value / 100;
        contexto.drawImage(imagem, -largura / 2, 0, largura, largura * imagem.height / imagem.width);
        contexto.restore();
    }
    quadroId = requestAnimationFrame((t) => desenhar(contexto, imagem, t));
}

function iniciarArrasto(evento) {
    tela.value.setPointerCapture(evento.pointerId);
    arrasto = { x: evento.clientX, y: evento.clientY };
}

function mover(evento) {
    const canvas = tela.value;
    if (!canvas.hasPointerCapture(evento.pointerId) || !arrasto) return;
    deslocamento.x += (evento.clientX - arrasto.x) * canvas.width / canvas.clientWidth;
    deslocamento.y += (evento.clientY - arrasto.y) * canvas.height / canvas.clientHeight;
    arrasto = { x: evento.clientX, y: evento.clientY };
}

function liberarArquivo() {
    if (arquivo.value) URL.revokeObjectURL(arquivo.value.url);
    arquivo.value = null;
}

function oferecerDownload(blob, extensao, id) {
    if (id !== sessao) return;
    if (!blob?.size) {
        erro.value = 'Falha ao gerar o arquivo. Tente novamente.';
        return;
    }
    liberarArquivo();
    arquivo.value = { url: URL.createObjectURL(blob), nome: 'demari-' + Date.now() + '.' + extensao };
}

function fotografar() {
    const id = sessao;
    tela.value.toBlob((blob) => oferecerDownload(blob, 'jpg', id), 'image/jpeg', 0.94);
}

function gravar() {
    if (gravando.value) {
        if (gravador.state !== 'inactive') gravador.stop();
        return;
    }
    const id = sessao;
    const partes = [];
    let fluxo;
    try {
        fluxo = tela.value.captureStream(24);
        const recorder = new MediaRecorder(fluxo);
        gravador = recorder;
        recorder.ondataavailable = (evento) => partes.push(evento.data);
        recorder.onstop = () => {
            fluxo.getTracks().forEach((faixa) => faixa.stop());
            if (id !== sessao) return;
            clearTimeout(limite);
            gravando.value = false;
            const tipo = partes[0]?.type || recorder.mimeType;
            oferecerDownload(new Blob(partes, { type: tipo }), tipo.includes('mp4') ? 'mp4' : 'webm', id);
        };
        recorder.start();
        gravando.value = true;
        limite = setTimeout(() => {
            if (recorder.state === 'recording') recorder.stop();
        }, 30000);
    } catch {
        fluxo?.getTracks().forEach((faixa) => faixa.stop());
        erro.value = 'Este navegador não conseguiu gravar o vídeo.';
    }
}

function encerrar() {
    sessao++;
    cancelAnimationFrame(quadroId);
    pararRastreamento();
    clearTimeout(limite);
    if (gravador?.state === 'recording') gravador.stop();
    gravador?.stream.getTracks().forEach((faixa) => faixa.stop());
    gravador = null;
    gravando.value = false;
    ativo.value = false;
    video.value?.srcObject?.getTracks().forEach((faixa) => faixa.stop());
    if (video.value) video.value.srcObject = null;
    if (tela.value) tela.value.width = 0;
    liberarArquivo();
    window.removeEventListener('pagehide', fechar);
    document.removeEventListener('visibilitychange', verificarVisibilidade);
}

function fechar() {
    encerrar();
    janela.value?.close();
}

function verificarVisibilidade() {
    if (document.hidden) fechar();
}

async function abrir() {
    const id = ++sessao;
    janela.value.showModal();
    erro.value = '';
    aviso.value = 'Preparando a câmera…';
    centralizar();
    opacidade.value = props.recorte ? 100 : 75;
    window.addEventListener('pagehide', fechar);
    document.addEventListener('visibilitychange', verificarVisibilidade);
    if (!navigator.mediaDevices?.getUserMedia) {
        erro.value = 'Abra o site por HTTPS em um navegador com acesso à câmera.';
        return;
    }
    const imagem = new Image();
    imagem.crossOrigin = 'anonymous';
    imagem.src = props.imagem;
    try {
        await imagem.decode();
        if (id !== sessao) return;
        const fluxo = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
            audio: false,
        });
        if (id !== sessao) return fluxo.getTracks().forEach((faixa) => faixa.stop());
        fluxo.getVideoTracks()[0].onended = () => {
            if (id === sessao) fechar();
        };
        video.value.srcObject = fluxo;
        await video.value.play();
        if (id !== sessao) return;
        tela.value.width = video.value.videoWidth;
        tela.value.height = video.value.videoHeight;
        permiteVideo.value = !!(window.MediaRecorder && tela.value.captureStream);
        ativo.value = true;
        rastrear();
        desenhar(tela.value.getContext('2d'), imagem, performance.now());
    } catch (falha) {
        if (id !== sessao) return;
        encerrar();
        erro.value = !imagem.naturalWidth ? 'Não foi possível abrir a imagem desta peça.'
            : falha.name === 'NotAllowedError' ? 'Autorize o uso da câmera no navegador e tente novamente.'
            : 'Câmera indisponível. Verifique se está em uso em outro aplicativo.';
    }
}

onBeforeUnmount(encerrar);
</script>

<template>
    <button type="button" class="botao botao-contorno w-full" @click="abrir">
        <Icone nome="cabide" :tamanho="18" /> Experimentar com a câmera
    </button>
    <dialog
        ref="janela"
        aria-labelledby="titulo-provador"
        class="m-auto max-h-[95dvh] w-[94vw] max-w-3xl overflow-y-auto rounded-2xl bg-superficie p-4 text-texto backdrop:bg-black/65 sm:p-6"
        @cancel.prevent="fechar"
    >
        <header class="mb-3 flex items-center justify-between gap-3">
            <div>
                <h2 id="titulo-provador" class="font-titulos text-2xl font-semibold">Provador virtual</h2>
                <p class="text-sm text-texto-suave">{{ nome }}</p>
            </div>
            <button class="botao-icone" type="button" aria-label="Fechar provador" @click="fechar">
                <Icone nome="fechar" :tamanho="18" />
            </button>
        </header>
        <p class="mb-3 text-xs text-texto-suave">
            Simulação 2D sem previsão de tamanho ou caimento. A câmera e as capturas ficam no seu dispositivo.
        </p>
        <video ref="video" muted playsinline class="sr-only" />
        <p v-if="erro" role="alert" class="py-2 text-sm text-red-700">{{ erro }}</p>
        <p v-else class="mb-2 text-sm">{{ aviso }}</p>
        <div v-show="ativo" class="grid items-center gap-4 sm:grid-cols-[1fr_14rem]">
            <div class="min-w-0 rounded-xl bg-menu">
                <canvas
                    ref="tela"
                    aria-label="Prévia com a peça. Arraste para mover."
                    class="mx-auto block h-auto max-h-[50dvh] max-w-full touch-none cursor-move rounded-xl sm:max-h-[65dvh]"
                    @pointerdown="iniciarArrasto"
                    @pointermove="mover"
                />
            </div>
            <div class="grid gap-3 text-sm">
                <p v-if="!recorte" class="text-xs text-texto-suave">Prévia com a foto da galeria. O fundo da foto pode aparecer.</p>
                <label class="flex items-center gap-2">
                    <input v-model="automatico" type="checkbox" class="accent-marca-escura" @change="rastrear" />
                    Acompanhar movimentos
                </label>
                <label v-if="automatico">Região do corpo
                    <select v-model="regiao" class="campo" @change="centralizar">
                        <option value="ombros">Ombros</option>
                        <option value="quadril">Quadris</option>
                        <option value="pescoco">Pescoço</option>
                    </select>
                </label>
                <label class="grid gap-1">Tamanho da imagem
                    <input v-model.number="escala" type="range" min="15" max="250" class="w-full accent-marca-escura" />
                </label>
                <label class="grid gap-1">Opacidade
                    <input v-model.number="opacidade" type="range" min="10" max="100" class="w-full accent-marca-escura" />
                </label>
                <button type="button" class="underline underline-offset-4" @click="centralizar">Centralizar peça</button>
                <button type="button" class="botao botao-contorno" :disabled="gravando" @click="fotografar">Tirar foto</button>
                <button v-if="permiteVideo" type="button" class="botao botao-contorno" @click="gravar">
                    {{ gravando ? 'Parar gravação' : 'Gravar vídeo' }}
                </button>
                <p class="text-center text-xs text-texto-suave">{{ permiteVideo ? 'Vídeo sem áudio de até 30 segundos.' : 'Gravação indisponível neste navegador.' }}</p>
                <a v-if="arquivo" :href="arquivo.url" :download="arquivo.nome" class="botao botao-primario">Salvar no dispositivo</a>
            </div>
        </div>
    </dialog>
</template>
