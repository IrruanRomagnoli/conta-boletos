'use strict';
// Regras da linha digitável e do código de barras (as mesmas de src/boletos/codigo.php). Testes: tests/linha.test.js

/** 47 dígitos no formato impresso: 00000.00000 00000.000000 00000.000000 0 00000000000000 (aceita parcial). */
function formatarLinha(digitos) {
  const d = digitos.replace(/\D/g, '').slice(0, 47);
  const partes = [[0, 5, '.'], [5, 10, ' '], [10, 15, '.'], [15, 21, ' '], [21, 26, '.'], [26, 32, ' '], [32, 33, ' '], [33, 47, '']];
  let s = '';
  for (const [ini, fim, sep] of partes) {
    if (d.length <= ini) break;
    s += d.slice(ini, fim) + (d.length > fim ? sep : '');
  }
  return s;
}

function mod10(n) {
  let soma = 0;
  let peso = 2;
  for (let i = n.length - 1; i >= 0; i--) {
    const p = Number(n[i]) * peso;
    soma += p > 9 ? p - 9 : p;
    peso = peso === 2 ? 1 : 2;
  }
  return (10 - (soma % 10)) % 10;
}

/** Primeiro campo (1 a 3) com dígito verificador errado numa linha de 47 dígitos, ou null. */
function campoErrado(d) {
  const campos = [[1, 0, 9], [2, 10, 20], [3, 21, 31]];
  for (const [campo, ini, fim] of campos) if (mod10(d.slice(ini, fim)) !== Number(d[fim])) return campo;
  return null;
}

/** Código de barras de 44 dígitos com o dígito da posição 5 certo (módulo 11, pesos 2 a 9). */
function barrasValidas(b) {
  if (!/^\d{44}$/.test(b)) return false;
  const semDv = b.slice(0, 4) + b.slice(5);
  let soma = 0;
  let peso = 2;
  for (let i = semDv.length - 1; i >= 0; i--) {
    soma += Number(semDv[i]) * peso;
    peso = peso === 9 ? 2 : peso + 1;
  }
  const dv = 11 - (soma % 11);
  return Number(b[4]) === ([0, 10, 11].includes(dv) ? 1 : dv);
}

if (typeof module !== 'undefined') module.exports = { formatarLinha, campoErrado, barrasValidas };
