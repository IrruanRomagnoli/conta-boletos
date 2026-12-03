<?php
// Gera as chaves dos avisos (VAPID). Copie as duas para o config.php, em 'push'. Gere uma vez só:
// trocar as chaves desativa os avisos de quem já tinha ativado.
require dirname(__DIR__) . '/vendor/autoload.php';
$k = Minishlink\WebPush\VAPID::createVapidKeys();
echo "'chave_publica' => '{$k['publicKey']}',\n'chave_privada' => '{$k['privateKey']}',\n";
