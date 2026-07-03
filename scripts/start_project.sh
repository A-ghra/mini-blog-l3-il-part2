#!/usr/bin/env bash
#
# Démarre Laravel + Cloudflare Tunnel en une seule commande.
# Usage :
#   bash scripts/start_project.sh
#   bash scripts/start_project.sh --debug
#
set -euo pipefail

# ─── Couleurs ────────────────────────────────────────────────────────────────
readonly RED='\033[0;31m'
readonly GREEN='\033[0;32m'
readonly YELLOW='\033[1;33m'
readonly BLUE='\033[0;34m'
readonly NC='\033[0m'

info()    { echo -e "${BLUE}==>${NC} $*"; }
success() { echo -e "${GREEN}✅${NC} $*"; }
warn()    { echo -e "${YELLOW}⚠️${NC}  $*"; }
error()   { echo -e "${RED}❌${NC} $*" >&2; }

# ─── Configuration ───────────────────────────────────────────────────────────
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
readonly PORT=8000
readonly LARAVEL_URL="http://127.0.0.1:${PORT}"
readonly SERVER_LOG="${PROJECT_ROOT}/storage/logs/server.log"
readonly TUNNEL_LOG="${PROJECT_ROOT}/storage/logs/tunnel.log"
readonly ENV_FILE="${PROJECT_ROOT}/.env"
DEBUG_MODE=0

ARTISAN_PID=""
CLOUDFLARED_PID=""
CLEANUP_DONE=0

usage() {
    cat <<EOF
Usage: bash scripts/start_project.sh [options]

Options:
  --debug    Affiche les logs Laravel en temps réel après le démarrage
  --help     Affiche cette aide

Exemple:
  bash scripts/start_project.sh
  bash scripts/start_project.sh --debug
EOF
}

parse_args() {
    for arg in "$@"; do
        case "${arg}" in
            --debug) DEBUG_MODE=1 ;;
            --help|-h) usage; exit 0 ;;
            *)
                error "Option inconnue : ${arg}"
                usage
                exit 1
                ;;
        esac
    done
}

cleanup() {
    if [ "${CLEANUP_DONE}" -eq 1 ]; then
        return 0
    fi
    CLEANUP_DONE=1

    echo ""
    warn "Arrêt des services…"

    if [ -n "${CLOUDFLARED_PID}" ] && kill -0 "${CLOUDFLARED_PID}" 2>/dev/null; then
        kill "${CLOUDFLARED_PID}" 2>/dev/null || true
    fi
    pkill -f "cloudflared tunnel --url" 2>/dev/null || true

    if [ -n "${ARTISAN_PID}" ] && kill -0 "${ARTISAN_PID}" 2>/dev/null; then
        kill "${ARTISAN_PID}" 2>/dev/null || true
    fi
    pkill -f "php artisan serve --host=127.0.0.1 --port=${PORT}" 2>/dev/null || true

    success "Processus arrêtés."
}

trap cleanup EXIT INT TERM

free_port() {
    info "Vérification du port ${PORT}…"

    local pids=""

    if command -v lsof >/dev/null 2>&1; then
        pids="$(lsof -t -i:"${PORT}" 2>/dev/null || true)"
    elif command -v ss >/dev/null 2>&1; then
        pids="$(ss -lptn "sport = :${PORT}" 2>/dev/null | grep -oP 'pid=\K[0-9]+' || true)"
    fi

    if [ -n "${pids}" ]; then
        warn "Port ${PORT} occupé par PID ${pids}. Fermeture…"
        # shellcheck disable=SC2086
        kill -9 ${pids} 2>/dev/null || true
        sleep 1
    else
        success "Port ${PORT} libre"
    fi
}

wait_for_laravel() {
    local attempt

    for attempt in $(seq 1 30); do
        if curl -sf --max-time 2 "${LARAVEL_URL}/up" >/dev/null 2>&1; then
            return 0
        fi
        if curl -sfI --max-time 2 "${LARAVEL_URL}" >/dev/null 2>&1; then
            return 0
        fi
        sleep 1
    done

    return 1
}

extract_tunnel_url() {
    local attempt
    local url=""

    for attempt in $(seq 1 45); do
        url="$(grep -oE 'https://[a-zA-Z0-9-]+\.trycloudflare\.com' "${TUNNEL_LOG}" 2>/dev/null | tail -1 || true)"
        if [ -n "${url}" ]; then
            echo "${url}"
            return 0
        fi
        if [ -n "${CLOUDFLARED_PID}" ] && ! kill -0 "${CLOUDFLARED_PID}" 2>/dev/null; then
            return 1
        fi
        sleep 1
    done

    return 1
}

