<?= cabecalho('Adicionar razão', '/') ?>
<form method="post" action="/razoes/nova">
    <main>
        <?= campo_csrf() ?>
        <?php if ($erro): ?><p class="erro" role="alert"><?= e($erro) ?></p><?php endif ?>
        <label>Nome da pessoa no boleto
            <input name="nome" value="<?= e($v['nome'] ?? '') ?>" autocapitalize="words" required></label>
        <label>Observação (opcional)
            <textarea name="observacao" rows="3"><?= e($v['observacao'] ?? '') ?></textarea></label>
    </main>
    <footer class="rodape"><button class="botao">Salvar razão</button></footer>
</form>
