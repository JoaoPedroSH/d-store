const formatadorMoeda = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

const formatadorNumero = new Intl.NumberFormat('pt-BR');

export function moeda(valor) {
    return formatadorMoeda.format(Number(valor ?? 0));
}

export function numero(valor) {
    return formatadorNumero.format(Number(valor ?? 0));
}

export function data(valor) {
    if (!valor) {
        return '—';
    }

    const parsed = new Date(`${valor}T12:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return valor;
    }

    return new Intl.DateTimeFormat('pt-BR').format(parsed);
}

export function iniciais(nome) {
    return (nome ?? '')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((parte) => parte.charAt(0).toUpperCase())
        .join('');
}

export function slugFonte(fonte) {
    return (fonte ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)/g, '');
}

export function linkWhatsApp(numero, mensagem = '') {
    const digitos = (numero ?? '').replace(/\D+/g, '');

    if (!digitos) {
        return null;
    }

    const completo = digitos.startsWith('55') ? digitos : `55${digitos}`;

    return `https://wa.me/${completo}${mensagem ? `?text=${encodeURIComponent(mensagem)}` : ''}`;
}

export function estiloDoTema(tema = {}) {
    return {
        '--cor-fundo': tema.fundo,
        '--cor-superficie': tema.superficie,
        '--cor-primaria': tema.primaria,
        '--cor-primaria-escura': tema.primaria_escura,
        '--cor-destaque': tema.destaque,
        '--cor-texto': tema.texto,
        '--cor-texto-suave': tema.texto_suave,
        '--cor-menu': tema.menu,
        '--fonte-titulos-escolhida': tema.fonte_titulos && `var(--font-${slugFonte(tema.fonte_titulos)})`,
        '--fonte-texto-escolhida': tema.fonte_texto && `var(--font-${slugFonte(tema.fonte_texto)})`,
    };
}
