<?php
// Grava a senha do banco no config.php. Use pelo bin/definir_senha_banco.sh (ele esconde o que você cola).
// Recebe a senha pela entrada padrão; antes de salvar, testa se ela conecta no banco.
$arquivo = dirname(__DIR__) . '/config.php';
$c = require $arquivo;
$senha = rtrim((string) fgets(STDIN), "\r\n");

if ($senha === '') {
    exit("Nenhuma senha colada. Nada foi alterado.\n");
}
try {
    new PDO($c['db']['dsn'], $c['db']['usuario'], $senha);
} catch (PDOException $e) {
    fwrite(STDERR, "Essa senha não entrou no banco. Nada foi alterado. Confira a senha no hPanel e tente de novo.\n");
    exit(1);
}

$c['db']['senha'] = $senha;
$tmp = "$arquivo.novo";
umask(077);
file_put_contents($tmp, "<?php\n// Configuração do SERVIDOR (não vem do Mac). Só esta conta lê (chmod 600).\nreturn " . var_export($c, true) . ";\n");
chmod($tmp, 0600);
rename($tmp, $arquivo); // troca de uma vez: nunca fica um config.php pela metade
echo "Senha conferida e salva. Pode fechar o Terminal.\n";
