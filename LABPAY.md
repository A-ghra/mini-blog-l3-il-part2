# Intégration LabPay (Labyrinthe RDC)

Ce document décrit l'intégration du paiement mobile **LabPay** dans AutoShare.

## Prérequis

- PHP 8.2+, Laravel 13, MariaDB/MySQL
- Compte marchand LabPay avec **token API**
- URL de callback **HTTPS publique** (obligatoire pour recevoir les confirmations)
- DomPDF (`barryvdh/laravel-dompdf`) pour les reçus PDF

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
```

## Variables d'environnement

Ajoutez dans votre fichier `.env` :

```env
APP_URL=https://passage-welcome-riding-periodically.trycloudflare.com
LABPAY_BASE_URL=https://api.labyrinthe-rdc.com
LABPAY_TOKEN=votre_token_api_labpay
LABPAY_CALLBACK_URL="${APP_URL}/payment/callback"
LABPAY_PROVIDER=mpesa
LABPAY_CURRENCY=CDF
LABPAY_COUNTRY=CD
LABPAY_TIMEOUT=30
LABPAY_WEBHOOK_SECRET=
```

| Variable | Description |
|----------|-------------|
| `APP_URL` | URL de l'application — **seule variable à changer** lors de l'activation du tunnel Cloudflare |
| `LABPAY_TOKEN` | Token API fourni par Labyrinthe (jamais commité) |
| `LABPAY_BASE_URL` | URL de base de l'API (`https://api.labyrinthe-rdc.com`) |
| `LABPAY_CALLBACK_URL` | Dérivé automatiquement de `APP_URL` via `${APP_URL}/payment/callback` |
| `LABPAY_PROVIDER` | Fournisseur par défaut : `mpesa`, `airtel`, `orange` |
| `LABPAY_CURRENCY` | `CDF` (seule devise supportée) |
| `LABPAY_COUNTRY` | Code pays (`CD` pour RDC) |
| `LABPAY_WEBHOOK_SECRET` | Secret HMAC optionnel pour sécuriser le callback |

> **Important** : le token est aussi envoyé dans le corps JSON de chaque requête (exigence API Labyrinthe). Le client HTTP Laravel utilise également `withToken()` en complément.

## Configuration Laravel

La configuration est centralisée dans `config/services.php` sous la clé `labpay`.

## Routes

| Méthode | URI | Description |
|---------|-----|-------------|
| `POST` | `/client/reservations/{id}/payer` | Initier un paiement (auth client) |
| `GET` | `/client/reservations/{id}/paiement` | Page d'attente USSD |
| `GET` | `/client/reservations/{id}/paiement/statut` | Polling JSON du statut |
| `GET` | `/client/paiement/transactions/{id}/statut` | Statut d'une transaction |
| `GET` | `/client/transactions` | Historique paginé |
| `POST` | `/payment/callback` | Webhook LabPay (sans CSRF) |
| `POST` | `/api/v1/labpay/callback` | Webhook alternatif (rétrocompatibilité) |

## Workflow du paiement

```
Client clique « Payer la caution »
        ↓
PaymentController → LabPayService::initiatePayment()
        ↓
POST https://api.labyrinthe-rdc.com/api/V1/payment/mobile
        ↓
Transaction enregistrée (statut: pending)
        ↓
Client valide le push USSD sur son téléphone
        ↓
LabPay appelle POST /payment/callback
        ↓
ProcessLabPayCallbackJob → mise à jour transaction
        ↓
Si succès (code 2) : PaymentCompleted
        ↓
Contrat généré + reçu PDF + email + notification
```

### Corps de la requête d'initiation

```json
{
  "token": "VOTRE_TOKEN",
  "phone": "+243814680761",
  "operator": "mpesa",
  "amount": 100,
  "currency": "CDF",
  "country": "CD",
  "reference": "LP-XXXXXXXXXXXX",
  "callback": "https://votre-domaine/payment/callback"
}
```

Numéro M-Pesa de référence (tests Kinshasa) : `0814680761` → normalisé en `+243814680761`.

