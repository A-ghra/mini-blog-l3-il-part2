#!/usr/bin/env bash
# Recharge le code Laravel — OPcache désactivé sur le worker PHP réel.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${1:-8000}"
LOG="${ROOT}/storage/logs/server.log"

cd "$ROOT"
php artisan optimize:clear

pkill -f "php.*artisan serve.*${PORT}" 2>/dev/null || true
pkill -f "php8.3 -S 127.0.0.1:${PORT}" 2>/dev/null || true
pkill -f "php -S 127.0.0.1:${PORT}" 2>/dev/null || true
sleep 1

mkdir -p storage/logs
: > "${LOG}"

source "${ROOT}/scripts/lib/laravel-serve.sh"
start_laravel_server "${ROOT}" "${PORT}" "${LOG}"

sleep 2
if curl -sf "http://127.0.0.1:${PORT}/up" >/dev/null; then
    echo "Serveur OK : http://127.0.0.1:${PORT} (OPcache off sur le worker)"
else
    echo "Échec démarrage — voir ${LOG}" >&2
    tail -20 "${LOG}" 2>/dev/null || true
    exit 1
fi
