#!/usr/bin/env bash
# Creates the portfolio database and its own MySQL user (only that database, only from localhost).
# Refuses to touch anything that already exists. The password is generated here, never typed or shown in chat:
# it is saved in a root-only file and printed once on this terminal.
#   sudo bash /var/www/Portfolio/deploy/mysql-setup.sh
set -euo pipefail
. "$(dirname "$0")/lib.sh"
need_root

CRED_FILE="/root/.${DB_NAME}-db.txt"

have mysql || { echo "${R}mysql client not found${N}"; exit 1; }
mysql -e "SELECT 1;" >/dev/null 2>&1 || { echo "${R}Cannot open a MySQL session as root. Run it as root with socket auth, or export MYSQL_PWD / use ~/.my.cnf.${N}"; exit 1; }

if mysql -N -e "SHOW DATABASES LIKE '$DB_NAME';" | grep -q .; then echo "${R}Database '$DB_NAME' already exists: not touching it.${N} Pick another name: DB_NAME=... bash $0"; exit 1; fi
if [ "$(mysql -N -e "SELECT COUNT(*) FROM mysql.user WHERE User='$DB_USER' AND Host='localhost';")" -gt 0 ]; then echo "${R}MySQL user '$DB_USER'@'localhost' already exists: not touching it.${N} Pick another: DB_USER=... bash $0"; exit 1; fi

PASS="$(openssl rand -base64 36 | tr -dc 'A-Za-z0-9' | cut -c1-28)"
[ "${#PASS}" -ge 24 ] || { echo "${R}could not generate a password${N}"; exit 1; }

mysql <<SQL
CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB_USER'@'localhost' IDENTIFIED BY '$PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

umask 077
cat > "$CRED_FILE" <<TXT
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=$PASS
TXT

echo "${G}Created database '$DB_NAME' and user '$DB_USER'@'localhost' (access to that database only).${N}"
echo "Put these lines in $APP_DIR/back/.env (they are saved, root-only, in $CRED_FILE):"
echo
cat "$CRED_FILE"
echo
echo "Delete $CRED_FILE once the .env is filled in."
