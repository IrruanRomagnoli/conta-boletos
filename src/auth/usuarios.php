<?php
// Contas do site. A senha e o login social ficam no Firebase (ver firebase.php).

function usuario_por_email(string $email): ?array
{
    return consulta('SELECT * FROM usuarios WHERE email = ?', [mb_strtolower(trim($email))])->fetch() ?: null;
}

function usuario_por_id(int $id): ?array
{
    return consulta('SELECT * FROM usuarios WHERE id = ?', [$id])->fetch() ?: null;
}
