<?php
// Testes de segurança pelo site, como um atacante faria: php tests/seguranca.php
// Sobe um servidor próprio (porta 8765) no banco "conta_boletos_teste", com duas contas (mãe e avó),
// e confere que ninguém vê, altera ou apaga boleto de outra pessoa. Não toca no banco de verdade.
require dirname(__DIR__) . '/src/inicio.php';
ob_start(); // mensagens só no fim: a sessão (sessao()) precisa ser criada antes de qualquer saída

const PORTA = 8765;
const BANCO = 'mysql:host=127.0.0.1;dbname=conta_boletos_teste;charset=utf8mb4';
const SEGREDO = 'BENEFICIARIO SECRETO DA MAE';  // se isto aparecer para a avó, vazou
const VALOR_SECRETO = '12.345,67';

$falhas = 0;
$total = 0;
function ok(bool $condicao, string $nome): void
{
    global $falhas, $total;
    $total++;
    if (!$condicao) {
        $falhas++;
        echo "FALHOU: $nome\n";
    }
}

// ---------- Banco de teste e servidor próprio ----------
$raiz = conectar('mysql:host=127.0.0.1;charset=utf8mb4', config()['db']['usuario'], config()['db']['senha']);
$raiz->exec('DROP DATABASE IF EXISTS conta_boletos_teste; CREATE DATABASE conta_boletos_teste CHARACTER SET utf8mb4');
pdo(conectar(BANCO, config()['db']['usuario'], config()['db']['senha']));
pdo()->exec(file_get_contents(dirname(__DIR__) . '/sql/schema.sql'));

$sessoes = sys_get_temp_dir() . '/conta_boletos_seguranca_' . getmypid();
mkdir($sessoes, 0700);
ini_set('session.save_path', $sessoes);
$servidor = proc_open(
    [PHP_BINARY, '-d', "session.save_path=$sessoes", '-d', 'display_errors=1', '-S', '127.0.0.1:' . PORTA,
        '-t', dirname(__DIR__) . '/public', dirname(__DIR__) . '/public/index.php'],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null,
    ['CONTA_BOLETOS_DSN' => BANCO] + getenv()
);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', PORTA); $i++) {
    usleep(100_000);
}
register_shutdown_function(function () use ($servidor, $sessoes, $raiz) {
    proc_terminate($servidor);
    array_map('unlink', glob("$sessoes/*"));
    rmdir($sessoes);
    $raiz->exec('DROP DATABASE IF EXISTS conta_boletos_teste');
});

/** Cria uma sessão já logada (ou anônima) direto no disco do servidor. Devolve [cookie, csrf]. */
function sessao(?int $usuario): array
{
    $id = bin2hex(random_bytes(16));
    $csrf = bin2hex(random_bytes(32));
    session_id($id);
    session_start();
    $_SESSION = ['csrf' => $csrf] + ($usuario ? ['usuario_id' => $usuario] : []);
    session_write_close();
    return [$id, $csrf];
}

/** @return array{status: int, cabecalhos: string, corpo: string} */
function http(string $metodo, string $caminho, ?array $sessao = null, array|string|null $corpo = null, array $cabecalhos = []): array
{
    $c = curl_init('http://127.0.0.1:' . PORTA . $caminho);
    curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $cabecalhos]);
    if ($sessao) {
        curl_setopt($c, CURLOPT_COOKIE, 'contaboletos=' . $sessao[0]);
    }
    if ($corpo !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, is_array($corpo) ? http_build_query($corpo) : $corpo);
    }
    $r = curl_exec($c);
    $tam = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    return ['status' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'cabecalhos' => substr($r, 0, $tam), 'corpo' => substr($r, $tam)];
}

function vazou(array $r): bool
{
    return str_contains($r['corpo'], SEGREDO) || str_contains($r['corpo'], VALOR_SECRETO);
}

function boleto_da_mae(int $id): ?array
{
    return consulta('SELECT * FROM boletos WHERE id = ?', [$id])->fetch() ?: null;
}

// ---------- Dados: a mãe tem um boleto "secreto"; a avó tem o dela ----------
$mae = usuario_firebase(['sub' => 'uid-mae', 'email' => 'mae@exemplo.com', 'email_verified' => true], 'Mãe');
$avo = usuario_firebase(['sub' => 'uid-avo', 'email' => 'avo@exemplo.com', 'email_verified' => true], 'Avó');
$razaoMae = inserir_razao($mae, 'Razão da Mãe', null);
$amanha = date('Y-m-d', strtotime('+1 day'));
$boletoMae = inserir_boleto($razaoMae, SEGREDO, 1234567, $amanha, null, null);
$razaoAvo = inserir_razao($avo, 'Razão da Avó', null);
$boletoAvo = inserir_boleto($razaoAvo, 'BENEFICIARIO DA AVO', 5000, $amanha, null, null);

