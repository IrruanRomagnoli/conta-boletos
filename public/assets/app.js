'use strict';
// Conta Boletos: câmera + OCR no celular (a foto não sai do aparelho), avisos e pequenos ajustes de tela.

const csrf = document.body.dataset.csrf;
const postJson = (url, dados) => fetch(url, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf },
  body: JSON.stringify(dados),
}).then((r) => r.json());

// Pede confirmação antes de ações sem volta (ex.: "Remover").
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-confirmar]');
  if (b && !confirm(b.dataset.confirmar)) e.preventDefault();
});

// Beneficiários usados antes: um toque preenche o campo.
document.addEventListener('click', (e) => {
  const c = e.target.closest('[data-beneficiario]');
  if (c) document.getElementById('beneficiario').value = c.dataset.beneficiario;
});

if (document.getElementById('form-boleto')) iniciarNovoBoleto();
if (document.getElementById('avisos')) iniciarAvisos().catch(console.error);

function iniciarNovoBoleto() {
  const $ = (id) => document.getElementById(id);
  const mostrar = (textos) =>
    $('leitura').replaceChildren(...textos.map((t) => Object.assign(document.createElement('p'), { textContent: t })));

  function aplicar(r) {
    if (r.beneficiario) $('beneficiario').value = r.beneficiario;
    if (r.linha) {
      $('linha').value = r.linha;
      $('banco').textContent = r.banco;
    }
    if (r.valor) $('valor').value = r.valor;
    if (r.vencimento) {
      $('vencimento').value = r.vencimento;
      atualizarEfetivo();
    }
    mostrar([...(r.avisos || []), ...(r.erro ? [r.erro] : [])]);
  }

  async function atualizarEfetivo() {
    const dia = $('vencimento').value;
    const aviso = $('aviso-efetivo');
    if (!dia) return (aviso.hidden = true);
    const r = await fetch('/api/pagamento-efetivo?data=' + encodeURIComponent(dia)).then((x) => x.json());
    aviso.hidden = !r.motivo;
    if (r.motivo) aviso.textContent = `O vencimento cai em ${r.motivo}. Data de pagamento efetiva: ${r.efetiva} (próximo dia útil).`;
  }

  $('vencimento').addEventListener('change', atualizarEfetivo);
  atualizarEfetivo();

  $('linha').addEventListener('input', async () => {
    const n = $('linha').value.replace(/\D/g, '').length;
    if (n === 44 || n === 47) aplicar(await postJson('/api/ler', { codigo: $('linha').value }));
  });

  $('foto').addEventListener('change', async () => {
    const arquivo = $('foto').files[0];
    if (!arquivo) return;
    mostrar(['Lendo o boleto… isso pode levar alguns segundos.']);
    try {
      aplicar(await lerFoto(arquivo));
    } catch (erro) {
      console.error(erro);
      mostrar(['Não deu para ler a foto. Tente de novo, com mais luz, ou digite os dados.']);
    }
    $('foto').value = '';
  });
}

async function lerFoto(arquivo) {
  await Promise.all([carregarScript('/assets/vendor/zxing.min.js'), carregarScript('/assets/vendor/tesseract/tesseract.min.js')]);
  const canvas = await imagemEmCanvas(arquivo, 2000);
  const codigo = lerCodigoDeBarras(canvas) ?? lerCodigoDeBarras(girar(canvas));
  const linhas = await lerTexto(canvas);
  return postJson('/api/ler', { codigo, linhas });
}

const scripts = {};
function carregarScript(src) {
  return (scripts[src] ??= new Promise((ok, falha) => {
    const s = Object.assign(document.createElement('script'), { src, onload: ok, onerror: falha });
    document.head.append(s);
  }));
}

