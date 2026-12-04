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

  // Linha digitável: só dígitos, formatada enquanto digita, até 47. O servidor confere tudo de novo ao salvar.
  const campo = $('linha');
  const digitos = (s) => s.replace(/\D/g, '');
  const avisarLinha = (texto) => {
    $('linha-erro').textContent = texto || '';
    $('linha-erro').hidden = !texto;
  };
  function escreverLinha(d, cursorDigitos) {
    campo.value = formatarLinha(d);
    let pos = 0;
    for (let n = 0; pos < campo.value.length && n < cursorDigitos; pos++) if (/\d/.test(campo.value[pos])) n++;
    campo.setSelectionRange(pos, pos);
  }
  async function conferirLinha() {
    const d = digitos(campo.value);
    const errado = d.length === 47 ? campoErrado(d) : null;
    avisarLinha(errado ? `O campo ${errado} tem um número errado. Confira os dígitos.` : '');
    if (d.length === 47 && !errado) aplicar(await postJson('/api/ler', { codigo: d }));
  }
  campo.addEventListener('paste', (e) => {
    const colado = digitos(e.clipboardData?.getData('text') ?? '');
    const total = digitos(campo.value.slice(0, campo.selectionStart) + campo.value.slice(campo.selectionEnd)).length + colado.length;
    if (total > 47) {
      e.preventDefault(); // não corta em silêncio: uma linha com dígito a mais é uma linha errada
      avisarLinha(`Foram lidos ${total} dígitos; o esperado é 47.`);
    }
  });
  campo.addEventListener('beforeinput', (e) => {
    const p = campo.selectionStart;
    if (e.inputType !== 'deleteContentBackward' || p !== campo.selectionEnd || p === 0 || /\d/.test(campo.value[p - 1])) return;
    e.preventDefault(); // backspace sobre ponto ou espaço: apaga também o dígito anterior
    const n = digitos(campo.value.slice(0, p)).length;
    const d = digitos(campo.value);
    escreverLinha(d.slice(0, Math.max(0, n - 1)) + d.slice(n), Math.max(0, n - 1));
    conferirLinha();
  });
  campo.addEventListener('input', () => {
    const antes = Math.min(47, digitos(campo.value.slice(0, campo.selectionStart)).length);
    escreverLinha(digitos(campo.value).slice(0, 47), antes);
    conferirLinha();
  });
  campo.addEventListener('blur', () => {
    const n = digitos(campo.value).length;
    if (n && n !== 47) avisarLinha(`Foram lidos ${n} dígitos; o esperado é 47.`);
  });
  campo.value = formatarLinha(campo.value);

  // Com câmera ao vivo, o botão abre o leitor; sem ela (permissão negada, celular antigo), fica a foto.
  let aoVivo = !!navigator.mediaDevices?.getUserMedia;
  $('botao-camera').addEventListener('click', (e) => {
    if (!aoVivo) return;
    e.preventDefault();
    abrirScanner();
  });
  $('scanner-voltar').addEventListener('click', () => fecharScanner());
  $('scanner-manual').addEventListener('click', () => {
    fecharScanner();
    $('linha').focus();
  });
  let leitura = null; // { stream, parar }
  // Depois do resto do script carregar (carregarScript é definido mais abaixo).
  if (aoVivo && $('scanner').dataset.abrir) setTimeout(() => abrirScanner(true));
  async function abrirScanner(automatico = false) {
    try {
      const [stream] = await Promise.all([
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false }),
        carregarScript('/assets/vendor/zxing.min.js'),
      ]);
      $('scanner').hidden = false;
      $('scanner-dica').textContent = 'Deite o celular e aproxime do código de barras';
      $('scanner-video').srcObject = stream;
      await $('scanner-video').play();
      leitura = { stream, parar: false };
      procurar(leitura);
    } catch (erro) {
      console.error(erro);
      fecharScanner();
      aoVivo = false; // o próximo toque abre a câmera de fotos, como antes
      if (!automatico) mostrar(['Não deu para abrir a câmera ao vivo. Toque de novo em "Ler boleto com a câmera" para tirar uma foto.']);
    }
  }

  function fecharScanner() {
    if (leitura) {
      leitura.parar = true;
      leitura.stream.getTracks().forEach((t) => t.stop());
      leitura = null;
    }
    $('scanner').hidden = true;
  }

  async function procurar(l) {
    const video = $('scanner-video');
    const dica = (t) => ($('scanner-dica').textContent = t);
    const limite = setTimeout(() => !l.parar && dica('Não consegui ler. Tente aproximar ou centralizar o código de barras.'), 15000);
    for (let volta = 0; !l.parar; volta++) {
      // Quase sempre só a moldura, em resolução cheia; de vez em quando a imagem toda, também deitada.
      const quadro = volta % 4 === 3 ? quadroDoVideo(video, 1600) : areaDaMoldura(video, $('scanner').querySelector('.scanner-moldura'));
      const codigo = quadro && (lerCodigoDeBarras(quadro) ?? (volta % 4 === 3 ? lerCodigoDeBarras(girar(quadro)) : null));
      if (codigo && !barrasValidas(codigo)) dica('O código veio com um número errado. Continue apontando para o código.');
      if (codigo && barrasValidas(codigo) && !l.parar) {
        const r = await postJson('/api/ler', { codigo });
        if (!r.erro && !l.parar) {
          clearTimeout(limite);
          navigator.vibrate?.(50); // o Safari do iPhone não deixa site vibrar; no Android funciona
          const inteiro = quadroDoVideo(video, 2000); // o nome do beneficiário fica fora da moldura
          fecharScanner();
          aplicar(r);
          lerBeneficiario(inteiro ?? quadro, codigo);
          return;
        }
      }
      await new Promise((ok) => setTimeout(ok, 80));
    }
    clearTimeout(limite);
  }

  // O código não traz o beneficiário: tenta ler o texto do mesmo quadro. Sem certeza, o campo fica vazio.
  // Soma aos avisos da leitura (ex.: data distante) em vez de trocá-los.
  const pedirBeneficiario = () =>
    $('leitura').prepend(Object.assign(document.createElement('p'), { textContent: 'Código lido. Digite o beneficiário (quem recebe).' }));

  async function lerBeneficiario(quadro, codigo) {
    if ($('beneficiario').value) return;
    try {
      await carregarScript('/assets/vendor/tesseract/tesseract.min.js');
      const r = await postJson('/api/ler', { codigo, linhas: await lerTexto(quadro) });
      if (r.beneficiario && !$('beneficiario').value) $('beneficiario').value = r.beneficiario;
      else pedirBeneficiario();
    } catch (erro) {
      console.error(erro);
      pedirBeneficiario();
    }
  }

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

