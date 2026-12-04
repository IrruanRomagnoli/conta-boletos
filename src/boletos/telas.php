<?php
// Novo boleto: formulário → confirmação → salvar. O servidor valida em toda etapa.

function tela_novo_boleto(int $u, int $razaoId, array $v = [], array $erros = []): void
{
    $razao = razao_do_usuario($u, $razaoId) ?? nao_encontrado();
    tela('boletos/novo', [
        'razao' => $razao,
        'v' => $v,
        'erros' => $erros,
        'usados' => beneficiarios_usados(boletos_do_usuario($u), $razaoId),
        'camera' => isset($_GET['camera']),
    ], 'Novo boleto');
}

/** @return array{0: array, 1: array} [dados limpos, erros por campo] */
function validar_boleto(array $post): array
{
    $v = [
        'beneficiario' => mb_strtoupper(trim((string) ($post['beneficiario'] ?? ''))),
        'valor' => trim((string) ($post['valor'] ?? '')),
        'vencimento' => trim((string) ($post['vencimento'] ?? '')),
        'linha' => trim((string) ($post['linha'] ?? '')),
    ];
    $erros = [];
    if ($v['beneficiario'] === '') {
        $erros['beneficiario'] = 'Digite o beneficiário.';
    }
    $centavos = ler_centavos($v['valor']);
    if (!$centavos || $centavos <= 0) {
        $erros['valor'] = 'Digite um valor maior que zero.';
    }
    if (!data_valida($v['vencimento'])) {
        $erros['vencimento'] = 'Escolha a data de vencimento.';
    }
    $codigo = null;
    if (so_digitos($v['linha']) !== '') {
        try {
            $codigo = ler_codigo($v['linha'], hoje());
        } catch (CodigoInvalido $ex) {
            $erros['linha'] = $ex->getMessage();
        }
    }
    return [$v + ['centavos' => $centavos, 'codigo' => $codigo], $erros];
}

function acao_novo_boleto(int $u, int $razaoId): void
{
    $razao = razao_do_usuario($u, $razaoId) ?? nao_encontrado();
    [$v, $erros] = validar_boleto($_POST);
    if ($v['codigo'] && boleto_ja_cadastrado($razaoId, $v['codigo']['codigo_barras'])) {
        $erros['duplicado'] = 'Boleto já cadastrado nesta razão.';
    }
    $etapa = $_POST['etapa'] ?? '';
    if ($erros || $etapa === 'corrigir') {
        tela_novo_boleto($u, $razaoId, $v, $etapa === 'corrigir' ? [] : $erros);
        return;
    }
    if ($etapa === 'salvar') {
        inserir_boleto($razaoId, $v['beneficiario'], $v['centavos'], $v['vencimento'],
            $v['codigo']['linha_digitavel'] ?? null, $v['codigo']['codigo_barras'] ?? null);
        redirecionar("/razoes/$razaoId");
    }
    // Sempre mostra os dados para confirmar antes de salvar.
    tela('boletos/confirmar', ['razao' => $razao, 'v' => $v,
        'efetivo' => data_pagamento_efetiva($v['vencimento'])], 'Confira os dados');
}

/** API: interpreta o que a câmera leu (código de barras e/ou texto do OCR) ou a linha digitada. */
function api_ler(): never
{
    $corpo = json_decode(file_get_contents('php://input'), true) ?: [];
    $linhas = array_values(array_filter(array_map('strval', (array) ($corpo['linhas'] ?? []))));
    $codigo = so_digitos((string) ($corpo['codigo'] ?? '')) ?: achar_codigo_no_texto($linhas, hoje());
    $r = ['beneficiario' => $linhas ? extrair_beneficiario($linhas) : null, 'avisos' => []];
    if ($linhas && $r['beneficiario'] === null) {
        $r['avisos'][] = 'Não deu para ler o beneficiário com certeza: digite o nome.';
    }
    if (!$codigo) {
        if ($linhas) {
            $r['avisos'][] = 'Não deu para ler o código: digite a linha digitável.';
        }
        json($r);
    }
    try {
        $d = ler_codigo($codigo, hoje());
    } catch (CodigoInvalido $ex) {
        json($r + ['erro' => $ex->getMessage()]);
    }
    if ($d['valor_centavos'] === null) {
        $r['avisos'][] = 'Este boleto não tem valor fixo: digite o valor.';
    }
    if ($d['vencimento'] === null) {
        $r['avisos'][] = 'Este boleto não tem vencimento no código: escolha a data.';
    }
    if (data_distante($d['vencimento'], hoje())) {
        $r['avisos'][] = AVISO_DATA_DISTANTE;
    }
    json($r + [
            'linha' => formatar_linha($d['linha_digitavel']),
            'banco' => $d['banco'],
            'valor' => $d['valor_centavos'] === null ? null : substr(reais($d['valor_centavos']), 3),
            'vencimento' => $d['vencimento'],
        ]);
}

/** API: data de pagamento efetiva para o aviso de fim de semana/feriado. */
function api_pagamento_efetivo(): never
{
    $dia = (string) ($_GET['data'] ?? '');
    if (!data_valida($dia)) {
        json(['erro' => 'data inválida'], 400);
    }
    $motivo = motivo_nao_util($dia);
    json(['motivo' => $motivo, 'efetiva' => data_br(data_pagamento_efetiva($dia))]);
}
