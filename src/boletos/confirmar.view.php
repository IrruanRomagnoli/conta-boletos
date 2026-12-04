<?php $base = '/razoes/' . $razao['id']; ?>
<?= cabecalho('Confira os dados', null) ?>
<form method="post" action="<?= $base ?>/boletos/novo">
    <main>
        <?= campo_csrf() ?>
        <?php foreach (['beneficiario', 'valor', 'vencimento', 'linha'] as $campo): ?>
            <input type="hidden" name="<?= $campo ?>" value="<?= e($v[$campo]) ?>">
        <?php endforeach ?>
        <?php if (data_distante($v['vencimento'], hoje())): ?><p class="erro" role="alert"><?= AVISO_DATA_DISTANTE ?></p><?php endif ?>
        <dl class="cartao confirmar">
            <dt>Razão</dt><dd><?= e($razao['nome']) ?></dd>
            <dt>Beneficiário</dt><dd><?= e($v['beneficiario']) ?></dd>
            <dt>Valor</dt><dd><?= reais($v['centavos']) ?></dd>
            <dt>Vencimento</dt><dd><?= data_br($v['vencimento']) ?></dd>
            <?php if ($efetivo !== $v['vencimento']): ?>
                <dt>Pagamento efetivo</dt><dd><?= data_br($efetivo) ?> (vence em <?= e(motivo_nao_util($v['vencimento'])) ?>)</dd>
            <?php endif ?>
            <?php if ($v['codigo']): ?>
                <dt>Banco</dt><dd><?= e($v['codigo']['banco']) ?></dd>
                <dt>Linha digitável</dt><dd class="linha-digitavel"><?= e(formatar_linha($v['codigo']['linha_digitavel'])) ?></dd>
            <?php endif ?>
        </dl>
    </main>
    <footer class="rodape dois">
        <button class="botao secundario" name="etapa" value="corrigir">Corrigir</button>
        <button class="botao" name="etapa" value="salvar">Confirmar e salvar</button>
    </footer>
</form>
