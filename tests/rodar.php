<?php
// Testes: php tests/rodar.php   (usa o banco "conta_boletos_teste", apagado e recriado a cada rodada)
require dirname(__DIR__) . '/src/inicio.php';

$falhas = 0;
$total = 0;
function igual(mixed $esperado, mixed $obtido, string $nome): void
{
    global $falhas, $total;
    $total++;
    if ($esperado !== $obtido) {
        $falhas++;
        echo "FALHOU: $nome\n  esperado: " . var_export($esperado, true) . "\n  obtido:   " . var_export($obtido, true) . "\n";
    }
}
function lanca(callable $f, string $nome): void
{
    try {
        $f();
        igual('exceção', 'sem exceção', $nome);
    } catch (CodigoInvalido) {
        igual(true, true, $nome);
    }
}

// ---------- Datas, fim de semana e feriados ----------
igual('2026-12-02', data_pagamento_efetiva('2026-12-02'), 'dia útil não muda');
igual('2026-12-07', data_pagamento_efetiva('2026-12-05'), 'sábado vai para segunda');
igual('2026-12-07', data_pagamento_efetiva('2026-12-06'), 'domingo vai para segunda');
igual('2026-12-28', data_pagamento_efetiva('2026-12-25'), 'Natal na sexta vai para segunda');
igual('2026-11-23', data_pagamento_efetiva('2026-11-20'), 'Consciência Negra');
igual('2026-02-18', data_pagamento_efetiva('2026-02-14'), 'fim de semana + Carnaval vai para quarta');
igual('sábado', motivo_nao_util('2026-12-05'), 'motivo sábado');
igual('feriado (Natal)', motivo_nao_util('2026-12-25'), 'motivo feriado');
igual(null, motivo_nao_util('2026-12-02'), 'dia útil sem motivo');
igual('2026-12-07', proxima_segunda('2026-12-02'), 'próxima segunda numa quarta');
igual('2026-12-07', proxima_segunda('2026-12-06'), 'próxima segunda num domingo');
igual('2026-12-14', proxima_segunda('2026-12-07'), 'próxima segunda numa segunda');

// ---------- Valores ----------
igual(123456, ler_centavos('1.234,56'), 'valor com milhar');
igual(8000, ler_centavos('R$ 80'), 'valor com R$');
igual(8050, ler_centavos('80,5'), 'uma casa decimal');
igual(1250, ler_centavos('12.5'), 'ponto como decimal');
igual(150000, ler_centavos('1.500'), 'ponto como milhar');
igual(null, ler_centavos('1,234'), 'três casas recusado');
igual(null, ler_centavos(''), 'vazio');
igual('R$ 1.234,56', reais(123456), 'formato de reais');
igual('R$ 0,05', reais(5), 'centavos');

// ---------- Fator de vencimento (FEBRABAN, reinício em 22/02/2025) ----------
igual('2025-02-22', data_do_fator(1000, '2026-12-02'), 'fator 1000 = 22/02/2025');
igual('2025-02-23', data_do_fator(1001, '2026-12-02'), 'fator 1001 = 23/02/2025');
igual('2025-02-21', data_do_fator(9999, '2025-02-01'), 'fator 9999 = 21/02/2025');
igual('2026-12-10', data_do_fator(1656, '2026-12-02'), 'fator de boleto atual');
igual('2000-07-03', data_do_fator(1000, '2000-07-01'), 'ciclo antigo pela referência');
igual('2007-12-31', data_do_fator(3737, '2008-01-01'), 'ciclo antigo 3737');
igual(null, data_do_fator(0, '2026-12-02'), 'sem vencimento');