$sMae = sessao($mae);
$sAvo = sessao($avo);
$anonimo = sessao(null);

ok(vazou(http('GET', '/', $sMae)), 'controle: a própria mãe vê o boleto dela na tela inicial');

// ---------- 1. Sem login, nada aparece ----------
foreach (['/', '/calendario', "/calendario?dias=$amanha", "/razoes/$razaoMae", "/razoes/$razaoMae/boletos/novo", "/razoes/$razaoMae/calendario",
             '/razoes/nova', "/api/pagamento-efetivo?data=$amanha"] as $caminho) {
    $r = http('GET', $caminho, $anonimo);
    ok($r['status'] === 302 && str_contains($r['cabecalhos'], 'Location: /entrar') && !vazou($r), "sem login, GET $caminho vai para /entrar");
}
foreach (["/razoes/$razaoMae/selecionados", "/razoes/$razaoMae/remover", "/razoes/$razaoMae/boletos/novo", '/razoes/nova', '/api/ler', '/api/push'] as $caminho) {
    $r = http('POST', $caminho, $anonimo, ['csrf' => $anonimo[1], 'acao' => 'remover', 'ids' => [$boletoMae]]);
    ok($r['status'] === 302 && !vazou($r), "sem login, POST $caminho vai para /entrar");
}
ok(boleto_da_mae($boletoMae) !== null, 'sem login, nada foi apagado');

// ---------- 2. A avó logada tenta ver e mexer nos dados da mãe ----------
foreach (['/', '/calendario', "/calendario?dias=$amanha", "/calendario?mes=" . substr($amanha, 0, 7) . "&dias=$amanha",
             "/razoes/$razaoAvo"] as $caminho) {
    ok(!vazou(http('GET', $caminho, $sAvo)), "avó não vê o boleto da mãe em $caminho");
}
foreach (["/razoes/$razaoMae", "/razoes/$razaoMae?selecionar", "/razoes/$razaoMae/boletos/novo",
             "/razoes/$razaoMae/calendario", "/razoes/$razaoMae/calendario?dias=$amanha"] as $caminho) {
    $r = http('GET', $caminho, $sAvo);
    ok($r['status'] === 404 && !vazou($r) && !str_contains($r['corpo'], 'Razão da Mãe'), "avó recebe 404 em $caminho");
}
foreach (['pagar', 'remover'] as $acao) {
    $r = http('POST', "/razoes/$razaoMae/selecionados", $sAvo, ['csrf' => $sAvo[1], 'acao' => $acao, 'ids' => [$boletoMae]]);
    ok($r['status'] === 404, "avó não consegue \"$acao\" na razão da mãe");
    // Truque: usa a razão dela, mas o id do boleto da mãe.
    http('POST', "/razoes/$razaoAvo/selecionados", $sAvo, ['csrf' => $sAvo[1], 'acao' => $acao, 'ids' => [$boletoMae]]);
}
$r = http('POST', "/razoes/$razaoMae/remover", $sAvo, ['csrf' => $sAvo[1]]);
ok($r['status'] === 404 && razao_do_usuario($mae, $razaoMae) !== null, 'avó não consegue remover a razão da mãe');
ok(http('POST', "/razoes/$razaoMae/remover", $sMae)['status'] === 400 && razao_do_usuario($mae, $razaoMae) !== null,
    'remover razão sem o token é recusado (outro site não apaga)');
$b = boleto_da_mae($boletoMae);
ok($b !== null && (int) $b['pago'] === 0, 'boleto da mãe continua lá e em aberto depois das tentativas da avó');

$antes = (int) consulta('SELECT COUNT(*) FROM boletos WHERE razao_id = ?', [$razaoMae])->fetchColumn();
$r = http('POST', "/razoes/$razaoMae/boletos/novo", $sAvo, ['csrf' => $sAvo[1], 'etapa' => 'salvar',
    'beneficiario' => 'INTRUSO', 'valor' => '1,00', 'vencimento' => $amanha, 'linha' => '']);
ok($r['status'] === 404 && (int) consulta('SELECT COUNT(*) FROM boletos WHERE razao_id = ?', [$razaoMae])->fetchColumn() === $antes,
    'avó não consegue pôr boleto na razão da mãe');

// ---------- 3. CSRF: outro site não consegue agir em nome da mãe ----------
foreach ([[], ['csrf' => 'errado'], ['csrf' => $sAvo[1]]] as $i => $extra) {
    $r = http('POST', "/razoes/$razaoMae/selecionados", $sMae, $extra + ['acao' => 'remover', 'ids' => [$boletoMae]]);
    ok($r['status'] === 400, "POST sem o token certo é recusado (caso $i)");
}
ok(http('POST', '/sair', $sMae)['status'] === 400, 'nem "Sair" funciona sem token (outro site não desloga a mãe)');
ok(boleto_da_mae($boletoMae) !== null, 'nenhum POST sem token apagou o boleto');

