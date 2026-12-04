<?php
$base = '/razoes/' . $razao['id'];
$erro = fn(string $campo) => isset($erros[$campo]) ? '<span class="erro-campo" role="alert">' . e($erros[$campo]) . '</span>' : '';
?>
<?= cabecalho('Novo boleto · ' . $razao['nome'], $base) ?>
<form method="post" action="<?= $base ?>/boletos/novo" id="form-boleto">
    <main>
        <?= campo_csrf() ?>
        <input type="hidden" name="etapa" value="revisar">
        <?php if (isset($erros['duplicado'])): // no topo: depois da câmera a tela volta ao começo ?>
            <p class="erro" role="alert"><?= e($erros['duplicado']) ?></p>
        <?php endif ?>

        <label class="botao <?= $camera ? '' : 'secundario' ?>" id="botao-camera">
            Ler boleto com a câmera
            <input type="file" accept="image/*" capture="environment" id="foto" hidden>
        </label>
        <div id="scanner" class="scanner" data-abrir="<?= $camera ? '1' : '' ?>" role="dialog" aria-modal="true" aria-label="Escaneie o código de barras" hidden>
            <video id="scanner-video" playsinline muted autoplay></video>
            <div class="scanner-topo">
                <button type="button" class="scanner-voltar" id="scanner-voltar" aria-label="Voltar">‹</button>
                <h2>Escaneie o código de barras</h2>
            </div>
            <div class="scanner-moldura"></div>
            <p class="scanner-dica" id="scanner-dica">Deite o celular e aproxime do código de barras</p>
            <button type="button" class="scanner-manual" id="scanner-manual">Digitar manualmente</button>
        </div>
        <div id="leitura" class="avisos-leitura" aria-live="polite"></div>

        <label>Beneficiário (quem recebe)
            <input name="beneficiario" id="beneficiario" value="<?= e($v['beneficiario'] ?? '') ?>" autocapitalize="characters" required>
            <?= $erro('beneficiario') ?></label>
        <?php if ($usados): ?>
            <p class="nota">Usados antes (toque para preencher):</p>
            <div class="chips">
                <?php foreach ($usados as $nome): ?>
                    <button type="button" class="chip-botao" data-beneficiario="<?= e($nome) ?>"><?= e($nome) ?></button>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <label>Valor
            <input name="valor" id="valor" value="<?= e($v['valor'] ?? '') ?>" inputmode="decimal" placeholder="Ex.: 150,75" required>
            <?= $erro('valor') ?></label>

        <label>Vencimento
            <input type="date" name="vencimento" id="vencimento" value="<?= e($v['vencimento'] ?? '') ?>" required>
            <?= $erro('vencimento') ?></label>
        <p id="aviso-efetivo" class="cartao aviso" hidden></p>

        <label>Linha digitável (opcional)
            <textarea name="linha" id="linha" rows="2" inputmode="numeric"><?= e($v['linha'] ?? '') ?></textarea>
            <span class="nota" id="banco">47 números. Valor e vencimento são preenchidos sozinhos.</span>
            <span class="erro-campo" id="linha-erro" role="alert" hidden></span>
            <?= $erro('linha') ?></label>
    </main>
    <footer class="rodape dois">
        <a class="botao secundario" href="<?= $base ?>">Cancelar</a>
        <button class="botao">Salvar boleto</button>
    </footer>
</form>
