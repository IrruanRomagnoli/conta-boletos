<?php
// Login pelo Firebase Authentication. O Firebase cuida SÓ do login (e-mail e senha, Google, Apple,
// "esqueci minha senha"); razões e boletos ficam no MySQL. O navegador manda o token do Firebase
// e o servidor confere a assinatura antes de abrir a sessão.

const CERTIFICADOS_FIREBASE = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

function firebase_config(): array
{
    return config()['firebase'] ?? [];
}

function firebase_ativo(): bool
{
    $f = firebase_config();
    return ($f['api_key'] ?? '') !== '' && ($f['project_id'] ?? '') !== '' && ($f['auth_domain'] ?? '') !== '';
}

/**
 * Confere um ID token do Firebase. Devolve os dados (uid em "sub", email, ...) ou null se não valer.
 * $certificados e $agora existem para os testes.
 */
function verificar_token_firebase(string $jwt, string $projeto, ?array $certificados = null, ?int $agora = null): ?array
{
    $partes = explode('.', $jwt);
    if (count($partes) !== 3) {
        return null;
    }
    [$h, $p, $s] = $partes;
    $cabecalho = json_decode(base64url_decode($h), true);
    $dados = json_decode(base64url_decode($p), true);
    if (!is_array($cabecalho) || !is_array($dados) || ($cabecalho['alg'] ?? '') !== 'RS256') {
        return null;
    }
    $certificados ??= certificados_firebase();
    $cert = $certificados[$cabecalho['kid'] ?? ''] ?? null;
    if ($cert === null || openssl_verify("$h.$p", base64url_decode($s), $cert, OPENSSL_ALGO_SHA256) !== 1) {
        return null;
    }
    $agora ??= time();
    $folga = 60; // relógios um pouco diferentes
    $valido = ($dados['aud'] ?? '') === $projeto
        && ($dados['iss'] ?? '') === "https://securetoken.google.com/$projeto"
        && ($dados['exp'] ?? 0) > $agora
        && ($dados['iat'] ?? PHP_INT_MAX) <= $agora + $folga
        && ($dados['auth_time'] ?? PHP_INT_MAX) <= $agora + $folga
        && is_string($dados['sub'] ?? null) && $dados['sub'] !== '' && strlen($dados['sub']) <= 128;
    return $valido ? $dados : null;
}

/** Chaves públicas do Google, guardadas em cache pelo tempo que o Google indica. */
function certificados_firebase(): array
{
    $cache = sys_get_temp_dir() . '/conta_boletos_firebase_certs.json';
    $salvo = is_file($cache) ? json_decode(file_get_contents($cache), true) : null;
    if (is_array($salvo) && ($salvo['ate'] ?? 0) > time()) {
        return $salvo['certificados'];
    }
    $c = curl_init(CERTIFICADOS_FIREBASE);
    $maxAge = 3600;
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADERFUNCTION => function ($c, $linha) use (&$maxAge) {
            if (preg_match('/max-age=(\d+)/i', $linha, $m)) {
                $maxAge = (int) $m[1];
            }
            return strlen($linha);
        }]);
    $certificados = json_decode((string) curl_exec($c), true);
    if (!is_array($certificados) || !$certificados) {
        return is_array($salvo) ? $salvo['certificados'] : []; // sem internet: usa o último que tinha
    }
    file_put_contents($cache, json_encode(['ate' => time() + $maxAge, 'certificados' => $certificados]), LOCK_EX);
    return $certificados;
}

function base64url_decode(string $s): string
{
    return (string) base64_decode(strtr($s, '-_', '+/'), true);
}

/**
 * Usuário do site para a conta do Firebase: acha pelo uid, ou liga a uma conta antiga com o
 * mesmo e-mail (só se o e-mail estiver confirmado), ou cria uma nova.
 * @return string|int mensagem de erro, ou o id do usuário
 */
function usuario_firebase(array $token, string $nomeInformado): string|int
{
    $uid = $token['sub'];
    $u = consulta('SELECT id FROM usuarios WHERE firebase_uid = ?', [$uid])->fetch();
    if ($u) {
        return (int) $u['id'];
    }
    $email = mb_strtolower(trim((string) ($token['email'] ?? '')));
    if ($email === '') {
        return 'Sua conta não informou e-mail. Entre de outro jeito.';
    }
    $existente = usuario_por_email($email);
    if ($existente) {
        if (($token['email_verified'] ?? false) !== true) {
            return 'Já existe uma conta com este e-mail. Entre com Google ou Apple usando o mesmo e-mail.';
        }
        consulta('UPDATE usuarios SET firebase_uid = ? WHERE id = ?', [$uid, $existente['id']]);
        return (int) $existente['id'];
    }
    $nome = trim($nomeInformado) ?: trim((string) ($token['name'] ?? '')) ?: explode('@', $email)[0];
    consulta('INSERT INTO usuarios (nome, email, firebase_uid) VALUES (?, ?, ?)', [mb_substr($nome, 0, 120), $email, $uid]);
    return ultimo_id();
}
