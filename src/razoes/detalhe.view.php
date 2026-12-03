<?php $base = '/razoes/' . $razao['id']; ?>
<?= cabecalho($razao['nome'], '/', $boletos && !$selecionando ? "<a href=\"$base?selecionar\">Selecionar</a>" : '') ?>
<form method="post" action="<?= $base ?>/selecionados">
    <main>
        <?= campo_csrf() ?>
        <section class="cartao">
            <div class="cartao-topo">
                <h2>Em aberto</h2>
                <a class="botao-icone" href="<?= $base ?>/calendario" title="Calendário desta razão" aria-label="Calendário desta razão"><?= icone('calendario') ?></a>
            </div>
            <p class="grande"><?= reais(soma_em_aberto($boletos)) ?></p>
            <p><?= $abertos ?> <?= $abertos === 1 ? 'boleto em aberto' : 'boletos em aberto' ?> · <?= count($boletos) ?> no total</p>
            <?php if ($razao['observacao']): ?><p class="nota"><?= e($razao['observacao']) ?></p><?php endif ?>

            <div class="pagos-mes">
            <nav class="mes">
                <a href="<?= $base ?>?mes=<?= mes_vizinho($mes, -1) ?>" aria-label="Mês anterior">‹</a>
                <h2><?= nome_do_mes($mes) ?></h2>
                <?php if ($mes < substr(hoje(), 0, 7)): ?>
                    <a href="<?= $base ?>?mes=<?= mes_vizinho($mes, 1) ?>" aria-label="Próximo mês">›</a>
                <?php else: ?><span></span><?php endif ?>
            </nav>
            <div class="linha"><span class="linha-titulo">Pago no mês</span>
                <strong class="linha-valor"><?= reais(array_sum(array_map(fn($b) => (int) $b['valor_centavos'], $pagosNoMes))) ?></strong></div>
            <?php if (!$pagosNoMes): ?>
                <p class="suave">Nenhum boleto pago neste mês.</p>
            <?php else: ?>
                <ul class="lista-pagos">
                    <?php foreach ($pagosNoMes as $b): ?>
                        <li><span class="linha-titulo"><?= e($b['beneficiario']) ?>
                                <small>Pago em <?= data_br($b['pago_em']) ?></small></span>
                            <span class="linha-valor"><?= reais((int) $b['valor_centavos']) ?></span></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
            </div>
        </section>

        <?php if (!$boletos): ?><p>Nenhum boleto ainda.</p><?php endif ?>
        <?php foreach ($boletos as $b): ?>
            <?php if ($selecionando): ?><label class="cartao boleto selecionavel">
                <input type="checkbox" name="ids[]" value="<?= $b['id'] ?>">
            <?php else: ?><div class="cartao boleto"><?php endif ?>
                <span class="info">
                    <strong><?= e($b['beneficiario']) ?></strong>
                    <span>Vence <?= data_br($b['vencimento']) ?></span>
                    <?php if ($b['pagamento_efetivo'] !== $b['vencimento']): ?>
                        <span>Pagar em <?= data_br($b['pagamento_efetivo']) ?></span>
                    <?php endif ?>
                </span>
                <span class="valor">
                    <strong><?= reais((int) $b['valor_centavos']) ?></strong>
                    <?= $b['pago'] ? '<span class="pago">PAGO</span>' : '<span>Em aberto</span>' ?>
                </span>
            <?= $selecionando ? '</label>' : '</div>' ?>
        <?php endforeach ?>

        <?php if (!$selecionando):
            $n = count($boletos);
            $aviso = "Remover a razão “{$razao['nome']}”" . ($n ? ' e ' . ($n === 1 ? 'o boleto dela' : "os $n boletos dela") : '')
                . '? Isso não pode ser desfeito.'; ?>
            <button class="botao texto perigo" formaction="<?= $base ?>/remover" data-confirmar="<?= e($aviso) ?>">Remover razão</button>
        <?php endif ?>
    </main>

    <footer class="rodape">
        <?php if ($selecionando): ?>
            <p class="centro">Toque nos boletos para selecionar.</p>
            <div class="dois">
                <button class="botao" name="acao" value="pagar">Marcar como pago</button>
                <button class="botao secundario" name="acao" value="remover"
                        data-confirmar="Remover os boletos selecionados? Isso não pode ser desfeito.">Remover</button>
            </div>
            <a class="botao texto" href="<?= $base ?>">Cancelar</a>
        <?php else: ?>
            <a class="botao" href="<?= $base ?>/boletos/novo?camera">Ler boleto com a câmera</a>
            <a class="botao secundario" href="<?= $base ?>/boletos/novo">Digitar linha digitável</a>
        <?php endif ?>
    </footer>
</form>
