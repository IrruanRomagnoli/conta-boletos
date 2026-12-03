<?php
// Calendário: mês com pontinho nos dias de pagamento; vários dias selecionados ficam na URL (?dias=...).

function tela_calendario(int $u): void
{
    $mes = mes_da_url();
    $dias = array_values(array_unique(array_filter(explode(',', (string) ($_GET['dias'] ?? '')), 'data_valida')));
    sort($dias);
    $boletos = boletos_do_usuario($u);
    $comPagamento = [];
    foreach ($boletos as $b) {
        if (!$b['pago']) {
            $comPagamento[$b['pagamento_efetivo']] = true;
        }
    }
    tela('calendario/calendario', [
        'mes' => $mes,
        'dias' => $dias,
        'comPagamento' => $comPagamento,
        'grupos' => abertos_por_dia($boletos, $dias),
        'nomesRazoes' => array_column(razoes_do_usuario($u), 'nome', 'id'),
    ], 'Calendário');
}

/** Link que marca/desmarca um dia, mantendo os outros selecionados. */
function link_calendario(string $mes, array $dias): string
{
    return '/calendario?' . http_build_query(array_filter(['mes' => $mes, 'dias' => implode(',', $dias)]));
}

function nome_do_mes(string $mes): string
{
    $nomes = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    [$a, $m] = explode('-', $mes);
    return $nomes[(int) $m] . " $a";
}
