<?php
// Calendário: mês com pontinho nos dias de pagamento; vários dias selecionados ficam na URL (?dias=...).

/** Sem $razaoId: todas as razões. Com ele: só os boletos daquela razão (se for do usuário). */
function tela_calendario(int $u, ?int $razaoId = null): void
{
    $razao = $razaoId === null ? null : (razao_do_usuario($u, $razaoId) ?? nao_encontrado());
    $mes = mes_da_url();
    $dias = array_values(array_unique(array_filter(explode(',', (string) ($_GET['dias'] ?? '')), 'data_valida')));
    sort($dias);
    $boletos = boletos_do_usuario($u);
    if ($razao) {
        $boletos = array_values(array_filter($boletos, fn($b) => (int) $b['razao_id'] === (int) $razao['id']));
    }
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
        'razao' => $razao,
        'base' => $razao ? "/razoes/{$razao['id']}/calendario" : '/calendario',
    ], 'Calendário');
}

/** Link que marca/desmarca um dia, mantendo os outros selecionados. */
function link_calendario(string $mes, array $dias, string $base = '/calendario'): string
{
    return $base . '?' . http_build_query(array_filter(['mes' => $mes, 'dias' => implode(',', $dias)]));
}

function nome_do_mes(string $mes): string
{
    $nomes = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    [$a, $m] = explode('-', $mes);
    return $nomes[(int) $m] . " $a";
}