update_env_for_labpay() {
    local public_url="$1"

    [ -f "${ENV_FILE}" ] || return 0

    local tunnel_host="${public_url#https://}"
    tunnel_host="${tunnel_host#http://}"
    local callback_url="${public_url}/api/labpay/webhook"

    if grep -q '^APP_URL=' "${ENV_FILE}"; then
        sed -i "s|^APP_URL=.*|APP_URL=${public_url}|" "${ENV_FILE}"
    else
        echo "APP_URL=${public_url}" >> "${ENV_FILE}"
    fi

    if grep -q '^LABPAY_CALLBACK_URL=' "${ENV_FILE}"; then
        sed -i "s|^LABPAY_CALLBACK_URL=.*|LABPAY_CALLBACK_URL=${callback_url}|" "${ENV_FILE}"
    else
        echo "LABPAY_CALLBACK_URL=${callback_url}" >> "${ENV_FILE}"
    fi

    php artisan config:clear >/dev/null 2>&1 || true
    success "APP_URL et LABPAY_CALLBACK_URL mis à jour"
}

print_summary() {
    local public_url="$1"

    echo ""
    echo -e "${GREEN}====================================${NC}"
    echo -e "${GREEN}Serveur Laravel actif${NC} : ${LARAVEL_URL}"
    echo -e "${GREEN}Tunnel Cloudflare actif${NC}"
    echo ""
    echo -e "${BLUE}🔗 URL publique :${NC}"
    echo -e "${BLUE}${public_url}${NC}"
    echo ""
    echo -e "${BLUE}🔗 Webhook LabPay :${NC}"
    echo -e "${BLUE}${public_url}/api/labpay/webhook${NC}"
    echo ""
    echo -e "${GREEN}Système prêt pour les paiements LabPay.${NC}"
    echo -e "${GREEN}====================================${NC}"
    echo ""
    info "Logs serveur : tail -f ${SERVER_LOG}"
    info "Logs tunnel  : tail -f ${TUNNEL_LOG}"
    info "Ctrl+C pour tout arrêter."
    echo ""
}

# ─── Main ────────────────────────────────────────────────────────────────────
parse_args "$@"

cd "${PROJECT_ROOT}"

if ! command -v php >/dev/null 2>&1; then
    error "PHP introuvable. Installez PHP 8.2+."
    exit 1
fi

if ! command -v cloudflared >/dev/null 2>&1; then
    error "cloudflared introuvable. Voir CLOUDFLARE_TUNNEL.md"
    exit 1
fi

if ! command -v curl >/dev/null 2>&1; then
    error "curl introuvable."
    exit 1
fi

if [ ! -f "${PROJECT_ROOT}/artisan" ]; then
    error "Projet Laravel introuvable (artisan absent)."
    exit 1
fi

mkdir -p "${PROJECT_ROOT}/storage/logs"

free_port

pkill -f "cloudflared tunnel --url" 2>/dev/null || true
sleep 1

info "Nettoyage cache Laravel…"
php artisan optimize:clear >/dev/null 2>&1 || true
php artisan config:clear >/dev/null 2>&1 || true
php artisan cache:clear >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

info "Démarrage du serveur Laravel…"
: > "${SERVER_LOG}"
# artisan serve relance un worker php -S SANS hériter de -d opcache.enable=0
source "${SCRIPT_DIR}/lib/laravel-serve.sh"
start_laravel_server "${PROJECT_ROOT}" "${PORT}" "${SERVER_LOG}"
ARTISAN_PID=$!

info "Attente du serveur (3 s)…"
sleep 3

if ! wait_for_laravel; then
    error "Laravel ne répond pas sur ${LARAVEL_URL}."
    error "Consultez : tail -20 ${SERVER_LOG}"
    tail -20 "${SERVER_LOG}" 2>/dev/null || true
    exit 1
fi

success "Serveur Laravel prêt"
curl -sfI "${LARAVEL_URL}" >/dev/null 2>&1 && info "Backend OK ($(curl -sfI -o /dev/null -w '%{http_code}' "${LARAVEL_URL}" 2>/dev/null || echo '?'))"

info "Démarrage Cloudflare Tunnel…"
: > "${TUNNEL_LOG}"
cloudflared tunnel --url "${LARAVEL_URL}" >> "${TUNNEL_LOG}" 2>&1 &
CLOUDFLARED_PID=$!

PUBLIC_URL=""
if ! PUBLIC_URL="$(extract_tunnel_url)"; then
    error "Échec du tunnel Cloudflare — URL publique introuvable."
    error "Consultez : tail -30 ${TUNNEL_LOG}"
    tail -30 "${TUNNEL_LOG}" 2>/dev/null || true
    exit 1
fi

success "Tunnel Cloudflare prêt"
update_env_for_labpay "${PUBLIC_URL}"
print_summary "${PUBLIC_URL}"

if [ "${DEBUG_MODE}" -eq 1 ]; then
    info "Mode debug — logs serveur en direct (Ctrl+C pour quitter)…"
    tail -f "${SERVER_LOG}"
fi

wait "${CLOUDFLARED_PID}" 2>/dev/null || true
warn "Le tunnel Cloudflare s'est arrêté."
