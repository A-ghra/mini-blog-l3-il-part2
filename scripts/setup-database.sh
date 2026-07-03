#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "==> Configuration MySQL/MariaDB pour AutoShare"

if ! mariadb -h 127.0.0.1 -P 3306 -u autoshare -pautoshare -e "SELECT 1" >/dev/null 2>&1; then
    echo "==> MariaDB non accessible — tentative de démarrage local..."
    bash scripts/start-mariadb.sh || true
fi

if mariadb -h 127.0.0.1 -P 3306 -u root -e "SELECT 1" >/dev/null 2>&1; then
    mariadb -h 127.0.0.1 -P 3306 -u root < database/setup-mysql.sql
    echo "==> Base de données configurée avec succès."
    echo "    Utilisateur : autoshare"
    echo "    Mot de passe : autoshare"
    echo "    Base : autoshare"
    exit 0
fi

echo "    (nécessite les droits sudo pour créer l'utilisateur et les bases système)"

if sudo mariadb < database/setup-mysql.sql; then
    echo "==> Base de données configurée avec succès."
    echo "    Utilisateur : autoshare"
    echo "    Mot de passe : autoshare"
    echo "    Base : autoshare"
else
    echo "==> Échec. Vérifiez que MariaDB/MySQL est démarré : sudo systemctl start mariadb"
    exit 1
fi