// ---------- 4. Entradas maliciosas ----------
foreach (["/razoes/$razaoMae%20OR%201=1", "/razoes/0$razaoMae", '/razoes/-1', "/razoes/$razaoMae'--"] as $caminho) {
    ok(!vazou(http('GET', $caminho, $sAvo)), "avó não vê nada com $caminho");
}
http('POST', "/razoes/$razaoAvo/selecionados", $sAvo, "csrf={$sAvo[1]}&acao=remover&ids[]=" . urlencode("$boletoMae OR 1=1"));
ok(boleto_da_mae($boletoMae) !== null, 'SQL injection nos ids não apaga o boleto da mãe');

$r = http('POST', '/razoes/nova', $sAvo, ['csrf' => $sAvo[1], 'nome' => '<script>alert(1)</script>']);
preg_match('#Location: /razoes/(\d+)#', $r['cabecalhos'], $m);
$tela = http('GET', '/razoes/' . ($m[1] ?? 0), $sAvo)['corpo'];
ok(isset($m[1]) && !str_contains($tela, '<script>alert(1)') && str_contains($tela, '&lt;script&gt;'), 'nome com <script> aparece como texto (sem XSS)');

$r = http('GET', '/calendario?mes=2026-13&dias=2026-02-31,x', $sAvo);
ok(!preg_match('/Warning|Fatal|Deprecated|\/Users\/|\.php/', $r['corpo']), 'mês e dias inválidos não mostram erro nem caminho do servidor');

ok(http('POST', '/api/entrar', $anonimo, '{"token":"a.b.c"}', ['X-CSRF: ' . $anonimo[1], 'Content-Type: application/json'])['status'] === 401
    && http('GET', '/', $anonimo)['status'] === 302, 'token falso do Firebase não abre sessão');

// ---------- 5. Arquivos internos não são servidos ----------
foreach (['/config.php', '/../config.php', '/%2e%2e/config.php', '/sql/schema.sql', '/src/web.php', '/tests/rodar.php',
             '/vendor/autoload.php', '/bin/enviar_avisos.php', '/.gitignore', '/README.md'] as $caminho) {
    $r = http('GET', $caminho, $sAvo);
    ok(!str_contains($r['corpo'], 'chave_privada') && !str_contains($r['corpo'], '<?php') && !str_contains($r['corpo'], 'CREATE TABLE'),
        "arquivo interno não é servido: $caminho");
}

// ---------- 6. Cabeçalhos: navegador não guarda nem expõe a página ----------
$r = http('GET', '/', $sMae);
$h = strtolower($r['cabecalhos']);
ok(str_contains($h, 'cache-control: no-store'), 'telas com boletos não ficam guardadas no cache do navegador');
ok(str_contains($h, "frame-ancestors 'none'"), 'site não pode ser aberto dentro de outro site');
ok(str_contains($h, 'x-content-type-options: nosniff'), 'nosniff ligado');
ok(str_contains($h, 'referrer-policy: same-origin'), 'endereços das telas não vão para outros sites');
$r = http('GET', '/entrar', null);
ok((bool) preg_match('/set-cookie: contaboletos=[^\n]*httponly[^\n]*samesite=lax/i', $r['cabecalhos']), 'cookie de sessão é HttpOnly e SameSite');
ok(!str_contains(file_get_contents(dirname(__DIR__) . '/public/sw.js'), 'caches'), 'service worker não guarda telas em cache');

// ---------- 7. Sair encerra a sessão de verdade ----------
$s = sessao($mae);
ok(http('GET', '/', $s)['status'] === 200, 'controle: a sessão nova funciona antes de sair');
http('POST', '/sair', $s, ['csrf' => $s[1]]);
$r = http('GET', '/', $s);
ok($r['status'] === 302 && !vazou($r), 'depois de sair, o cookie antigo não abre mais nada');

// ---------- 8. Pago no mês: só a dona vê ----------
$mes = substr(hoje(), 0, 7);
foreach (['/calendario?mes[]=x', "/razoes/$razaoAvo?mes[]=x", "/razoes/$razaoAvo?mes=2026-13", "/razoes/$razaoAvo?mes=<script>"] as $caminho) {
    $r = http('GET', $caminho, $sAvo);
    ok($r['status'] === 200 && !preg_match('/Warning|Fatal|<script>/', $r['corpo']), "mês inválido é ignorado: $caminho");
}
ok(str_contains(http('GET', "/razoes/$razaoMae?mes=$mes", $sMae)['corpo'], 'Pago no mês'), 'controle: a mãe vê o cartão "Pago no mês"');
ok(http('GET', "/razoes/$razaoMae?mes=$mes", $sAvo)['status'] === 404, 'avó não vê o "Pago no mês" da razão da mãe');
$s = sessao($mae);
http('POST', "/razoes/$razaoMae/selecionados", $s, ['csrf' => $s[1], 'acao' => 'pagar', 'ids' => [$boletoMae]]);
$r = http('GET', "/razoes/$razaoMae?mes=$mes", $s);
$bloco = strstr(strstr($r['corpo'], 'class="pagos-mes"') ?: '', '</section>', true) ?: '';
ok(str_contains($bloco, VALOR_SECRETO) && str_contains($bloco, SEGREDO) && str_contains($bloco, 'Pago em ' . data_br(hoje())),
    'depois de marcar como pago, o boleto aparece na lista "Pago no mês" da mãe');
