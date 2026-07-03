#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> Installation AutoShare"

if [ ! -f .env ]; then
    cp .env.example .env
    echo "==> Fichier .env créé"
fi

php artisan config:clear
php artisan key:generate --force

if ! php artisan app:install --fresh 2>/dev/null; then
    echo "==> Connexion MySQL impossible. Exécutez d'abord : bash scripts/setup-database.sh"
    bash scripts/setup-database.sh || true
    php artisan app:install --fresh
fi

php artisan storage:link

if [ -f package.json ]; then
    npm install
    npm run build
fi

php artisan optimize

echo "==> Installation terminée. Lancez : php artisan serve"
