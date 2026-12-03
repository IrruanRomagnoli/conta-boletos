#!/bin/bash
# Pede a senha do banco sem mostrar na tela e grava no config.php (o PHP da Hostinger não pode esconder a digitação).
read -rsp "Cole a senha do banco e aperte Enter (nada aparece enquanto você cola, é normal): " SENHA
echo
printf '%s\n' "$SENHA" | php "$(dirname "$0")/definir_senha_banco.php"
unset SENHA
