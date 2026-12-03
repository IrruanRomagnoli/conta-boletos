<?php
$primeiro = "$mes-01";
$anterior = mes_vizinho($mes, -1);
$proximo = mes_vizinho($mes, 1);
$vazios = dia_da_semana($primeiro) % 7; // semana começa no domingo
$total = (int) (new DateTimeImmutable($primeiro))->format('t');
$hoje = hoje();
$soma = soma_em_aberto(array_merge([], ...array_values($grupos)));
?>
<?= cabecalho($razao ? 'Calendário · ' . $razao['nome'] : 'Calendário', $razao ? "/razoes/{$razao['id']}" : '/', $dias ? '<a href="' . e(link_calendario($mes, [], $base)) . '">Limpar</a>' : '') ?>
<main>
    <nav class="mes">
        <a href="<?= e(link_calendario($anterior, $dias, $base)) ?>" aria-label="Mês anterior">‹</a>
        <h2><?= nome_do_mes($mes) ?></h2>
        <a href="<?= e(link_calendario($proximo, $dias, $base)) ?>" aria-label="Próximo mês">›</a>
    </nav>
    <div class="grade" role="grid">
        <?php foreach (['D', 'S', 'T', 'Q', 'Q', 'S', 'S'] as $s): ?><span class="semana"><?= $s ?></span><?php endforeach ?>
        <?php for ($i = 0; $i < $vazios; $i++): ?><span></span><?php endfor ?>
        <?php for ($n = 1; $n <= $total; $n++):
            $dia = sprintf('%s-%02d', $mes, $n);
            $sel = in_array($dia, $dias, true);
            $novos = $sel ? array_values(array_diff($dias, [$dia])) : [...$dias, $dia];
            $classes = trim(($sel ? 'sel ' : '') . ($dia === $hoje ? 'hoje ' : '') . (isset($comPagamento[$dia]) ? 'tem' : ''));
            ?>
            <a class="dia <?= $classes ?>" href="<?= e(link_calendario($mes, $novos, $base)) ?>"
               aria-pressed="<?= $sel ? 'true' : 'false' ?>"
               aria-label="<?= data_br($dia) . (isset($comPagamento[$dia]) ? ', tem boleto' : '') ?>"><?= $n ?></a>
        <?php endfor ?>
    </div>

    <section class="cartao destaque">
        <?php if (!$dias): ?>
            <p>Toque nos dias para somar os boletos. Dá para escolher vários dias.</p>
        <?php else: ?>
            <p>Soma de <?= count($dias) ?> <?= count($dias) === 1 ? 'dia selecionado' : 'dias selecionados' ?></p>
            <p class="grande"><?= reais($soma) ?></p>
        <?php endif ?>
    </section>

    <?php foreach ($grupos as $dia => $lista): ?>
        <h3><?= dia_com_semana($dia) ?> · <?= reais(soma_em_aberto($lista)) ?></h3>
        <?php foreach ($lista as $b): ?>
            <div class="cartao boleto">
                <span class="info">
                    <strong><?= e($b['beneficiario']) ?></strong>
                    <?php if (!$razao): ?><span><?= e($nomesRazoes[$b['razao_id']] ?? '') ?></span><?php endif ?>
                    <span>Vence <?= data_br($b['vencimento']) ?></span>
                </span>
                <span class="valor"><strong><?= reais((int) $b['valor_centavos']) ?></strong></span>
            </div>
        <?php endforeach ?>
    <?php endforeach ?>
    <?php if ($dias && !$grupos): ?><p>Nenhum boleto em aberto nos dias selecionados.</p><?php endif ?>
</main>
