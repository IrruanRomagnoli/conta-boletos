<?php require __DIR__ . '/firebase_scripts.view.php'; ?>
<main class="auth">
    <header class="auth-topo">
        <img src="/assets/icone-180.png" alt="" width="88" height="88">
        <h1>Conta Boletos</h1>
        <p>Seus boletos organizados e pagos em dia.</p>
    </header>

    <section class="auth-cartao">
        <h2>Entrar</h2>
        <p class="erro" id="auth-erro" role="alert" hidden></p>
        <p class="sucesso" id="auth-ok" role="status" hidden></p>
        <?php if (!firebase_ativo()): ?>
            <p class="erro">O login ainda não foi configurado. Preencha “firebase” no config.php (ver README).</p>
        <?php else: ?>
            <?php $verbo = 'Entrar';
            require __DIR__ . '/botoes_sociais.view.php'; ?>
            <form id="form-entrar">
                <label>E-mail <input type="email" name="email" id="email" autocomplete="email" inputmode="email" required></label>
                <label>Senha <input type="password" name="senha" autocomplete="current-password" required></label>
                <button class="botao">Entrar</button>
            </form>
            <button type="button" class="botao texto" id="esqueci">Esqueci minha senha</button>
        <?php endif ?>
    </section>

    <p class="auth-troca">Ainda não tem conta? <a href="/cadastro">Criar conta</a></p>
</main>
