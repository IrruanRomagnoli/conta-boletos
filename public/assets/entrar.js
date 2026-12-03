'use strict';
// Login pelo Firebase (só login). Depois de entrar, manda o token ao servidor, que confere
// a assinatura e abre a sessão do site. Razões e boletos nunca passam pelo Firebase.

const config = JSON.parse(document.getElementById('firebase-config').dataset.config);
firebase.initializeApp(config);
const auth = firebase.auth();
auth.languageCode = 'pt-BR'; // e-mails do Firebase (ex.: redefinir senha) em português

const erro = document.getElementById('auth-erro');
const ok = document.getElementById('auth-ok');
const mostrarErro = (texto) => {
  ok && (ok.hidden = true);
  erro.textContent = texto;
  erro.hidden = false;
  erro.scrollIntoView({ block: 'center', behavior: 'smooth' });
};

const MENSAGENS = {
  'auth/invalid-credential': 'E-mail ou senha incorretos.',
  'auth/wrong-password': 'E-mail ou senha incorretos.',
  'auth/user-not-found': 'E-mail ou senha incorretos.',
  'auth/invalid-email': 'Digite um e-mail válido.',
  'auth/email-already-in-use': 'Já existe uma conta com este e-mail. Toque em “Entrar”.',
  'auth/weak-password': 'A senha precisa ter pelo menos 8 caracteres.',
  'auth/too-many-requests': 'Muitas tentativas. Espere alguns minutos e tente de novo.',
  'auth/network-request-failed': 'Sem internet. Confira a conexão e tente de novo.',
  'auth/popup-blocked': 'O iPhone bloqueou a janela de login. Tente de novo, ou entre com e-mail e senha.',
  'auth/popup-closed-by-user': 'A janela de login foi fechada antes de terminar.',
  'auth/cancelled-popup-request': 'A janela de login foi fechada antes de terminar.',
  'auth/account-exists-with-different-credential': 'Este e-mail já tem conta com outra forma de entrar. Use a forma que você usou antes.',
  'auth/operation-not-supported-in-this-environment': 'Este jeito de entrar não funciona aqui. Entre com e-mail e senha.',
};
const traduzir = (e) => MENSAGENS[e && e.code] || 'Não deu para entrar. Tente de novo.';

/** Troca o login do Firebase pela sessão do site. */
async function abrirSessao(usuario, nome = '') {
  const token = await usuario.getIdToken();
  const r = await fetch('/api/entrar', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF': document.body.dataset.csrf },
    body: JSON.stringify({ token, nome }),
  });
  const dados = await r.json().catch(() => ({}));
  await auth.signOut(); // o site guarda a própria sessão; o Firebase não precisa lembrar de nada
  if (!r.ok) throw Object.assign(new Error(dados.erro), { mensagem: dados.erro });
  location.href = '/';
}

async function tentar(acao) {
  const botoes = document.querySelectorAll('.auth-cartao button');
  botoes.forEach((b) => (b.disabled = true));
  try {
    await acao();
  } catch (e) {
    console.error(e);
    mostrarErro(e.mensagem || traduzir(e));
    botoes.forEach((b) => (b.disabled = false));
  }
}

// Google e Apple por janela (popup): o Firebase recomenda no Safari, que bloqueia o login por redirecionamento.
document.querySelectorAll('[data-provedor]').forEach((botao) =>
  botao.addEventListener('click', () => tentar(async () => {
    let provedor;
    if (botao.dataset.provedor === 'apple') {
      provedor = new firebase.auth.OAuthProvider('apple.com');
      provedor.addScope('email');
      provedor.addScope('name');
    } else {
      provedor = new firebase.auth.GoogleAuthProvider();
      provedor.setCustomParameters({ prompt: 'select_account' }); // deixa escolher a conta
    }
    const { user } = await auth.signInWithPopup(provedor);
    await abrirSessao(user);
  })));

document.getElementById('form-entrar')?.addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  tentar(async () => {
    const { user } = await auth.signInWithEmailAndPassword(f.email.value.trim(), f.senha.value);
    await abrirSessao(user);
  });
});

document.getElementById('form-cadastro')?.addEventListener('submit', (e) => {
  e.preventDefault();
  const f = e.target;
  if (f.senha.value !== f.senha2.value) return mostrarErro('As duas senhas não são iguais.');
  tentar(async () => {
    const { user } = await auth.createUserWithEmailAndPassword(f.email.value.trim(), f.senha.value);
    await user.updateProfile({ displayName: f.nome.value.trim() });
    await abrirSessao(user, f.nome.value.trim());
  });
});

document.getElementById('esqueci')?.addEventListener('click', () => {
  const email = document.getElementById('email').value.trim();
  if (!email) return mostrarErro('Digite seu e-mail no campo acima e toque de novo em “Esqueci minha senha”.');
  tentar(async () => {
    await auth.sendPasswordResetEmail(email);
    erro.hidden = true;
    ok.textContent = `Se existir uma conta com ${email}, enviamos um e-mail com o link para criar uma senha nova. Confira também o spam.`;
    ok.hidden = false;
    document.querySelectorAll('.auth-cartao button').forEach((b) => (b.disabled = false));
  });
});
