<?php
// Datas trabalham só com o dia, no formato 'AAAA-MM-DD' (string), no fuso de São Paulo.

function feriados(): array
{
    static $lista = null;
    return $lista ??= require __DIR__ . '/feriados.php';
}

function somar_dias(string $dia, int $n): string
{
    return (new DateTimeImmutable($dia))->modify("$n day")->format('Y-m-d');
}

function dia_da_semana(string $dia): int // 1 = segunda ... 7 = domingo
{
    return (int) (new DateTimeImmutable($dia))->format('N');
}

/** Por que o dia não é útil (sábado, domingo ou feriado), ou null se for útil. */
function motivo_nao_util(string $dia): ?string
{
    return match (true) {
        dia_da_semana($dia) === 6 => 'sábado',
        dia_da_semana($dia) === 7 => 'domingo',
        isset(feriados()[$dia]) => 'feriado (' . feriados()[$dia] . ')',
        default => null,
    };
}

/** Vencimento em fim de semana ou feriado é pago no próximo dia útil. */
function data_pagamento_efetiva(string $vencimento): string
{
    $d = $vencimento;
    while (motivo_nao_util($d) !== null) {
        $d = somar_dias($d, 1);
    }
    return $d;
}

/** Próxima segunda depois de hoje (se hoje é segunda, a da semana que vem). */
function proxima_segunda(string $hoje): string
{
    $faltam = (8 - dia_da_semana($hoje)) % 7;
    return somar_dias($hoje, $faltam === 0 ? 7 : $faltam);
}

/** Mês (AAAA-MM) antes ou depois: mes_vizinho('2026-01', -1) = '2025-12'. */
function mes_vizinho(string $mes, int $delta): string
{
    return (new DateTimeImmutable("$mes-01"))->modify("$delta month")->format('Y-m');
}

function hoje(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d');
}

function data_valida(string $s): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
    return $d !== false && $d->format('Y-m-d') === $s;
}
