<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($titulo) ?> · Conta Boletos</title>
    <meta name="theme-color" content="#475D92">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Conta Boletos">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/assets/icone-180.png">
    <link rel="icon" href="/assets/icone-192.png">
    <link rel="stylesheet" href="/assets/app.css?v=18">
    <script src="/assets/linha.js?v=1" defer></script>
    <script src="/assets/app.js?v=3" defer></script>
</head>
<body data-csrf="<?= e(csrf()) ?>" data-chave-push="<?= e(config()['push']['chave_publica']) ?>">
<?= $conteudo ?>
<footer class="creditos">
    <div><img src="/assets/icone-180.png" alt="" width="28" height="28">
        <p>Conta Boletos — <?= date('Y') ?> — © Irruan Romagnoli. Todos os direitos reservados.</p></div>
</footer>
</body>
</html>
