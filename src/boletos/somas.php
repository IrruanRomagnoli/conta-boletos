<?php
// Boletos são arrays com as colunas da tabela (valor_centavos, pagamento_efetivo, pago, ...).

/** Boletos pagos nunca entram em soma. */
/** Boletos marcados como pagos no mês (AAAA-MM), pelo dia em que tocou "Marcar como pago". */
function pagos_no_mes(array $boletos, string $mes): array
{
    $l = array_values(array_filter($boletos, fn($b) => $b['pago'] && str_starts_with((string) $b['pago_em'], "$mes-")));
    usort($l, fn($a, $b) => [$a['pago_em'], $a['id'] ?? 0] <=> [$b['pago_em'], $b['id'] ?? 0]);
    return $l;
}

/** Total pago no mês. */
function pago_no_mes(array $boletos, string $mes): int
{
    return array_sum(array_map(fn($b) => (int) $b['valor_centavos'], pagos_no_mes($boletos, $mes)));
}

function soma_em_aberto(iterable $boletos): int
{
    $s = 0;
    foreach ($boletos as $b) {
        if (!$b['pago']) {
            $s += (int) $b['valor_centavos'];
        }
    }
    return $s;
}

/** Boletos em aberto cujo pagamento efetivo cai em um dos dias, agrupados e ordenados por dia. */
function abertos_por_dia(array $boletos, array $dias): array
{
    $alvo = array_flip($dias);
    $grupos = [];
    foreach ($boletos as $b) {
        if (!$b['pago'] && isset($alvo[$b['pagamento_efetivo']])) {
            $grupos[$b['pagamento_efetivo']][] = $b;
        }
    }
    ksort($grupos);
    return $grupos;
}

/** Em aberto com pagamento efetivo de hoje até hoje + 6 dias. */
function abertos_proximos_7_dias(array $boletos, string $hoje): array
{
    $fim = somar_dias($hoje, 7);
    return array_values(array_filter($boletos,
        fn($b) => !$b['pago'] && $b['pagamento_efetivo'] >= $hoje && $b['pagamento_efetivo'] < $fim));
}

/** Beneficiários já usados, sem repetir: primeiro os da razão, depois os das outras. */
function beneficiarios_usados(array $boletos, int $razaoId, int $limite = 6): array
{
    usort($boletos, fn($a, $b) => $b['id'] <=> $a['id']); // mais novos primeiro
    $nomes = [];
    foreach ([true, false] as $soDaRazao) {
        foreach ($boletos as $b) {
            if (!$soDaRazao || (int) $b['razao_id'] === $razaoId) {
                $nomes[$b['beneficiario']] = true;
            }
        }
    }
    return array_slice(array_keys($nomes), 0, $limite);
}

/** Texto do aviso do dia, ou null se não houver boleto. */
function texto_aviso(array $doDia): ?string
{
    $n = count($doDia);
    return $n === 0 ? null : "$n " . ($n === 1 ? 'boleto' : 'boletos') . ' para pagar hoje: ' . reais(soma_em_aberto($doDia));
}
