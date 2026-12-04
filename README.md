# Conta Boletos

**Organizador de boletos para famílias, que funciona em qualquer aparelho com navegador: celular (iPhone ou Android), tablet ou computador.** Pensado para ser simples no celular, onde se fotografa o boleto. Em produção em **[contaboletos.com](https://contaboletos.com)**.

Fiz este app para a minha mãe: ela paga boletos de várias pessoas da família e precisava saber, de um jeito fácil, **quanto pagar hoje, quanto vence na semana e o que já foi pago no mês**, sem esquecer nenhum. Ela fotografa o boleto, o app lê o código e o beneficiário, e no dia do pagamento chega um aviso no celular.

<p align="center">
  <img src="docs/telas/inicio.png" width="200" alt="Tela inicial: total dos próximos 7 dias e lista de pessoas">
  <img src="docs/telas/razao.png" width="200" alt="Boletos de uma pessoa, com o que foi pago no mês">
  <img src="docs/telas/calendario.png" width="200" alt="Calendário com os dias de pagamento">
  <img src="docs/telas/novo-boleto.png" width="200" alt="Novo boleto, com leitura pela câmera">
</p>

## O que ele faz

- **Leitura do boleto pela câmera ao vivo**, no próprio aparelho: o código de barras (ZXing, só o formato ITF do boleto) é procurado várias vezes por segundo até ser achado, e texto (OCR com Tesseract, em português) para achar a linha digitável e o beneficiário. A foto **nunca sai do aparelho**.
- **Validação do código do boleto** pelas regras FEBRABAN: dígitos verificadores (módulo 10 e 11) e o fator de vencimento, inclusive o reinício de 22/02/2025.
- **Data de pagamento real:** vencimento em fim de semana ou feriado vai para o próximo dia útil, com feriados nacionais e móveis (Carnaval, Sexta-feira Santa, Corpus Christi).
- **Resumo do que importa:** total de hoje, da próxima segunda (que acumula sábado e domingo) e dos próximos 7 dias; calendário com soma de vários dias; quanto foi pago em cada mês.
- **Avisos no dia do pagamento** (Web Push).
- **Instalável como app** (PWA) na tela inicial do celular ou no computador, sem loja de aplicativos; também funciona direto no navegador, sem instalar.
- **Login com Google ou e-mail e senha** (Firebase Authentication), com "Esqueci minha senha".

## Decisões técnicas

| Decisão | Por quê |
|---|---|
| **PHP 8 + MySQL, sem framework** | Roda em qualquer hospedagem compartilhada barata; o app é pequeno e não precisava de mais camadas. |
| **PWA em vez de app nativo** | Um único código roda em qualquer aparelho com navegador (celular, tablet e computador), sem publicar em loja (a App Store exige conta paga). Comecei uma versão nativa em Flutter antes de mudar de abordagem. |
| **Firebase só para o login** | Os dados financeiros ficam no meu banco. O navegador entrega um token do Firebase e o **servidor confere a assinatura RS256** com as chaves públicas do Google, além de projeto, emissor e validade. |
| **Leitura e OCR no aparelho** | Privacidade (a foto não é enviada) e custo zero de servidor. |
| **Dinheiro em centavos (inteiros)** | Sem erro de arredondamento nas somas. |

## Segurança

Como são dados financeiros, segurança teve teste próprio:

- **201 testes automatizados:** 107 de regras e 11 da linha digitável no navegador (datas, feriados, código do boleto, somas, login) e **83 de segurança** que sobem um servidor de verdade e atacam o site com duas contas, tentando ver, pagar, apagar e criar boletos uma da outra.
- Os testes cobrem: acesso sem login, **IDOR** (acessar dados de outra conta pelo número), **CSRF**, **SQL injection**, **XSS**, tokens forjados (inclusive `alg: none`), fixação de sessão, vazamento de arquivos internos, cache e cookies.
- Toda consulta ao banco filtra pelo dono dos dados; consultas preparadas (PDO); CSP restrita, HSTS, cookies `Secure`/`HttpOnly`/`SameSite`, páginas com dados marcadas `no-store`.
- Em produção: só a pasta `public/` é servida, configuração legível só pelo dono, usuário do banco restrito ao `localhost`, backup diário que **falha em voz alta** (e foi testado restaurando).

## Tecnologias

PHP 8.3 · MySQL · JavaScript (sem framework) · Firebase Authentication · Web Push (VAPID) · ZXing · Tesseract.js · PWA/Service Worker · Composer

---

## English summary

**Conta Boletos** is a family bill organizer for Brazilian *boletos* (bank payment slips), built for my mother and running in production at [contaboletos.com](https://contaboletos.com). It works on any device with a browser (iPhone, Android, tablet or desktop) and installs as a PWA. Written in plain PHP 8 + MySQL and vanilla JavaScript.

- Live on-device scanning: barcode (ZXing, ITF only, decoded continuously from the camera stream) and Portuguese OCR (Tesseract.js) to extract the payment code and payee; photos never leave the phone.
- Payment-code validation following FEBRABAN rules (mod-10/mod-11 check digits, due-date factor incl. the 2025 reset), and business-day rules with national and movable holidays.
- Daily push reminders (Web Push), monthly "paid" summary, multi-day calendar totals.
- Firebase is used **only for authentication**: the server verifies the Firebase ID token's RS256 signature, audience, issuer and expiry, then opens its own session; all financial data stays in MySQL.
- **201 automated tests**, including **83 HTTP security tests** that spin up a real server and attack it with two accounts (IDOR, CSRF, SQL injection, XSS, forged tokens incl. `alg: none`, session fixation, file exposure, caching).

---

# Documentação técnica

Requisitos: PHP 8.2+ (com pdo_mysql, curl, openssl, mbstring), MySQL 8+, Composer. Na hospedagem também é preciso **HTTPS** (os navegadores só liberam câmera e avisos com HTTPS) e **cron**.

## Rodar localmente

```sh
git clone https://github.com/IrruanRomagnoli/conta-boletos.git
cd conta-boletos
composer install
cp config.exemplo.php config.php      # ajuste usuário e senha do MySQL e o Firebase
php bin/criar_banco.php               # cria o banco "conta_boletos" e as tabelas
php bin/gerar_chaves_push.php         # copie as duas chaves para 'push' no config.php (só uma vez)
php -S localhost:8000 -t public public/index.php
```

Abra http://localhost:8000. Para ver como no celular, use o modo de dispositivo móvel das ferramentas de desenvolvedor do navegador, ou o simulador do iPhone (Xcode) e o emulador do Android (Android Studio), que também acessam o computador.

Testes (regras, banco, segurança entre usuários e token do Firebase): `php tests/rodar.php`

Testes da linha digitável no navegador (formatação, 47 dígitos, campos, código de barras): `node tests/linha.test.js`

Testes de segurança pelo site: `php tests/seguranca.php`. Sobem um servidor próprio na porta 8765, com o banco de teste, e atacam o site com duas contas (mãe e avó). Conferem:
- sem login, nada aparece;
- uma conta não vê, paga, apaga nem adiciona boletos na outra;
- CSRF, SQL injection e XSS;
- arquivos internos não são servidos;
- cache, cookie e cabeçalhos;
- sair encerra a sessão de verdade;
- os avisos não trazem dado de outra pessoa.

Rode os testes de segurança antes de publicar qualquer mudança.

## Login (Firebase Authentication)

O Firebase cuida **só do login**: e-mail e senha, Google, Apple e "Esqueci minha senha". Razões e boletos ficam no MySQL e nunca passam pelo Firebase. Depois do login, o navegador manda ao PHP o token do Firebase. O PHP confere a assinatura com as chaves públicas do Google, além do projeto e da validade, e abre a sessão do site.

1. Em https://console.firebase.google.com, crie um projeto. Pode desativar o Google Analytics.
2. **Authentication › Primeiros passos › Método de login**: ative **E-mail/senha** e **Google**.
3. **Configurações do projeto › Seus apps › Web (`</>`)**: registre o app e copie `apiKey`, `authDomain`, `projectId` e `appId` para `firebase` no `config.php`.
4. **Authentication › Configurações › Domínios autorizados**: o `localhost` já vem incluído. Na hospedagem, acrescente o seu domínio.
5. Opcional: em **Authentication › Modelos**, ajuste o e-mail de redefinição de senha.

**Apple:** exige a conta paga do Apple Developer Program, mesmo pelo Firebase. Ative "Apple" em Método de login e siga as instruções do próprio Firebase: Services ID, chave `.p8` e a Return URL que o Firebase mostra. Depois, acrescente `'apple'` em `firebase.provedores` no `config.php`.

Google e Apple usam **janela (popup)**. O Firebase recomenda esse jeito no Safari, porque o Safari bloqueia o login por redirecionamento. O plano gratuito (Spark) do Firebase cobre e-mail e senha, Google e Apple.

## Publicar na hospedagem

1. Envie a pasta inteira. Aponte o domínio (document root) para a pasta `public/`. Se não der, peça ao suporte da hospedagem.
2. Rode `composer install --no-dev` no servidor, ou envie a pasta `vendor/` junto.
3. Crie o `config.php` no servidor com `url_base` em `https://`, os dados do MySQL da hospedagem e as chaves de push.
4. Rode `php bin/criar_banco.php` uma vez.
5. No painel da hospedagem, agende o cron às 8h de Brasília (se o servidor estiver em UTC, use a hora 11):
   `0 8 * * * php /caminho/conta_boletos_web/bin/enviar_avisos.php`
   Agende também o backup diário do banco, às 3h:
   `0 3 * * * /bin/bash /caminho/conta_boletos_web/bin/backup_banco.sh`
   É bash, e não PHP, porque o PHP de hospedagens compartilhadas como a Hostinger não pode rodar comandos. Ele grava `backups/AAAA-MM-DD.sql.gz` fora da pasta pública, legível só pelo dono, e guarda os últimos 14 dias. Se o backup falhar, nenhum arquivo é guardado e o cron recebe erro. Para restaurar: `gunzip -c backups/ARQUIVO.sql.gz | mysql -u USUARIO -p BANCO`.
   O `public/.htaccess` já manda todo acesso `http://` para `https://`.
6. Use direto no navegador de qualquer aparelho, ou instale como app e toque em **Ativar avisos** abrindo pelo ícone:
   - **iPhone:** no Safari, **Compartilhar › Adicionar à Tela de Início**.
   - **Android:** no Chrome, **menu (⋮) › Instalar app** (ou "Adicionar à tela inicial").
   - **Computador:** no Chrome ou Edge, ícone de instalar na barra de endereço (ou menu › Instalar Conta Boletos).

O `.htaccess` em `public/` já manda as rotas para o `index.php` no Apache. Nunca coloque o `config.php` dentro de `public/`.

## Organização

```
public/            index.php (rotas), app.js (câmera/OCR/avisos), app.css, sw.js, manifest, ícones
public/assets/vendor/  ZXing (código de barras), Tesseract (OCR, português) e Firebase Auth, servidos pelo próprio site
src/comum/         datas e feriados (dados), formatos (R$), banco, layout
src/auth/          login pelo Firebase (confere o token no servidor) e contas do site
src/razoes/        tela principal, adicionar razão, detalhe (selecionar, pagar, remover, "Pago no mês")
src/boletos/       código de barras/linha digitável, OCR do beneficiário, somas, novo boleto
src/calendario/    calendário com vários dias
src/notificacoes/  avisos (Web Push)
bin/               criar banco, gerar chaves, enviar avisos e backup diário (cron)
tests/rodar.php    testes
tests/seguranca.php  testes de segurança pelo site (HTTP)
```

## Regras

Todas com testes automatizados:
- **Pagamento efetivo:** vencimento em fim de semana ou feriado passa para o próximo dia útil. Os feriados ficam em `src/comum/feriados.php`: nacionais, Carnaval, Sexta-feira Santa e Corpus Christi, de 2025 a 2030.
- **Fator de vencimento:** segue a FEBRABAN, com o reinício em 22/02/2025.
- **Somas:** boletos pagos não entram em nenhuma soma.
- **Beneficiário:** é lido do OCR só quando a leitura é confiável. Fora isso, o campo fica vazio para digitar. Os nomes usados antes aparecem como botões.
- **Segurança:** cada pessoa só vê e altera os próprios dados.

## Limitações conhecidas

- **Login com Apple:** o código está pronto, mas depende da conta paga do Apple Developer Program.
- **Janela do Google no iPhone:** com o site aberto pela Tela de Início, o iPhone pode bloquear a janela de login; nesse caso aparece uma mensagem e o login por e-mail e senha continua funcionando.
- **Cadastro aberto:** qualquer pessoa com o link cria uma conta. Cada uma só vê os próprios dados.
- **Android:** o app usa só recursos padrão da web (PWA, câmera, Web Push) que o Chrome do Android suporta, mas ainda não foi testado num aparelho Android.
- **Câmera:** testada no Safari do simulador com um boleto gerado pelo teste (código lido certo, OCR em cerca de 1 s); ainda falta uma bateria com fotos de boletos reais.
- **Fator de vencimento:** falta um boleto real com vencimento depois de 22/02/2025 para virar caso de teste.
