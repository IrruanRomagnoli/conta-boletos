<?php
// Carrega tudo o que o site, os testes e os scripts precisam.
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require dirname(__DIR__) . '/vendor/autoload.php';
foreach (['comum/datas', 'comum/formatos', 'comum/banco', 'boletos/codigo', 'boletos/leitura_texto',
             'boletos/somas', 'razoes/dados', 'auth/usuarios', 'auth/firebase', 'notificacoes/avisos'] as $arquivo) {
    require __DIR__ . "/$arquivo.php";
}