// ---------- Leitura do código ----------
// Exemplo público do Banco do Brasil (ciclo antigo): R$ 1,00, vencimento 31/12/2007.
$linhaBB = '00190500954014481606906809350314337370000000100';
$barrasBB = '00193373700000001000500940144816060680935031';
$d = ler_codigo($linhaBB, '2008-01-01');
igual($barrasBB, $d['codigo_barras'], 'linha → barras');
igual(100, $d['valor_centavos'], 'valor do exemplo');
igual('2007-12-31', $d['vencimento'], 'vencimento do exemplo');
igual('Banco do Brasil', $d['banco'], 'banco do exemplo');
igual($linhaBB, barras_para_linha($barrasBB), 'barras → linha');
igual($linhaBB, ler_codigo(formatar_linha($linhaBB), '2008-01-01')['linha_digitavel'], 'aceita pontos e espaços');

function montar_barras(string $banco, int $fator, int $centavos): string
{
    $semDv = $banco . '9' . str_pad((string) $fator, 4, '0', STR_PAD_LEFT) . str_pad((string) $centavos, 10, '0', STR_PAD_LEFT) . '1234567890123456789012345';
    $provisorio = substr($semDv, 0, 4) . '0' . substr($semDv, 4);
    return substr($semDv, 0, 4) . dv_geral($provisorio) . substr($semDv, 4);
}
$barras = montar_barras('341', 1656, 15075);
$d = ler_codigo($barras, '2026-12-02');
igual(['Itaú', 15075, '2026-12-10'], [$d['banco'], $d['valor_centavos'], $d['vencimento']], 'boleto atual pelo código de barras');
igual($barras, ler_codigo($d['linha_digitavel'], '2026-12-02')['codigo_barras'], 'ida e volta');
$d = ler_codigo(montar_barras('104', 0, 0), '2026-12-02');
igual([null, null], [$d['valor_centavos'], $d['vencimento']], 'sem valor e sem vencimento');
lanca(fn() => ler_codigo(substr($linhaBB, 0, 12) . '9' . substr($linhaBB, 13), '2008-01-01'), 'dígito errado na linha');
lanca(fn() => ler_codigo(substr($barrasBB, 0, 20) . '9' . substr($barrasBB, 21), '2008-01-01'), 'dígito errado no código');
lanca(fn() => ler_codigo('123', '2026-12-02'), 'tamanho errado');
$mensagem = function (string $l): string { try { ler_codigo($l, '2026-12-02'); return 'aceitou'; } catch (CodigoInvalido $e) { return $e->getMessage(); } };
igual('Foram lidos 48 dígitos; o esperado é 47.', $mensagem($linhaBB . '0'), 'linha com 48 dígitos é recusada dizendo quantos foram lidos');
foreach ([1 => 9, 2 => 20, 3 => 31] as $campo => $pos) {
    $errada = substr_replace($linhaBB, (string) (((int) $linhaBB[$pos] + 1) % 10), $pos, 1);
    igual($campo, campo_errado($errada), "dígito do campo $campo errado é apontado");
    igual("O campo $campo da linha digitável tem um número errado. Confira os dígitos.", $mensagem($errada), "mensagem cita o campo $campo");
}
igual(null, campo_errado($linhaBB), 'linha certa: nenhum campo errado');
igual([false, true, false], [data_distante('2028-12-02', '2026-12-02'), data_distante('2028-12-03', '2026-12-02'), data_distante(null, '2026-12-02')],
    'aviso de data distante só passa de 2 anos');
lanca(fn() => ler_codigo(str_repeat('8', 48), '2026-12-02'), 'conta de consumo');

// ---------- Beneficiário pelo OCR ----------
igual('CONDOMÍNIO EDIFÍCIO SOL', extrair_beneficiario(['Local de pagamento', 'Beneficiário',
    'Condomínio Edifício Sol - CNPJ 12.345.678/0001-90', 'Agência/Código do Beneficiário', '1234/56789-0']), 'nome na linha de baixo');
