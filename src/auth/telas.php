<?php

function tela_entrar(): void
{
    tela('auth/entrar', [], 'Entrar');
}

function tela_cadastro(): void
{
    tela('auth/cadastro', [], 'Criar conta');
}

/** O navegador entrou pelo Firebase e manda o token: confere e abre a sessão do site. */
function api_entrar_firebase(): never
{
    $corpo = json_decode(file_get_contents('php://input'), true) ?: [];
    $dados = verificar_token_firebase((string) ($corpo['token'] ?? ''), firebase_config()['project_id']);
    if ($dados === null) {
        json(['erro' => 'Não deu para confirmar o login. Tente de novo.'], 401);
    }
    $r = usuario_firebase($dados, (string) ($corpo['nome'] ?? ''));
    if (is_string($r)) {
        json(['erro' => $r], 409);
    }
    session_regenerate_id(true); // evita fixação de sessão
    $_SESSION['usuario_id'] = $r;
    json(['ok' => true]);
}

function acao_sair(): never
{
    $_SESSION = [];
    session_destroy();
    redirecionar('/entrar');
}
