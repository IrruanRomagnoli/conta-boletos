<?php if (firebase_ativo()):
    $f = firebase_config();
    // Só o necessário para o navegador falar com o Firebase. Estes valores são públicos.
    $publico = ['apiKey' => $f['api_key'], 'authDomain' => $f['auth_domain'], 'projectId' => $f['project_id'], 'appId' => $f['app_id']];
    ?>
    <div id="firebase-config" data-config="<?= e(json_encode($publico)) ?>" hidden></div>
    <script src="/assets/vendor/firebase/firebase-app-compat.js" defer></script>
    <script src="/assets/vendor/firebase/firebase-auth-compat.js" defer></script>
    <script src="/assets/entrar.js?v=1" defer></script>
<?php endif ?>
