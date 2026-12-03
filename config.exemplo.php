<?php
// Copie para config.php e preencha. O config.php NÃO deve ir para o git (tem senhas).
return [
    'url_base' => 'http://localhost:8000',   // na hospedagem: https://seu-dominio.com.br

    'db' => [
        'dsn' => 'mysql:host=127.0.0.1;dbname=conta_boletos;charset=utf8mb4',
        'usuario' => 'root',
        'senha' => '',
    ],

    // Login pelo Firebase Authentication (só login; os dados ficam no MySQL). Ver README.
    // Firebase Console › Configurações do projeto › Seus apps › app da Web › configuração.
    // A api_key do Firebase é pública por natureza (vai para o navegador); não é senha.
    'firebase' => [
        'api_key' => '',
        'auth_domain' => '',          // ex.: seu-projeto.firebaseapp.com
        'project_id' => '',
        'app_id' => '',
        'provedores' => ['google'],   // acrescente 'apple' depois de configurar a Apple no Firebase
    ],

    // Avisos (Web Push). Gere com: php bin/gerar_chaves_push.php
    'push' => [
        'assunto' => 'mailto:voce@exemplo.com',
        'chave_publica' => '',
        'chave_privada' => '',
    ],
];
