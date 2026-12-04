<?php
// Código de barras (44 dígitos) e linha digitável (47) de boleto bancário, padrão FEBRABAN.

const BANCOS = [ // 3 primeiros dígitos → nome. Acrescente aqui se aparecer outro.
    '001' => 'Banco do Brasil', '033' => 'Santander', '041' => 'Banrisul', '070' => 'BRB',
    '077' => 'Banco Inter', '104' => 'Caixa Econômica Federal', '208' => 'BTG Pactual',
    '237' => 'Bradesco', '260' => 'Nubank', '336' => 'C6 Bank', '341' => 'Itaú',
    '422' => 'Safra', '748' => 'Sicredi', '756' => 'Sicoob',
];

class CodigoInvalido extends Exception
{
}

function so_digitos(string $s): string
{
    return preg_replace('/\D/', '', $s);
}

/**
 * @return array{codigo_barras:string, linha_digitavel:string, banco:string, valor_centavos:?int, vencimento:?string}
 * @throws CodigoInvalido
 */
function ler_codigo(string $entrada, string $hoje): array
{
    $d = so_digitos($entrada);
    if (strlen($d) === 44) {
        $barras = $d;
    } elseif (strlen($d) === 47) {
        if ($campo = campo_errado($d)) {
            throw new CodigoInvalido("O campo $campo da linha digitável tem um número errado. Confira os dígitos.");
        }
        $barras = linha_para_barras($d);
    } elseif (strlen($d) === 48 && $d[0] === '8') {
        throw new CodigoInvalido('Conta de consumo (luz, água) não é lida pelo app. Digite os dados à mão.');
    } else {
        throw new CodigoInvalido('Foram lidos ' . strlen($d) . ' dígitos; o esperado é 47.');
    }
    if (dv_geral($barras) !== (int) $barras[4]) {
        throw new CodigoInvalido('O código tem um número errado. Confira os dígitos.');
    }
    $valor = (int) substr($barras, 9, 10);
    $banco = substr($barras, 0, 3);
    return [
        'codigo_barras' => $barras,
        'linha_digitavel' => barras_para_linha($barras),
        'banco' => BANCOS[$banco] ?? "Banco $banco",
        'valor_centavos' => $valor === 0 ? null : $valor,
        'vencimento' => data_do_fator((int) substr($barras, 5, 4), $hoje),
    ];
}

/**
 * Fator de vencimento → data. Regra FEBRABAN: o fator conta dias desde 07/10/1997 e chegou
 * a 9999 em 21/02/2025; em 22/02/2025 reiniciou em 1000. O mesmo fator volta a cada 9000 dias:
 * escolhemos a data do ciclo mais próxima de hoje.
 */
function data_do_fator(int $fator, string $hoje): ?string
{
    if ($fator < 1000) {
        return null; // 0000 = boleto sem vencimento
    }
    $base = new DateTimeImmutable('2025-02-22');
    $ref = new DateTimeImmutable($hoje);
    $d = $base->modify('+' . ($fator - 1000) . ' day');
    while ((int) $ref->diff($d)->format('%r%a') > 4500) {
        $d = $d->modify('-9000 day');
    }
    while ((int) $d->diff($ref)->format('%r%a') > 4500) {
        $d = $d->modify('+9000 day');
    }
    return $d->format('Y-m-d');
}

/** Primeiro campo (1 a 3) da linha de 47 dígitos cujo dígito verificador (módulo 10) não bate, ou null. */
function campo_errado(string $linha): ?int
{
    foreach ([1 => [0, 9], 2 => [10, 20], 3 => [21, 31]] as $campo => [$ini, $fim]) {
        if (mod10(substr($linha, $ini, $fim - $ini)) !== (int) $linha[$fim]) {
            return $campo;
        }
    }
    return null;
}

/** Vencimento mais de 2 anos à frente: provável leitura errada, pede para conferir no boleto impresso. */
function data_distante(?string $vencimento, string $hoje): bool
{
    return $vencimento !== null && $vencimento > date('Y-m-d', strtotime("$hoje +2 years"));
}

const AVISO_DATA_DISTANTE = 'O vencimento ficou mais de 2 anos à frente. Confira a data no boleto impresso antes de salvar.';

/** Módulo 10 dos campos da linha digitável (pesos 2,1 da direita para a esquerda). */
function mod10(string $n): int
{
    $soma = 0;
    $peso = 2;
    for ($i = strlen($n) - 1; $i >= 0; $i--) {
        $p = (int) $n[$i] * $peso;
        $soma += $p > 9 ? $p - 9 : $p;
        $peso = $peso === 2 ? 1 : 2;
    }
    return (10 - $soma % 10) % 10;
}

/** Dígito verificador geral (5ª posição do código de barras), módulo 11 com pesos 2 a 9. */
function dv_geral(string $barras): int
{
    $semDv = substr($barras, 0, 4) . substr($barras, 5);
    $soma = 0;
    $peso = 2;
    for ($i = strlen($semDv) - 1; $i >= 0; $i--) {
        $soma += (int) $semDv[$i] * $peso;
        $peso = $peso === 9 ? 2 : $peso + 1;
    }
    $dv = 11 - $soma % 11;
    return in_array($dv, [0, 10, 11], true) ? 1 : $dv;
}

function linha_para_barras(string $l): string
{
    return substr($l, 0, 4) . $l[32] . substr($l, 33, 14) . substr($l, 4, 5) . substr($l, 10, 10) . substr($l, 21, 10);
}

function barras_para_linha(string $b): string
{
    $c1 = substr($b, 0, 4) . substr($b, 19, 5);
    $c2 = substr($b, 24, 10);
    $c3 = substr($b, 34, 10);
    return $c1 . mod10($c1) . $c2 . mod10($c2) . $c3 . mod10($c3) . $b[4] . substr($b, 5, 14);
}

/** Formato impresso: 00000.00000 00000.000000 00000.000000 0 00000000000000 */
function formatar_linha(string $l): string
{
    if (strlen($l) !== 47) {
        return $l;
    }
    return substr($l, 0, 5) . '.' . substr($l, 5, 5) . ' ' . substr($l, 10, 5) . '.' . substr($l, 15, 6) . ' '
        . substr($l, 21, 5) . '.' . substr($l, 26, 6) . ' ' . $l[32] . ' ' . substr($l, 33);
}