### Callback LabPay

Codes de statut Labyrinthe :
- `2` = succès
- `3` = échec
- `4` = annulé (traité comme cancelled)

Le callback est **idempotent** : les doublons sur une transaction déjà finalisée sont ignorés.

## Tests en local

### 1. Serveur accessible sur le réseau local

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Depuis un téléphone sur le même Wi-Fi :
```
http://ADRESSE_IP_DU_PC:8000
```

Trouver l'IP :
```bash
hostname -I | awk '{print $1}'
```

### 2. Tunnel HTTPS pour le callback (Cloudflare Tunnel)

LabPay exige une URL **HTTPS** pour le callback. Utilisez **Cloudflare Tunnel** (sans Ngrok).

**Guide complet :** voir [CLOUDFLARE_TUNNEL.md](./CLOUDFLARE_TUNNEL.md)

**Résumé rapide :**

```bash
# Terminal 1
php artisan serve --host=0.0.0.0 --port=8000

# Terminal 2
cloudflared tunnel --url http://127.0.0.1:8000
```

Copiez l'URL affichée par cloudflared et mettez à jour **uniquement** `.env` (ou lancez `bash scripts/start-cloudflare-tunnel.sh`) :

```env
APP_URL=https://passage-welcome-riding-periodically.trycloudflare.com
```

Puis :

```bash
php artisan config:clear
```

Le callback LabPay devient automatiquement `https://passage-welcome-riding-periodically.trycloudflare.com/payment/callback`.

### 3. Vérifier les logs

```bash
tail -f storage/logs/laravel.log
```

Rechercher : `Requête LabPay envoyée`, `Réponse LabPay reçue`, `Callback LabPay reçu`.

## Commandes utiles

```bash
# Migrations
php artisan migrate

# File d'attente (callback asynchrone)
php artisan queue:work

# Tests
php artisan test --filter=LabPayPaymentTest
```

## Architecture

| Composant | Rôle |
|-----------|------|
| `App\Services\LabPayService` | Appels API, callback, logs |
| `App\Http\Controllers\PaymentController` | Initiation, statut, historique, webhook |
| `App\Models\Transaction` | Enregistrement LabPay enrichi |
| `App\Jobs\ProcessLabPayCallbackJob` | Traitement callback en file |
| `App\Listeners\HandlePaymentCompleted` | Contrat, PDF, email, notification |

## Problèmes fréquents

### « Token LabPay manquant »
→ Définissez `LABPAY_TOKEN` dans `.env` puis `php artisan config:clear`.

### Le callback n'arrive jamais
→ Vérifiez que `APP_URL` est en **HTTPS** et correspond au tunnel Cloudflare actif (voir [CLOUDFLARE_TUNNEL.md](./CLOUDFLARE_TUNNEL.md)).
→ Vérifiez `php artisan queue:work` si la queue n'est pas `sync`.

### « Configuration LabPay incomplète »
→ `LABPAY_CALLBACK_URL` doit être définie avant tout paiement réel.

### Paiement bloqué en « pending »
→ Le client doit valider le push USSD sur son téléphone.
→ Consultez les logs LabPay et vérifiez le numéro (format M-Pesa : `0814680761` ou `+243814680761`).

### Erreur HTTP / timeout
→ Augmentez `LABPAY_TIMEOUT` (défaut : 30 s).
→ Vérifiez la connectivité vers `api.labyrinthe-rdc.com`.

### Double paiement
→ Le service réutilise automatiquement un paiement `pending`/`processing` existant.
→ Une caution déjà payée ne peut pas être payée à nouveau.

## Sécurité

- Token **jamais** exposé côté client ou dans le dépôt Git
- Validation via `InitiatePaymentRequest` et `LabPayCallbackRequest`
- Protection CSRF sur les formulaires ; callback exempté
- Throttle sur `/payment/callback` (30 req/min)
- Middleware `labpay.webhook` si `LABPAY_WEBHOOK_SECRET` est configuré
