#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "==> Configuration Mailtrap pour AutoShare"
echo ""
echo "Récupérez vos identifiants sur https://mailtrap.io"
echo "  → Email Testing → Inboxes → Integration → SMTP"
echo ""

if [[ -f .env ]]; then
    if grep -q '^MAIL_USERNAME=$' .env 2>/dev/null || grep -q '^MAIL_USERNAME=""' .env 2>/dev/null; then
        read -rp "MAIL_USERNAME (Mailtrap) : " MAIL_USER
        read -rsp "MAIL_PASSWORD (Mailtrap) : " MAIL_PASS
        echo ""

        if [[ -n "$MAIL_USER" && -n "$MAIL_PASS" ]]; then
            sed -i "s|^MAIL_MAILER=.*|MAIL_MAILER=smtp|" .env
            sed -i "s|^MAIL_HOST=.*|MAIL_HOST=sandbox.smtp.mailtrap.io|" .env
            sed -i "s|^MAIL_PORT=.*|MAIL_PORT=2525|" .env
            sed -i "s|^MAIL_USERNAME=.*|MAIL_USERNAME=${MAIL_USER}|" .env
            sed -i "s|^MAIL_PASSWORD=.*|MAIL_PASSWORD=${MAIL_PASS}|" .env
            sed -i "s|^MAIL_ENCRYPTION=.*|MAIL_ENCRYPTION=tls|" .env
            sed -i "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|" .env
            echo "==> .env mis à jour."
        fi
    else
        echo "==> MAIL_USERNAME déjà renseigné dans .env"
    fi
fi

php artisan config:clear
php artisan mail:test
