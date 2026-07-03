#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

DATA_DIR="database/mysql-data"
RUN_DIR="storage/mysql-run"
SOCKET="$RUN_DIR/mysqld.sock"
PID_FILE="$RUN_DIR/mysqld.pid"
LOG_FILE="storage/logs/mariadb-local.err"
PORT="${DB_PORT:-3306}"
HOST="${DB_HOST:-127.0.0.1}"
DB_USER="${DB_USERNAME:-autoshare}"
DB_PASS="${DB_PASSWORD:-autoshare}"
XAMPP_MYSQL="/opt/lampp/bin/mysql"

mkdir -p "$RUN_DIR" storage/logs

load_env() {
    if [ -f .env ]; then
        # shellcheck disable=SC2046
        export $(grep -E '^DB_(HOST|PORT|USERNAME|PASSWORD)=' .env | xargs) 2>/dev/null || true
        HOST="${DB_HOST:-$HOST}"
        PORT="${DB_PORT:-$PORT}"
        DB_USER="${DB_USERNAME:-$DB_USER}"
        DB_PASS="${DB_PASSWORD:-$DB_PASS}"
    fi
}

load_env

is_reachable() {
    mariadb -h "$HOST" -P "$PORT" -u "$DB_USER" -p"$DB_PASS" -e "SELECT 1" >/dev/null 2>&1
}

apply_setup_sql() {
    local mysql_cmd="$1"
    echo "==> Application de database/setup-mysql.sql via ${mysql_cmd}"
    "$mysql_cmd" -u root < database/setup-mysql.sql
}

cleanup_stale_runtime() {
    if [ -f "$PID_FILE" ]; then
        local pid
        pid="$(cat "$PID_FILE" 2>/dev/null || true)"
        if [ -n "$pid" ] && kill -0 "$pid" 2>/dev/null; then
            return 0
        fi
        rm -f "$PID_FILE" "$SOCKET"
    fi
}

if is_reachable; then
    echo "==> MySQL/MariaDB déjà accessible sur ${HOST}:${PORT} (utilisateur ${DB_USER})"
    exit 0
fi

if [ -x "$XAMPP_MYSQL" ] && "$XAMPP_MYSQL" -u root -e "SELECT 1" >/dev/null 2>&1; then
    echo "==> XAMPP MySQL détecté sur le port ${PORT}"
    apply_setup_sql "$XAMPP_MYSQL"

    if is_reachable; then
        echo "==> Connexion OK via XAMPP — base autoshare prête"
        exit 0
    fi

    echo "==> XAMPP actif mais connexion ${DB_USER}@${HOST}:${PORT} impossible."
    echo "    Vérifiez DB_USERNAME et DB_PASSWORD dans .env"
    exit 1
fi

if systemctl is-active --quiet mariadb 2>/dev/null || systemctl is-active --quiet mysql 2>/dev/null; then
    echo "==> Service système MariaDB/MySQL actif — configuration utilisateur…"
    if mariadb -u root -e "SELECT 1" >/dev/null 2>&1; then
        apply_setup_sql "mariadb"
    elif sudo mariadb -e "SELECT 1" >/dev/null 2>&1; then
        sudo mariadb < database/setup-mysql.sql
    fi

    if is_reachable; then
        echo "==> Connexion OK via service système"
        exit 0
    fi

    echo "==> Service système actif mais connexion ${DB_USER}@${HOST}:${PORT} impossible."
    exit 1
fi

cleanup_stale_runtime

if [ -S "$SOCKET" ] && mariadb -S "$SOCKET" -u root -e "SELECT 1" >/dev/null 2>&1; then
    echo "==> Instance locale MariaDB déjà démarrée (socket: $SOCKET)"
    mariadb -S "$SOCKET" -u root < database/setup-mysql.sql
    exit 0
fi

if ss -tlnH | grep -q ":${PORT} "; then
    echo "==> Le port ${PORT} est occupé par un autre serveur MySQL."
    echo "    Si vous utilisez XAMPP : /opt/lampp/lampp startmysql"
    echo "    Puis relancez : bash scripts/start-mariadb.sh"
    exit 1
fi

echo "==> Démarrage d'une instance MariaDB locale (sans sudo)..."

if [ ! -d "$DATA_DIR/mysql" ]; then
    mariadb-install-db --datadir="$DATA_DIR" --auth-root-authentication-method=normal --skip-test-db
fi

nohup /usr/bin/mariadbd-safe \
    --datadir="$DATA_DIR" \
    --port="$PORT" \
    --socket="$SOCKET" \
    --pid-file="$PID_FILE" \
    --bind-address=127.0.0.1 \
    --log-error="$LOG_FILE" \
    >/dev/null 2>&1 &

for _ in $(seq 1 30); do
    if mariadb -S "$SOCKET" -u root -e "SELECT 1" >/dev/null 2>&1; then
        break
    fi
    sleep 1
done

if ! mariadb -S "$SOCKET" -u root -e "SELECT 1" >/dev/null 2>&1; then
    echo "==> Échec du démarrage MariaDB locale."
    echo "    Consultez : $LOG_FILE"
    tail -20 "$LOG_FILE" 2>/dev/null || true
    exit 1
fi

mariadb -S "$SOCKET" -u root < database/setup-mysql.sql

echo "==> MariaDB locale prête sur ${HOST}:${PORT}"
echo "    Utilisateur : ${DB_USER} / ${DB_PASS} — base : autoshare"
