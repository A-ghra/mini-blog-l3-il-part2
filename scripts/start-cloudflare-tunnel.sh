#!/usr/bin/env bash
#
# Démarre Laravel + Cloudflare Quick Tunnel (trycloudflare.com)
# Usage : ./scripts/start-cloudflare-tunnel.sh [port]
#
set -euo pipefail

# ─── Couleurs ────────────────────────────────────────────────────────────────
readonly RED='\033[0;31m'
readonly GREEN='\033[0;32m'
readonly YELLOW='\033[1;33m'
readonly BLUE='\033[0;34m'
readonly NC='\033[0m'

info()    { echo -e "${BLUE}==>${NC} $*"; }
success() { echo -e "${GREEN}==>${NC} $*"; }
warn()    { echo -e "${YELLOW}==>${NC} $*"; }
error()   { echo -e "${RED}==> ERREUR:${NC} $*" >&2; }

# ─── Configuration ───────────────────────────────────────────────────────────
readonly SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
readonly PORT="${1:-8000}"
readonly LARAVEL_URL="http://127.0.0.1:${PORT}"
readonly ARTISAN_LOG="${PROJECT_ROOT}/storage/logs/artisan-serve.log"
readonly TUNNEL_LOG="${PROJECT_ROOT}/storage/logs/cloudflared.log"
readonly ENV_FILE="${PROJECT_ROOT}/.env"

ARTISAN_PID=""
CLOUDFLARED_PID=""
CLEANUP_DONE=0

# ─── Nettoyage (CTRL+C, fin de tunnel, erreur) ─────────────────────────────
cleanup() {
    if [ "${CLEANUP_DONE}" -eq 1 ]; then
        return 0
    fi
    CLEANUP_DONE=1

    echo ""
    warn "Arrêt des services…"

    if [ -n "${CLOUDFLARED_PID}" ] && kill -0 "${CLOUDFLARED_PID}" 2>/dev/null; then
        kill "${CLOUDFLARED_PID}" 2>/dev/null || true
        wait "${CLOUDFLARED_PID}" 2>/dev/null || true
    fi

    # Arrêter aussi les autres tunnels rapides éventuels
    pkill -f "cloudflared tunnel --url" 2>/dev/null || true

    if [ -n "${ARTISAN_PID}" ] && kill -0 "${ARTISAN_PID}" 2>/dev/null; then
        kill "${ARTISAN_PID}" 2>/dev/null || true
        wait "${ARTISAN_PID}" 2>/dev/null || true
    fi

    pkill -f "php artisan serve --host=0.0.0.0 --port=${PORT}" 2>/dev/null || true

    free_port "${PORT}"

    success "Processus arrêtés. Port ${PORT} libéré."
}

trap cleanup EXIT INT TERM

# ─── Utilitaires ─────────────────────────────────────────────────────────────
free_port() {
    local port="$1"
    local pids=""

    if command -v lsof >/dev/null 2>&1; then
        pids="$(lsof -ti :"${port}" 2>/dev/null || true)"
    elif command -v fuser >/dev/null 2>&1; then
        fuser "${port}/tcp" 2>/dev/null || true
        sleep 2
        return 0
    elif command -v ss >/dev/null 2>&1; then
        pids="$(ss -lptn "sport = :${port}" 2>/dev/null | grep -oP 'pid=\K[0-9]+' || true)"
    fi

    if [ -n "${pids}" ]; then
        warn "Port ${port} occupé — arrêt des processus : ${pids}"
        # shellcheck disable=SC2086
        kill -TERM ${pids} 2>/dev/null || true
        sleep 3
        # shellcheck disable=SC2086
        kill -KILL ${pids} 2>/dev/null || true
        sleep 1
    fi
}

wait_for_laravel() {
    local attempt
    info "Attente de Laravel sur ${LARAVEL_URL}…"

    for attempt in $(seq 1 45); do
        if curl -sf --max-time 2 "${LARAVEL_URL}/up" >/dev/null 2>&1; then
            return 0
        fi
        if curl -sf --max-time 2 "${LARAVEL_URL}" >/dev/null 2>&1; then
            return 0
        fi
        sleep 1
    done

    return 1
}