ok(!vazou(http('GET', "/razoes/$razaoAvo?mes=$mes", $sAvo)) && !vazou(http('GET', '/', $sAvo)), 'o pago da mãe não aparece para a avó');
consulta('UPDATE boletos SET pago = 0, pago_em = NULL WHERE id = ?', [$boletoMae]); // volta ao normal para os avisos abaixo

// ---------- 9. Aviso do dia: cada uma recebe só o seu ----------
$avisos = avisos_do_dia(data_pagamento_efetiva($amanha));
ok(str_contains($avisos[$mae] ?? '', VALOR_SECRETO) && !str_contains($avisos[$avo] ?? '', VALOR_SECRETO), 'aviso da avó não traz o valor da mãe');
ok(!str_contains(implode(' ', $avisos), SEGREDO), 'aviso não mostra o nome do beneficiário na tela bloqueada');

// ---------- Calendário da razão: só os boletos daquela razão ----------
$efetivo = data_pagamento_efetiva($amanha);
ok(vazou(http('GET', "/razoes/$razaoMae/calendario?dias=$efetivo", $sMae)), 'controle: a mãe vê o boleto no calendário da razão dela');
$outra = inserir_razao($mae, 'Outra da Mãe', null);
ok(!vazou(http('GET', "/razoes/$outra/calendario?dias=$efetivo", $sMae)), 'o calendário de uma razão não soma boletos de outra razão');
remover_razao($mae, $outra);
ok(!vazou(http('GET', "/razoes/$razaoAvo/calendario?dias=$efetivo", $sAvo)), 'avó não vê o boleto da mãe no calendário da razão dela');

// ---------- Boleto repetido: bloqueado na mesma razão, permitido em outra ----------
$linha = '00190500954014481606906809350314337370000000100';
$codigo = ler_codigo($linha, hoje());
$repetido = inserir_boleto($razaoMae, 'REPETIDO', 1000, $amanha, $codigo['linha_digitavel'], $codigo['codigo_barras']);
$dados = ['beneficiario' => 'REPETIDO', 'valor' => '10,00', 'vencimento' => $amanha, 'linha' => $linha];
$antes = (int) consulta('SELECT COUNT(*) FROM boletos')->fetchColumn();
foreach (['revisar', 'salvar'] as $etapa) {
    $r = http('POST', "/razoes/$razaoMae/boletos/novo", $sMae, ['csrf' => $sMae[1], 'etapa' => $etapa] + $dados);
    ok(str_contains($r['corpo'], 'Boleto já cadastrado'), "mesmo boleto na mesma razão é bloqueado (etapa $etapa)");
}
ok((int) consulta('SELECT COUNT(*) FROM boletos')->fetchColumn() === $antes, 'o boleto repetido não foi salvo');
$r = http('POST', "/razoes/$razaoAvo/boletos/novo", $sAvo, ['csrf' => $sAvo[1], 'etapa' => 'revisar'] + $dados);
ok(!str_contains($r['corpo'], 'Boleto já cadastrado') && !str_contains($r['corpo'], 'Razão da Mãe'),
    'em outra razão o mesmo boleto é aceito, sem revelar onde mais ele existe');
consulta('DELETE FROM boletos WHERE id = ?', [$repetido]);

// ---------- Remover razão: a dona consegue, e os boletos vão junto ----------
ok(str_contains(http('GET', "/razoes/$razaoMae", $sMae)['corpo'], 'Remover razão'), 'controle: a mãe vê o botão "Remover razão"');
$r = http('POST', "/razoes/$razaoMae/remover", $sMae, ['csrf' => $sMae[1]]);
ok($r['status'] === 302 && razao_do_usuario($mae, $razaoMae) === null && boleto_da_mae($boletoMae) === null,
    'a mãe remove a própria razão e o boleto vai junto');
ok(razao_do_usuario($avo, $razaoAvo) !== null, 'remover a razão da mãe não mexe na da avó');

echo $falhas ? "\n$falhas de $total testes de segurança falharam.\n" : "Todos os $total testes de segurança passaram.\n";
exit($falhas ? 1 : 0);