/** Foto reduzida (fotos de 12 MP deixam a leitura lenta), já na orientação certa. */
async function imagemEmCanvas(arquivo, maxLado) {
  const img = await createImageBitmap(arquivo, { imageOrientation: 'from-image' });
  const escala = Math.min(1, maxLado / Math.max(img.width, img.height));
  const c = document.createElement('canvas');
  c.width = Math.round(img.width * escala);
  c.height = Math.round(img.height * escala);
  c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
  return c;
}

function girar(canvas) {
  const c = document.createElement('canvas');
  c.width = canvas.height;
  c.height = canvas.width;
  const ctx = c.getContext('2d');
  ctx.translate(c.width, 0);
  ctx.rotate(Math.PI / 2);
  ctx.drawImage(canvas, 0, 0);
  return c;
}

/** Código de barras do boleto: Intercalado 2 de 5 (ITF) com 44 dígitos. */
function lerCodigoDeBarras(canvas) {
  const Z = window.ZXing;
  const leitor = new Z.MultiFormatReader();
  leitor.setHints(new Map([
    [Z.DecodeHintType.POSSIBLE_FORMATS, [Z.BarcodeFormat.ITF]],
    [Z.DecodeHintType.ALLOWED_LENGTHS, [44]], // o padrão do leitor só aceita até 14
    [Z.DecodeHintType.TRY_HARDER, true],
  ]));
  try {
    const fonte = new Z.HTMLCanvasElementLuminanceSource(canvas);
    return leitor.decode(new Z.BinaryBitmap(new Z.HybridBinarizer(fonte))).getText();
  } catch {
    return null;
  }
}

async function lerTexto(canvas) {
  const base = '/assets/vendor/tesseract';
  const worker = await Tesseract.createWorker('por', 1, {
    workerPath: `${base}/worker.min.js`,
    corePath: `${base}/core`,
    langPath: `${base}/lang`,
    workerBlobURL: false,
  });
  try {
    const { data } = await worker.recognize(canvas);
    return data.text.split('\n').map((l) => l.trim()).filter(Boolean);
  } finally {
    await worker.terminate();
  }
}

// ---------- Avisos (Web Push) ----------
async function iniciarAvisos() {
  if (!('serviceWorker' in navigator)) return;
  const caixa = document.getElementById('avisos');
  const texto = document.getElementById('avisos-texto');
  const botao = document.getElementById('ativar-avisos');
  const chave = document.body.dataset.chavePush;
  await navigator.serviceWorker.register('/sw.js');

  const ios = /iPhone|iPad/.test(navigator.userAgent);
  const naTelaDeInicio = navigator.standalone || matchMedia('(display-mode: standalone)').matches;
  if (!('PushManager' in window) || !chave) {
    if (ios && !naTelaDeInicio) {
      caixa.hidden = false;
      botao.hidden = true;
      texto.textContent = 'Para receber aviso no dia de pagar: toque em Compartilhar e depois em “Adicionar à Tela de Início”. Abra o app pelo ícone.';
    }
    return;
  }
  const reg = await navigator.serviceWorker.ready;
  const atual = await reg.pushManager.getSubscription();
  if (atual && Notification.permission === 'granted') {
    await postJson('/api/push', atual.toJSON()); // garante que o servidor tem a inscrição
    return;
  }
  if (Notification.permission === 'denied') return;
  caixa.hidden = false;
  botao.addEventListener('click', async () => {
    if ((await Notification.requestPermission()) !== 'granted') {
      texto.textContent = 'Os avisos não foram permitidos. Dá para ativar depois nos Ajustes do iPhone.';
      botao.hidden = true;
      return;
    }
    const inscricao = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64UrlParaBytes(chave) });
    await postJson('/api/push', inscricao.toJSON());
    texto.textContent = 'Avisos ativados. Você recebe um aviso às 8h nos dias de pagar.';
    botao.hidden = true;
  });
}

function base64UrlParaBytes(s) {
  const b64 = (s + '='.repeat((4 - (s.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
  return Uint8Array.from(atob(b64), (c) => c.charCodeAt(0));
}
