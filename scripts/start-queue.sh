#!/usr/bin/env bash
# Lance le worker de file d'attente (production ou dev avec QUEUE_CONNECTION=database)
cd "$(dirname "$0")/.."
php artisan queue:work --tries=3 --timeout=90
