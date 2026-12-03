<?php
// Envia o aviso do dia (quantidade e soma dos boletos). Agende no cron às 8h:
//   0 8 * * * php /caminho/conta_boletos_web/bin/enviar_avisos.php
require dirname(__DIR__) . '/src/inicio.php';
echo 'Avisos enviados: ' . enviar_avisos(hoje()) . "\n";
