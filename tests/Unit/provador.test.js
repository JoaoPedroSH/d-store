import assert from 'node:assert/strict';
import test from 'node:test';
import { posicionarPeca, regiaoInicial, suavizar } from '../../resources/js/utilitarios/provador.js';

test('a imagem acompanha a direção espelhada da câmera frontal', () => {
    const pontos = [];
    pontos[11] = { x: 0.1, y: 0.3, visibility: 1 };
    pontos[12] = { x: 0.5, y: 0.3, visibility: 1 };
    const base = posicionarPeca(pontos, 'ombros', 1000, 800);
    assert.equal(base.x, 700);
    assert.equal(base.angulo, 0);
    assert.equal(base.largura, 544);
    assert.equal(posicionarPeca(pontos, 'pescoco', 1000, 800).largura, 200);

    pontos[11].x += 0.1;
    pontos[12].x += 0.1;
    const proxima = posicionarPeca(pontos, 'ombros', 1000, 800);
    assert.equal(proxima.x, 600);
    assert.equal(suavizar(base, proxima).x, 655);
});

test('saias acompanham quadris visíveis e ignoram pontos ausentes ou incertos', () => {
    assert.equal(regiaoInicial('saias'), 'quadril');
    assert.equal(regiaoInicial('colares'), 'pescoco');
    assert.equal(regiaoInicial('vestidos'), 'ombros');
    const pontos = [];
    assert.equal(posicionarPeca(pontos, 'quadril', 500, 800), null);
    pontos[23] = { x: 0.4, y: 0.6, visibility: 0.2 };
    pontos[24] = { x: 0.6, y: 0.6, visibility: 1 };
    assert.equal(posicionarPeca(pontos, 'quadril', 500, 800), null);
    pontos[23].visibility = 1;
    assert.equal(posicionarPeca(pontos, 'quadril', 500, 800).x, 250);
});