/** Quadro atual da câmera num canvas, reduzido para a leitura ficar rápida. */
function quadroDoVideo(video, maxLado) {
  if (!video.videoWidth) return null;
  const escala = Math.min(1, maxLado / Math.max(video.videoWidth, video.videoHeight));
  const c = document.createElement('canvas');
  c.width = Math.round(video.videoWidth * escala);
  c.height = Math.round(video.videoHeight * escala);
  c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
  return c;
}

/** Pedaço do vídeo que aparece dentro da moldura (com folga), sem reduzir: as barras finas não se perdem. */
function areaDaMoldura(video, moldura) {
  if (!video.videoWidth) return null;
  const v = video.getBoundingClientRect();
  const m = moldura.getBoundingClientRect();
  const escala = Math.max(v.width / video.videoWidth, v.height / video.videoHeight); // object-fit: cover
  const ox = (v.width - video.videoWidth * escala) / 2;
  const oy = (v.height - video.videoHeight * escala) / 2;
  const folga = m.height * 0.25;
  const x = Math.max(0, (m.left - v.left - ox - folga) / escala);
  const y = Math.max(0, (m.top - v.top - oy - folga) / escala);
  const w = Math.min(video.videoWidth - x, (m.width + 2 * folga) / escala);
  const h = Math.min(video.videoHeight - y, (m.height + 2 * folga) / escala);
  const c = document.createElement('canvas');
  c.width = Math.round(w);
  c.height = Math.round(h);
  c.getContext('2d').drawImage(video, x, y, w, h, 0, 0, c.width, c.height);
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
  // Leitor só de ITF: o MultiFormatReader.decode() descarta as dicas e tenta QR, Aztec etc. em cada quadro.
  const dicas = new Map([
    [Z.DecodeHintType.ALLOWED_LENGTHS, [44]], // o padrão do leitor só aceita até 14
    [Z.DecodeHintType.TRY_HARDER, true],
  ]);
  try {
    const fonte = new Z.HTMLCanvasElementLuminanceSource(canvas);
    return new Z.ITFReader().decode(new Z.BinaryBitmap(new Z.HybridBinarizer(fonte)), dicas).getText();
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