igual('ESCOLA PEQUENO SABER LTDA', extrair_beneficiario(['BENEFICIARIO: ESCOLA PEQUENO SABER LTDA CNPJ: 11.222.333/0001-44']), 'nome na mesma linha');
igual(null, extrair_beneficiario(['Agência/Código do Beneficiário', '1234/56789-0']), 'só agência/código');
igual(null, extrair_beneficiario(['Beneficiário', '12.345.678/0001-90']), 'só CNPJ');
igual(null, extrair_beneficiario(['Beneficiário', 'Agência 1234']), 'outro campo');
igual(null, extrair_beneficiario(['Beneficiário', 'X1']), 'texto curto');
igual(null, extrair_beneficiario(['Beneficiário: Imobiliária Lar', 'Beneficiário: Escola Saber']), 'leituras diferentes');
igual('IMOBILIÁRIA LAR', extrair_beneficiario(['Beneficiário: Imobiliária Lar', 'Beneficiário', 'Imobiliária Lar']), 'mesma leitura duas vezes');
igual(null, extrair_beneficiario(['Pagador', 'Maria da Silva']), 'sem o campo');
igual($linhaBB, achar_codigo_no_texto(['Recibo', '00190.50095 40144.816069 06809.350314 3 37370000000100'], '2008-01-01'), 'acha linha no texto');
igual(null, achar_codigo_no_texto(['00190.50095 40144.816069 06809.350314 3 37370000000199'], '2008-01-01'), 'linha com erro no texto');

// ---------- Somas ----------
$b = fn(int $id, int $c, string $dia, bool $pago = false, int $razao = 1, string $nome = '') =>
    ['id' => $id, 'razao_id' => $razao, 'beneficiario' => $nome ?: "B$id", 'valor_centavos' => $c, 'pagamento_efetivo' => $dia, 'pago' => $pago];
$lista = [$b(1, 10000, '2026-12-07'), $b(2, 5050, '2026-12-07'), $b(3, 99999, '2026-12-07', true), $b(4, 2000, '2026-12-08')];
igual(17050, soma_em_aberto($lista), 'soma ignora pagos');
$g = abertos_por_dia($lista, ['2026-12-08', '2026-12-07']);
igual(['2026-12-07', '2026-12-08'], array_keys($g), 'calendário agrupa por dia, em ordem');
igual([1, 2], array_column($g['2026-12-07'], 'id'), 'calendário sem pagos');
igual([1, 2], array_column(abertos_proximos_7_dias($lista, '2026-12-01'), 'id'), 'próximos 7 dias');
igual('2 boletos para pagar hoje: R$ 150,50', texto_aviso($g['2026-12-07']), 'texto do aviso');
$todos = [$b(1, 1, 'x', false, 1, 'ESCOLA'), $b(2, 1, 'x', false, 2, 'IMOBILIÁRIA'), $b(3, 1, 'x', false, 1, 'ESCOLA'), $b(4, 1, 'x', false, 1, 'LUZ')];
igual(['LUZ', 'ESCOLA', 'IMOBILIÁRIA'], beneficiarios_usados($todos, 1), 'beneficiários usados da razão primeiro');

// ---------- Token do Firebase (login) ----------
$chave = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
$cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'teste'], $chave), null, $chave, 1);
openssl_x509_export($cert, $certPem);
$certs = ['chave1' => $certPem];
$agora = 1_800_000_000;
function token_teste($chave, array $dados, string $kid = 'chave1', string $alg = 'RS256'): string
{
    $b64 = fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $corpo = $b64(json_encode(['alg' => $alg, 'kid' => $kid])) . '.' . $b64(json_encode($dados));
    openssl_sign($corpo, $assinatura, $chave, OPENSSL_ALGO_SHA256);
    return "$corpo." . $b64($assinatura);
}
$bom = ['aud' => 'meu-projeto', 'iss' => 'https://securetoken.google.com/meu-projeto', 'sub' => 'uid123',
    'iat' => $agora - 10, 'exp' => $agora + 3600, 'auth_time' => $agora - 10, 'email' => 'mae@exemplo.com', 'email_verified' => true];
