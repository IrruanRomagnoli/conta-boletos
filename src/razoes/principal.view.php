<?php
/** Valor de uma linha do resumo: "2 · R$ 850,00", ou "Nenhum" quando não há boleto. */
$resumo = fn(array $bs) => $bs ? count($bs) . ' · ' . reais(soma_em_aberto($bs)) : '<span class="suave">Nenhum</span>';
?>
<?= cabecalho('Conta Boletos', null,
    '<a class="botao-icone com-rotulo" href="/calendario">' . icone('calendario') . '<span>Calendário</span></a>'
    . '<form method="post" action="/sair">' . campo_csrf() . '<button class="botao-icone com-rotulo" title="Sair da conta" '
    . 'data-confirmar="Sair da conta?">' . icone('sair') . '<span>Sair</span></button></form>') ?>
<main>
    <section class="cartao">
        <h2>Próximos 7 dias</h2>
        <p class="grande"><?= reais(soma_em_aberto($semana)) ?></p>
        <?php if ($semana): ?>
            <div class="linha"><span class="linha-titulo">Hoje</span><span class="linha-valor"><?= $resumo($deHoje) ?></span></div>
            <div class="linha">
                <span class="linha-titulo">Segunda, <?= date('j/n', strtotime($segunda)) ?>
                    <small>inclui sáb. e dom.</small></span>
                <span class="linha-valor"><?= $resumo($deSegunda) ?></span>
            </div>
        <?php endif ?>
    </section>

    <div id="avisos" class="cartao avisos" hidden>
        <p id="avisos-texto">Receba um aviso no dia de pagar os boletos.</p>
        <button type="button" class="botao secundario" id="ativar-avisos">Ativar avisos</button>
    </div>

    <h2 class="secao">Razões</h2>
    <?php if (!$razoes): ?>
        <div class="cartao vazio">
            <p>Nenhuma razão ainda</p>
            <a class="botao" href="/razoes/nova">+ Adicionar razão</a>
        </div>
    <?php endif ?>
    <?php foreach ($razoes as $r):
        $bs = $porRazao[$r['id']] ?? [];
        $abertos = array_values(array_filter($bs, fn($b) => !$b['pago'])); // já em ordem de pagamento
        ?>
        <section class="cartao razao">
            <a class="razao-link" href="/razoes/<?= $r['id'] ?>">
                <strong><?= e($r['nome']) ?></strong>
                <span>Em aberto: <?= reais(soma_em_aberto($bs)) ?></span>
                <span><?= $abertos ? 'Próximo vencimento ' . data_br($abertos[0]['vencimento']) : 'Sem boletos em aberto' ?></span>
            </a>
            <a class="botao pequeno claro" href="/razoes/<?= $r['id'] ?>/boletos/novo">+ Boleto</a>
        </section>
    <?php endforeach ?>
</main>
<?php if ($razoes): // com a lista vazia, o botão já está dentro da área vazia ?>
    <footer class="rodape"><a class="botao" href="/razoes/nova">+ Adicionar razão</a></footer>
<?php endif ?>
