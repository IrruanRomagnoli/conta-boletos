<?php
// Sessão, proteção CSRF, cabeçalhos de segurança e montagem das telas.

const DURACAO_SESSAO = 60 * 60 * 24 * 180; // 180 dias: a família não precisa entrar toda hora

function https(): bool
{
    return str_starts_with(config()['url_base'], 'https://');
}

function iniciar_sessao(): void
{
    ini_set('session.gc_maxlifetime', (string) DURACAO_SESSAO);
    ini_set('session.use_strict_mode', '1');
    session_name('contaboletos');
    // Lax (e não Strict) para a sessão sobreviver à volta do login do Google.
    session_set_cookie_params(['lifetime' => DURACAO_SESSAO, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => https()]);
    session_start();
}

function cabecalhos_seguranca(): void
{
    header_remove('X-Powered-By'); // não anuncia a versão do PHP
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    // OCR: WebAssembly num worker (wasm-unsafe-eval, worker blob:).
    // Firebase (só login): API do Google, apis.google.com e o iframe do domínio de login do projeto.
    $dominioLogin = preg_replace('/[^a-z0-9.\-]/i', '', firebase_config()['auth_domain'] ?? '');
    $frame = $dominioLogin ? "https://$dominioLogin" : "'none'";
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval' https://apis.google.com; "
        . "worker-src 'self' blob:; img-src 'self' blob: data:; style-src 'self'; frame-src $frame; "
        . "connect-src 'self' https://identitytoolkit.googleapis.com https://securetoken.googleapis.com; "
        . "frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    if (https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function exigir_csrf(): void
{
    $enviado = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf(), $enviado)) {
        http_response_code(400);
        exit('A página ficou aberta muito tempo. Volte, recarregue e tente de novo.');
    }
}

/** Mês do endereço (?mes=AAAA-MM); se faltar ou for inválido, o mês atual. */
function mes_da_url(): string
{
    $m = $_GET['mes'] ?? '';
    return is_string($m) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : substr(hoje(), 0, 7);
}

function usuario_logado(): ?int
{
    return $_SESSION['usuario_id'] ?? null;
}

function exigir_login(): int
{
    return usuario_logado() ?? redirecionar('/entrar');
}

function logar(int $usuarioId): never
{
    session_regenerate_id(true); // evita fixação de sessão
    $_SESSION['usuario_id'] = $usuarioId;
    redirecionar('/');
}

/** Ícones simples (traço), no lugar de texto nos botões do topo. */
function icone(string $nome): string
{
    $desenhos = [
        'calendario' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M7.5 14h2M11 14h2M14.5 14h2M7.5 17.5h2M11 17.5h2"/>',
        'sair' => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M9 8l-4 4 4 4M5 12h11"/>',
    ];
    return '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" '
        . 'stroke-linecap="round" stroke-linejoin="round">' . $desenhos[$nome] . '</svg>';
}

function redirecionar(string $caminho): never
{
    header('Location: ' . $caminho);
    exit;
}

function json(mixed $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function nao_encontrado(): never
{
    http_response_code(404);
    tela('comum/nao_encontrado', [], 'Não encontrado');
    exit;
}

/** Monta a tela: o arquivo src/<nome>.view.php dentro do layout. */
function tela(string $nome, array $dados, string $titulo): void
{
    extract($dados);
    ob_start();
    require __DIR__ . "/$nome.view.php";
    $conteudo = ob_get_clean();
    require __DIR__ . '/comum/layout.view.php';
}

/**
 * Topo flutuante: pílula com voltar (ou o ícone do app) e o título; as ações ficam numa
 * segunda pílula à direita, ligada à primeira por uma "ponte" curva.
 */
function cabecalho(string $titulo, ?string $voltar = null, string $acao = ''): string
{
    $v = $voltar ? '<a class="voltar" href="' . e($voltar) . '" aria-label="Voltar">‹</a>'
        : '<img class="logo" src="/assets/icone-180.png" alt="" width="36" height="36">';
    $direita = $acao === '' ? '' : '<span class="topo-ponte" aria-hidden="true"></span><div class="topo-acoes">' . $acao . '</div>';
    return "<header class=\"topo\"><div class=\"topo-barra\">$v<h1>" . e($titulo) . "</h1></div>$direita</header>";
}
