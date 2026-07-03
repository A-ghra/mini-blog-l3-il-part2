#!/usr/bin/env bash
# Démarre le serveur PHP intégré Laravel avec OPcache désactivé sur le worker réel.
set -euo pipefail

start_laravel_server() {
    local root="$1"
    local port="$2"
    local log_file="$3"
    local server_php="${root}/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"

    if [ ! -f "${server_php}" ]; then
        echo "server.php Laravel introuvable" >&2
        return 1
    fi

    (
        cd "${root}/public"
        exec php -d opcache.enable=0 -d opcache.enable_cli=0 \
            -S "127.0.0.1:${port}" \
            "${server_php}"
    ) >> "${log_file}" 2>&1 &
}

export -f start_laravel_server 2>/dev/null || true
