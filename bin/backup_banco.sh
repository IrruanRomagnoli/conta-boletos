#!/bin/bash
# Backup diário do banco (cron): bash bin/backup_banco.sh
# Grava backups/AAAA-MM-DD.sql.gz FORA da pasta pública, só o dono lê, e apaga os com mais de 14 dias.
# É bash (e não PHP) porque o PHP da Hostinger não pode rodar comandos como o mysqldump.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
mkdir -p backups

# Usuário e senha vão num arquivo temporário (só o dono lê), não na linha de comando, onde outros processos veriam.
CRED=$(mktemp)
trap 'rm -f "$CRED"' EXIT
php -r '$c = require "config.php"; preg_match("/host=([^;]+)/", $c["db"]["dsn"], $h);
    $q = fn($s) => "\"" . addcslashes($s, "\\\"") . "\"";
    echo "[client]\nuser=", $q($c["db"]["usuario"]), "\npassword=", $q($c["db"]["senha"]), "\nhost=", $q($h[1]), "\n";' > "$CRED"
BANCO=$(php -r '$c = require "config.php"; preg_match("/dbname=([^;]+)/", $c["db"]["dsn"], $b); echo $b[1];')

# Sem GTID o backup restaura em qualquer banco (com GTID, o MySQL recusa). O MariaDB não tem essa opção.
GTID=""
AJUDA=$(mysqldump --help 2>/dev/null || true)
if [[ $AJUDA == *set-gtid-purged* ]]; then GTID="--set-gtid-purged=OFF"; fi

ARQ="backups/$(date +%F).sql.gz"
# shellcheck disable=SC2086  # $GTID vazio ou uma opção só
if ! mysqldump --defaults-extra-file="$CRED" --single-transaction --no-tablespaces $GTID "$BANCO" | gzip > "$ARQ" \
    || ! gzip -t "$ARQ" || ! gunzip -c "$ARQ" | grep -q "CREATE TABLE"; then
    rm -f "$ARQ"
    echo "Backup FALHOU: nenhum arquivo foi guardado." >&2
    exit 1
fi
find backups -name '*.sql.gz' -mtime +14 -delete
echo "Backup salvo: $ARQ ($(du -k "$ARQ" | cut -f1) KB)"
