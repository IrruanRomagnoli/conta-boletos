<?php require __DIR__ . '/firebase_scripts.view.php'; ?>
<main class="auth">
    <header class="auth-topo">
        <img src="/assets/icone-180.png" alt="" width="88" height="88">
        <h1>Conta Boletos</h1>
        <p>Crie sua conta. Leva menos de um minuto.</p>
    </header>

    <section class="auth-cartao">
        <h2>Criar conta</h2>
        <p class="erro" id="auth-erro" role="alert" hidden></p>
        <?php if (!firebase_ativo()): ?>
            <p class="erro">O login ainda não foi configurado. Preencha “firebase” no config.php (ver README).</p>
        <?php else: ?>
            <?php $verbo = 'Continuar';
            require __DIR__ . '/botoes_sociais.view.php'; ?>
            <form id="form-cadastro">
                <label>Seu nome <input name="nome" autocomplete="name" autocapitalize="words" required></label>
                <label>E-mail <input type="email" name="email" autocomplete="email" inputmode="email" required></label>
                <label>Senha <span class="dica">pelo menos 8 caracteres</span>
                    <input type="password" name="senha" minlength="8" autocomplete="new-password" required></label>
                <label>Repita a senha <input type="password" name="senha2" minlength="8" autocomplete="new-password" required></label>
                <button class="botao">Criar conta</button>
            </form>
        <?php endif ?>
    </section>

    <p class="auth-troca">Já tem conta? <a href="/entrar">Entrar</a></p>
</main>
