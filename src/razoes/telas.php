<?php

function tela_principal(int $u): void
{
    $boletos = boletos_do_usuario($u);
    $hoje = hoje();
    $segunda = proxima_segunda($hoje);
    $porRazao = [];
    foreach ($boletos as $b) {
        $porRazao[$b['razao_id']][] = $b;
    }
    tela('razoes/principal', [
        'semana' => abertos_proximos_7_dias($boletos, $hoje),
        'deHoje' => abertos_por_dia($boletos, [$hoje])[$hoje] ?? [],
        'segunda' => $segunda,
        'deSegunda' => abertos_por_dia($boletos, [$segunda])[$segunda] ?? [],
        'razoes' => razoes_do_usuario($u),
        'porRazao' => $porRazao,
    ], 'Início');
}

function tela_nova_razao(?string $erro = null, array $v = []): void
{
    tela('razoes/nova', ['erro' => $erro, 'v' => $v], 'Adicionar razão');
}

function acao_nova_razao(int $u): void
{
    $v = ['nome' => trim((string) ($_POST['nome'] ?? '')),
        'observacao' => trim((string) ($_POST['observacao'] ?? ''))];
    if ($v['nome'] === '') {
        tela_nova_razao('Digite o nome da pessoa no boleto.', $v);
        return;
    }
    $id = inserir_razao($u, $v['nome'], $v['observacao'] === '' ? null : $v['observacao']);
    redirecionar("/razoes/$id"); // depois de salvar, já vai para a razão adicionar boletos
}

function tela_razao(int $u, int $razaoId): void
{
    $razao = razao_do_usuario($u, $razaoId) ?? nao_encontrado();
    $boletos = array_values(array_filter(boletos_do_usuario($u), fn($b) => (int) $b['razao_id'] === $razaoId));
    $mes = mes_da_url();
    tela('razoes/detalhe', [
        'razao' => $razao,
        'mes' => $mes,
        'pagosNoMes' => pagos_no_mes($boletos, $mes),
        'boletos' => $boletos,
        'abertos' => count(array_filter($boletos, fn($b) => !$b['pago'])),
        'selecionando' => isset($_GET['selecionar']),
    ], $razao['nome']);
}

function acao_remover_razao(int $u, int $razaoId): never
{
    razao_do_usuario($u, $razaoId) ?? nao_encontrado();
    remover_razao($u, $razaoId);
    redirecionar('/');
}

/** "Marcar como pago" ou "Remover" nos boletos selecionados. */
function acao_boletos_selecionados(int $u, int $razaoId): never
{
    razao_do_usuario($u, $razaoId) ?? nao_encontrado();
    $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
    match ($_POST['acao'] ?? '') {
        'pagar' => marcar_como_pagos($u, $razaoId, $ids),
        'remover' => remover_boletos($u, $razaoId, $ids),
        default => null,
    };
    redirecionar("/razoes/$razaoId");
}
