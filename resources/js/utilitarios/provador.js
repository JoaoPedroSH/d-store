export function regiaoInicial(categoria = '') {
    if (/calca|short|saia|legging|bermuda|calcinha/.test(categoria)) return 'quadril';
    if (/colar|semijoia|corrente/.test(categoria)) return 'pescoco';
    return 'ombros';
}

// A câmera frontal aparece espelhada, mas os pontos chegam nas coordenadas originais.
export function posicionarPeca(pontos, regiao, largura, altura) {
    const inferior = regiao === 'quadril';
    const colar = regiao === 'pescoco';
    const par = inferior ? [pontos[23], pontos[24]] : [pontos[11], pontos[12]];
    if (par.some((p) => !p || p.visibility < 0.55)) return null;

    const [a, b] = par.map((p) => ({ x: (1 - p.x) * largura, y: p.y * altura })).sort((p, q) => p.x - q.x);
    const distancia = Math.hypot(b.x - a.x, b.y - a.y);
    if (distancia < largura * 0.05) return null;

    return {
        x: (a.x + b.x) / 2,
        y: (a.y + b.y) / 2 - distancia * (inferior ? 0.4 : 0.18),
        largura: distancia * (inferior ? 1.65 : colar ? 0.5 : 1.36),
        angulo: Math.atan2(b.y - a.y, b.x - a.x),
    };
}

export function suavizar(anterior, atual) {
    if (!anterior) return atual;
    return Object.fromEntries(Object.entries(atual).map(([k, valor]) => [k, anterior[k] * 0.55 + valor * 0.45]));
}
