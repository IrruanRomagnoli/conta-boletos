<?php
// Valores em centavos (int) para não ter erro de arredondamento.

function reais(int $centavos): string
{
    $sinal = $centavos < 0 ? '-' : '';
    $c = abs($centavos);
    return $sinal . 'R$ ' . number_format(intdiv($c, 100), 0, '', '.') . ',' . str_pad((string) ($c % 100), 2, '0', STR_PAD_LEFT);
}

function data_br(string $dia): string
{
    [$a, $m, $d] = explode('-', $dia);
    return "$d/$m/$a";
}

function dia_com_semana(string $dia): string
{
    $nomes = [1 => 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
    return $nomes[dia_da_semana($dia)] . ', ' . substr(data_br($dia), 0, 5);
}

/** Converte o que a pessoa digitou ("1.234,56", "R$ 80", "12.5") em centavos. */
function ler_centavos(string $texto): ?int
{
    $s = preg_replace('/[^\d.,]/', '', $texto);
    if ($s === '') {
        return null;
    }
    if (!str_contains($s, ',') && preg_match('/^\d+\.\d{1,2}$/', $s)) {
        $s = str_replace('.', ',', $s); // ponto usado como vírgula decimal
    }
    $partes = explode(',', str_replace('.', '', $s));
    if (count($partes) > 2 || (count($partes) === 2 && strlen($partes[1]) > 2) || !ctype_digit($partes[0] ?: '0')) {
        return null;
    }
    $centavos = count($partes) === 2 ? (int) str_pad($partes[1], 2, '0') : 0;
    return (int) ($partes[0] ?: '0') * 100 + $centavos;
}

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
