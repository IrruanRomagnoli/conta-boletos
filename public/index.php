<?php
// Ponto de entrada único. Local: php -S localhost:8000 -t public public/index.php

$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && $caminho !== '/' && is_file(__DIR__ . $caminho)) {
    return false; // arquivo estático (css, js, ícones) no servidor embutido do PHP
}

$raiz = dirname(__DIR__) . '/src';
require "$raiz/inicio.php";
require "$raiz/web.php";
foreach (['auth/telas', 'razoes/telas', 'boletos/telas', 'calendario/telas'] as $f) {
    require "$raiz/$f.php";
}

if (https()) {
    ini_set('display_errors', '0'); // no site publicado, erro nunca aparece para quem usa (vai só para o log)
}
iniciar_sessao();
cabecalhos_seguranca();
$metodo = $_SERVER['REQUEST_METHOD'];
if ($metodo === 'POST') {
    exigir_csrf();
}

// Rotas públicas
match ("$metodo $caminho") {
    'GET /entrar' => usuario_logado() ? redirecionar('/') : tela_entrar(),
    'GET /cadastro' => usuario_logado() ? redirecionar('/') : tela_cadastro(),
    'POST /api/entrar' => firebase_ativo() ? api_entrar_firebase() : nao_encontrado(),
    'POST /sair' => acao_sair(),
    default => rotas_logadas($metodo, $caminho),
};

function rotas_logadas(string $metodo, string $caminho): void
{
    $u = exigir_login();
    if (preg_match('#^/razoes/(\d+)(/.*)?$#', $caminho, $m)) {
        $id = (int) $m[1];
        match ($metodo . ' ' . ($m[2] ?? '')) {
            'GET ' => tela_razao($u, $id),
            'POST /selecionados' => acao_boletos_selecionados($u, $id),
            'POST /remover' => acao_remover_razao($u, $id),
            'GET /calendario' => tela_calendario($u, $id),
            'GET /boletos/novo' => tela_novo_boleto($u, $id),
            'POST /boletos/novo' => acao_novo_boleto($u, $id),
            default => nao_encontrado(),
        };
        return;
    }
    match ("$metodo $caminho") {
        'GET /' => tela_principal($u),
        'GET /razoes/nova' => tela_nova_razao(),
        'POST /razoes/nova' => acao_nova_razao($u),
        'GET /calendario' => tela_calendario($u),
        'POST /api/ler' => api_ler(),
        'GET /api/pagamento-efetivo' => api_pagamento_efetivo(),
        'POST /api/push' => api_push($u),
        default => nao_encontrado(),
    };
}

function api_push(int $u): never
{
    $s = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!is_string($s['endpoint'] ?? null) || !str_starts_with($s['endpoint'], 'https://')
        || !is_string($s['keys']['p256dh'] ?? null) || !is_string($s['keys']['auth'] ?? null)) {
        json(['erro' => 'inscrição inválida'], 400);
    }
    salvar_inscricao($u, $s['endpoint'], $s['keys']['p256dh'], $s['keys']['auth']);
    json(['ok' => true]);
}
