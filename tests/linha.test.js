// Testes das regras da linha digitável no navegador: node tests/linha.test.js
const assert = require('node:assert/strict');
const { formatarLinha, campoErrado, barrasValidas } = require('../public/assets/linha.js');
let total = 0;
const t = (nome, f) => { f(); total++; };

const exemplo = '75690.32290 36201.741653 60000.056220 1 31803010991104';
const digitos = exemplo.replace(/\D/g, '');
t('formata 47 dígitos no padrão 5.5 5.6 5.6 1 14', () => assert.equal(formatarLinha(digitos), exemplo));
t('formata enquanto digita, sem separador no fim', () => {
  assert.equal(formatarLinha('75690'), '75690');
  assert.equal(formatarLinha('756903'), '75690.3');
  assert.equal(formatarLinha('7569032290'), '75690.32290');
  assert.equal(formatarLinha('75690322903'), '75690.32290 3');
});
t('colar com pontos, espaços e letras: só os dígitos', () => assert.equal(formatarLinha(' 75690.32290-36201 741653x60000.056220 1 31803010991104 '), exemplo));
t('limite de 47 dígitos', () => assert.equal(formatarLinha(digitos + '999').replace(/\D/g, '').length, 47));
t('campos 1 a 3 certos', () => assert.equal(campoErrado(digitos), null));
for (const [campo, pos] of [[1, 9], [2, 20], [3, 31]]) {
  t(`aponta o campo ${campo} errado`, () => {
    const errada = digitos.slice(0, pos) + ((Number(digitos[pos]) + 1) % 10) + digitos.slice(pos + 1);
    assert.equal(campoErrado(errada), campo);
  });
}
const barras = '34199165600000150751234567890123456789012345';
t('código de barras com dígito da posição 5 certo', () => assert.equal(barrasValidas(barras), true));
t('dígito da posição 5 errado é recusado', () => assert.equal(barrasValidas(barras.slice(0, 4) + '8' + barras.slice(5)), false));
t('outro tamanho é recusado', () => {
  assert.equal(barrasValidas(barras.slice(0, 43)), false);
  assert.equal(barrasValidas(barras + '1'), false);
});
console.log(`Todos os ${total} testes da linha digitável (navegador) passaram.`);