extract_tunnel_url() {
    local log_file="$1"
    local url=""
    local attempt

    for attempt in $(seq 1 45); do
        url="$(grep -oE 'https://[a-zA-Z0-9-]+\.trycloudflare\.com' "${log_file}" 2>/dev/null | tail -1 || true)"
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

update_env_url() {
    local public_url="$1"

    if [ ! -f "${ENV_FILE}" ]; then
        warn "Fichier .env introuvable — APP_URL non mis à jour."
        return 0
    fi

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

    if grep -q '^SANCTUM_STATEFUL_DOMAINS=' "${ENV_FILE}"; then
        sed -i "s|^SANCTUM_STATEFUL_DOMAINS=.*|SANCTUM_STATEFUL_DOMAINS=localhost,localhost:${PORT},127.0.0.1,127.0.0.1:${PORT},${tunnel_host}|" "${ENV_FILE}"
    fi

    php artisan config:clear >/dev/null 2>&1 || true
    php artisan cache:clear >/dev/null 2>&1 || true

    success "APP_URL, LABPAY_CALLBACK_URL et SANCTUM mis à jour dans .env"
}

print_banner() {
    local public_url="$1"

    echo ""
    echo -e "${GREEN}====================================${NC}"
    echo -e "${GREEN}Laravel :${NC} ${LARAVEL_URL}"
    echo ""
    echo -e "${GREEN}Tunnel Cloudflare :${NC}"
    echo -e "${BLUE}${public_url}${NC}"
    echo ""
    echo -e "${GREEN}Webhook LabPay :${NC}"
    echo -e "${BLUE}${public_url}/api/labpay/webhook${NC}"
    echo ""
    echo -e "${GREEN}Le site est accessible publiquement.${NC}"
    echo -e "${GREEN}====================================${NC}"
    echo ""
    info "Logs Laravel  : tail -f ${ARTISAN_LOG}"
    info "Logs tunnel   : tail -f ${TUNNEL_LOG}"
    info "Ctrl+C pour arrêter Laravel et le tunnel."
    echo ""
}

# ─── Vérifications préalables ────────────────────────────────────────────────
cd "${PROJECT_ROOT}"
info "Racine du projet : ${PROJECT_ROOT}"

if ! command -v php >/dev/null 2>&1; then
    error "PHP n'est pas installé ou absent du PATH."
    error "Installez PHP 8.2+ : sudo apt install php-cli php-mysql php-xml php-mbstring"
    exit 1
fi

if ! command -v cloudflared >/dev/null 2>&1; then
    error "cloudflared n'est pas installé."
    error "Installation Ubuntu : voir CLOUDFLARE_TUNNEL.md"
    error "  curl -fsSL https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg"
    error "  sudo apt install cloudflared"
    exit 1
fi

if ! command -v curl >/dev/null 2>&1; then
    error "curl n'est pas installé (requis pour vérifier Laravel)."
    exit 1
fi

if [ ! -f "${PROJECT_ROOT}/artisan" ]; then
    error "Fichier artisan introuvable — ce script doit être lancé depuis un projet Laravel."
    exit 1
fi

mkdir -p "${PROJECT_ROOT}/storage/logs"

# ─── Préparation ─────────────────────────────────────────────────────────────
free_port "${PORT}"

# Arrêter d'éventuels tunnels cloudflared précédents (évite les URLs multiples)
pkill -f "cloudflared tunnel --url" 2>/dev/null || true
sleep 1

info "Nettoyage du cache Laravel…"
php artisan config:clear
php artisan cache:clear

# ─── Démarrage Laravel ───────────────────────────────────────────────────────
info "Démarrage de Laravel sur 0.0.0.0:${PORT}…"
: > "${ARTISAN_LOG}"

php artisan serve --host=0.0.0.0 --port="${PORT}" >> "${ARTISAN_LOG}" 2>&1 &
ARTISAN_PID=$!

if ! wait_for_laravel; then
    error "Laravel ne répond pas sur ${LARAVEL_URL} après 45 s."
    error "Consultez les logs : ${ARTISAN_LOG}"
    tail -20 "${ARTISAN_LOG}" 2>/dev/null || true
    exit 1
fi

success "Laravel est prêt (${LARAVEL_URL})"

# ─── Démarrage Cloudflare Tunnel ─────────────────────────────────────────────
info "Démarrage du tunnel Cloudflare vers ${LARAVEL_URL}…"
: > "${TUNNEL_LOG}"

cloudflared tunnel --url "${LARAVEL_URL}" >> "${TUNNEL_LOG}" 2>&1 &
CLOUDFLARED_PID=$!

PUBLIC_URL=""
if ! PUBLIC_URL="$(extract_tunnel_url "${TUNNEL_LOG}")"; then
    error "Impossible de récupérer l'URL publique trycloudflare.com."
    error "Consultez les logs : ${TUNNEL_LOG}"
    tail -30 "${TUNNEL_LOG}" 2>/dev/null || true
    exit 1
fi

update_env_url "${PUBLIC_URL}"
print_banner "${PUBLIC_URL}"

# ─── Attente (tunnel actif) ──────────────────────────────────────────────────
# Quand cloudflared s'arrête, le trap EXIT nettoie Laravel automatiquement.
wait "${CLOUDFLARED_PID}" 2>/dev/null || true

warn "Le tunnel Cloudflare s'est arrêté."
