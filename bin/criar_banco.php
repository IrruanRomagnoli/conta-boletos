<?php
// Cria o banco (se não existir) e as tabelas. Uso: php bin/criar_banco.php
require dirname(__DIR__) . '/src/inicio.php';
$db = config()['db'];
preg_match('/dbname=([^;]+)/', $db['dsn'], $m) || exit("Coloque dbname=... no dsn do config.php\n");
$semBanco = preg_replace('/dbname=[^;]+;?/', '', $db['dsn']);
conectar($semBanco, $db['usuario'], $db['senha'])->exec("CREATE DATABASE IF NOT EXISTS `{$m[1]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
pdo()->exec(file_get_contents(dirname(__DIR__) . '/sql/schema.sql'));
// A "Função" da razão foi retirada: apaga a coluna em bancos antigos.
if (consulta("SHOW COLUMNS FROM razoes LIKE 'funcao'")->fetch()) {
    pdo()->exec('ALTER TABLE razoes DROP COLUMN funcao');
}
// Bancos criados antes do "Pago no mês" não têm a coluna: acrescenta.
if (!consulta("SHOW COLUMNS FROM boletos LIKE 'pago_em'")->fetch()) {
    pdo()->exec('ALTER TABLE boletos ADD pago_em DATE NULL AFTER pago');
}
// Bancos criados antes do login pelo Firebase não têm a coluna: acrescenta (as antigas ficam sem uso).
if (!consulta("SHOW COLUMNS FROM usuarios LIKE 'firebase_uid'")->fetch()) {
    pdo()->exec('ALTER TABLE usuarios ADD firebase_uid VARCHAR(128) NULL UNIQUE AFTER email');
}
echo "Banco {$m[1]} pronto.\n";