$verifica = fn(string $t) => verificar_token_firebase($t, 'meu-projeto', $certs, $agora);
igual('uid123', $verifica(token_teste($chave, $bom))['sub'] ?? null, 'token válido aceito');
igual(null, $verifica(token_teste($chave, ['exp' => $agora - 1] + $bom)), 'token vencido recusado');
igual(null, $verifica(token_teste($chave, ['aud' => 'outro-projeto'] + $bom)), 'token de outro projeto recusado');
igual(null, $verifica(token_teste($chave, ['iss' => 'https://malicioso.com/meu-projeto'] + $bom)), 'emissor errado recusado');
igual(null, $verifica(token_teste($chave, ['iat' => $agora + 3600] + $bom)), 'token do futuro recusado');
igual(null, $verifica(token_teste($chave, ['sub' => ''] + $bom)), 'sem uid recusado');
igual(null, $verifica(token_teste($chave, $bom, 'chave-desconhecida')), 'chave desconhecida recusada');
igual(null, $verifica(token_teste($chave, $bom, 'chave1', 'none')), 'alg none recusado');
$outraChave = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
igual(null, $verifica(token_teste($outraChave, $bom)), 'assinado por outra chave recusado');
[$h, , $sig] = explode('.', token_teste($chave, $bom));
$adulterado = "$h." . rtrim(strtr(base64_encode(json_encode(['sub' => 'outro-uid'] + $bom)), '+/', '-_'), '=') . ".$sig";
igual(null, $verifica($adulterado), 'conteúdo adulterado recusado');
igual(null, $verifica('lixo'), 'texto qualquer recusado');

// ---------- Banco de dados (remoção, pagamento, segurança) ----------
$raiz = conectar('mysql:host=127.0.0.1;charset=utf8mb4', config()['db']['usuario'], config()['db']['senha']);
$raiz->exec('DROP DATABASE IF EXISTS conta_boletos_teste; CREATE DATABASE conta_boletos_teste CHARACTER SET utf8mb4');
pdo(conectar('mysql:host=127.0.0.1;dbname=conta_boletos_teste;charset=utf8mb4', config()['db']['usuario'], config()['db']['senha']));
pdo()->exec(file_get_contents(dirname(__DIR__) . '/sql/schema.sql'));

$mae = usuario_firebase(['sub' => 'uid-mae', 'email' => 'Mae@Exemplo.com', 'email_verified' => false], 'Mãe');
$avo = usuario_firebase(['sub' => 'uid-avo', 'email' => 'avo@exemplo.com', 'email_verified' => true], 'Avó');
igual(true, is_int($mae) && is_int($avo) && $mae !== $avo, 'cria contas pelo Firebase');
igual($mae, usuario_firebase(['sub' => 'uid-mae', 'email' => 'trocou@exemplo.com'], ''), 'acha pelo uid do Firebase');
igual('Mãe', usuario_por_id($mae)['nome'], 'usa o nome digitado no cadastro');

$razao = inserir_razao($mae, 'Maria', null);
$ids = array_map(fn($dia) => inserir_boleto($razao, 'Imobiliária', 1000, "2026-12-$dia", null, null), ['05', '09', '10']);
igual('2026-12-07', boletos_do_usuario($mae)[0]['pagamento_efetivo'], 'salva com pagamento efetivo (sábado → segunda)');

remover_boletos($avo, $razao, $ids); // a avó tenta apagar boletos da mãe
igual(3, count(boletos_do_usuario($mae)), 'outra pessoa não remove boletos');
marcar_como_pagos($avo, $razao, $ids);
igual(3000, soma_em_aberto(boletos_do_usuario($mae)), 'outra pessoa não marca como pago');
igual(null, razao_do_usuario($avo, $razao), 'outra pessoa não vê a razão');
remover_razao($avo, $razao);
igual(true, razao_do_usuario($mae, $razao) !== null && count(boletos_do_usuario($mae)) === 3, 'outra pessoa não remove a razão');
igual([], boletos_do_usuario($avo), 'outra pessoa não vê os boletos');

remover_boletos($mae, $razao, [$ids[0], $ids[2]]);
igual([$ids[1]], array_column(boletos_do_usuario($mae), 'id'), 'remove só os selecionados');
marcar_como_pagos($mae, $razao, [$ids[1]]);
igual(0, soma_em_aberto(boletos_do_usuario($mae)), 'marcar como pago tira da soma');
igual(hoje(), boletos_do_usuario($mae)[0]['pago_em'], 'guarda o dia em que marcou como pago');
consulta('UPDATE boletos SET pago_em = ? WHERE id = ?', ['2026-11-30', $ids[1]]);
marcar_como_pagos($mae, $razao, [$ids[1]]);
igual('2026-11-30', boletos_do_usuario($mae)[0]['pago_em'], 'marcar de novo não muda o dia do pagamento');

