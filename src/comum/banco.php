<?php

function config(): array
{
    static $c = null;
    if ($c === null) {
        $c = require dirname(__DIR__, 2) . '/config.php';
        // Os testes de segurança sobem um servidor apontando para o banco de teste.
        if ($dsn = getenv('CONTA_BOLETOS_DSN')) {
            $c['db']['dsn'] = $dsn;
        }
    }
    return $c;
}

/** Conexão única. Os testes passam a conexão do banco de teste uma vez. */
function pdo(?PDO $trocar = null): PDO
{
    static $pdo = null;
    if ($trocar !== null) {
        $pdo = $trocar;
    }
    if ($pdo === null) {
        $db = config()['db'];
        $pdo = conectar($db['dsn'], $db['usuario'], $db['senha']);
    }
    return $pdo;
}

function conectar(string $dsn, string $usuario, string $senha): PDO
{
    $pdo = new PDO($dsn, $usuario, $senha, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '-03:00'");
    return $pdo;
}

function consulta(string $sql, array $params = []): PDOStatement
{
    $st = pdo()->prepare($sql);
    $st->execute($params);
    return $st;
}

function ultimo_id(): int
{
    return (int) pdo()->lastInsertId();
}