// ---------- Pago no mês (pelo dia em que marcou como pago) ----------
$bs = [['pago' => true, 'pago_em' => '2026-12-01', 'valor_centavos' => 1000],
    ['pago' => true, 'pago_em' => '2026-12-31', 'valor_centavos' => 250],
    ['pago' => true, 'pago_em' => '2026-11-30', 'valor_centavos' => 9999],
    ['pago' => true, 'pago_em' => '2025-12-15', 'valor_centavos' => 9999],
    ['pago' => false, 'pago_em' => null, 'valor_centavos' => 9999]];
igual(1250, pago_no_mes($bs, '2026-12'), 'pago no mês soma só os pagos naquele mês');
igual(0, pago_no_mes($bs, '2026-10'), 'mês sem pagamento dá zero');
igual(['2026-12-01', '2026-12-31'], array_column(pagos_no_mes(array_reverse($bs), '2026-12'), 'pago_em'), 'lista os pagos do mês, em ordem do dia');
igual('2025-12', mes_vizinho('2026-01', -1), 'mês anterior atravessa o ano');
igual('2026-03', mes_vizinho('2026-01', 2), 'mês seguinte');
igual('2026-02', mes_vizinho('2026-01', 1), 'janeiro 31 não pula fevereiro');

inserir_boleto($razao, 'Escola', 700, '2026-12-08', null, null);
inserir_boleto($razao, 'Escola', 300, '2026-12-08', null, null);
igual([$mae => '2 boletos para pagar hoje: R$ 10,00'], avisos_do_dia('2026-12-08'), 'aviso do dia por usuário');
igual([], avisos_do_dia('2026-12-09'), 'dia sem boleto não avisa');

$temp = inserir_razao($mae, 'Temporária', null);
inserir_boleto($temp, 'Banco', 100, '2026-12-08', $linhaBB, $barrasBB);
igual([true, false], [boleto_ja_cadastrado($temp, $barrasBB), boleto_ja_cadastrado($razao, $barrasBB)], 'boleto repetido só conta na mesma razão');
inserir_boleto($temp, 'Escola', 100, '2026-12-08', null, null);
remover_razao($mae, $temp);
igual(null, razao_do_usuario($mae, $temp), 'remove a própria razão');
igual(0, (int) consulta('SELECT COUNT(*) FROM boletos WHERE razao_id = ?', [$temp])->fetchColumn(), 'os boletos da razão vão junto');

igual(true, is_string(usuario_firebase(['sub' => 'uid-x', 'email' => 'mae@exemplo.com', 'email_verified' => false], '')),
    'mesmo e-mail sem confirmação não entra na conta de outra pessoa');
igual($mae, usuario_firebase(['sub' => 'uid-google-mae', 'email' => 'MAE@exemplo.com', 'email_verified' => true], ''),
    'Google/Apple com e-mail confirmado liga à conta existente');
igual($mae, usuario_firebase(['sub' => 'uid-google-mae', 'email' => 'mae@exemplo.com'], ''), 'depois acha pelo novo uid');
$oculto = usuario_firebase(['sub' => 'uid-apple', 'email' => 'abc123@privaterelay.appleid.com', 'email_verified' => true, 'name' => ''], '');
igual('abc123', usuario_por_id($oculto)['nome'], 'sem nome, usa o começo do e-mail');
igual(true, is_string(usuario_firebase(['sub' => 'uid-sem-email'], '')), 'sem e-mail é recusado');

$raiz->exec('DROP DATABASE conta_boletos_teste');

echo $falhas ? "\n$falhas de $total testes falharam.\n" : "Todos os $total testes passaram.\n";
exit($falhas ? 1 : 0);
