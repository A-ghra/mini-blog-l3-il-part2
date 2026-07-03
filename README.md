# AutoShare — Plateforme de location de véhicules entre particuliers

Application Laravel professionnelle de location de véhicules avec caution, contrat numérique, paiement mobile (LabPay), authentification 2FA et API REST.

**Faculté des Sciences Informatiques (FASI) — UPC**

---

## Présentation

AutoShare permet aux particuliers de publier leurs véhicules, de réserver, payer la caution via mobile money (LabPay), signer numériquement un contrat et recevoir des notifications/emails automatiques.
## Noms de l'etudiante 
NEEMA BYAMUNGU GAELLE 
## Technologies

| Technologie | Version |
|---|---|
| Laravel | 13.x |
| PHP | 8.3+ |
| MySQL | 8.x |
| Bootstrap | 5.3 |
| Laravel Sanctum | API REST |
| DomPDF | Génération PDF |
| Chart.js | Graphiques dashboard |
| Mailtrap | Emails (dev) |

## Architecture

Le frontend est **100 % Blade** (pas de SPA) :

| Couche | Technologie |
|--------|-------------|
| Vues | Laravel Blade, HTML5, Bootstrap 5 |
| Styles | `public/css/app.css`, `public/css/dashboard.css` |
| Scripts | `public/js/app.js` (Vanilla ES6) |
| API | `routes/api.php` — JSON indépendant des vues |

```
resources/views/
├── layouts/       # app, dashboard, guest
├── partials/      # navbar, footer, sidebar, alerts
├── components/    # composants Blade réutilisables
├── auth/          # connexion, inscription, 2FA
├── admin/         # dashboard administrateur
├── manager/       # dashboard gestionnaire
├── client/        # dashboard client
├── public/        # pages publiques
└── notifications/ # centre de notifications
```

Les CRUD utilisent des **formulaires HTML classiques** (`@csrf`, `@method`) vers les Resource Controllers.  
Le JavaScript sert uniquement à l'UX (confirmations, aperçu images, AJAX recherche, Chart.js, notifications).

## Installation

**Prérequis :** PHP 8.3+, Composer, Node.js, **MySQL/MariaDB démarré**.

> **Première installation Ubuntu/MariaDB :** `bash scripts/setup-database.sh` (crée l'utilisateur `autoshare`).

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan config:clear
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Installation automatisée :

```bash
./install.sh
# ou : composer setup
# ou : php artisan app:install --fresh
```

Les seeders sont **idempotents** : `php artisan db:seed` peut être exécuté plusieurs fois sans erreur.

> `.env.example` inclut `APP_KEY=` et `DB_CONNECTION=mysql` par défaut.  
> `php artisan storage:link` est idempotent (aucune erreur si le lien existe déjà).

Pour le développement avec files d'attente :

```bash
php artisan queue:work
```

## Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | admin@exemple.com | password |
| Gestionnaire | gestionnaire@exemple.com | password |
| Client | client@exemple.com | password |

## Rôles

- **Administrateur** : gestion complète (utilisateurs, véhicules, catégories, marques, paiements, contrats, logs)
- **Gestionnaire** : réservations, contrats, paiements, véhicules
- **Client** : publier véhicules, réserver, payer, contrats, profil, 2FA

## Structure du projet

```
app/
├── Enums/           # UserRole, VehicleStatus, ReservationStatus, PaymentStatus
├── Events/          # UserRegistered, ReservationCreated, PaymentCompleted, ContractSigned
├── Http/
│   ├── Controllers/
│   │   ├── Admin/   # Dashboard admin
│   │   ├── Client/  # Espace client
│   │   ├── Manager/ # Espace gestionnaire
│   │   └── Api/     # API REST Sanctum
│   ├── Middleware/  # CheckRole, CheckAccountActive, RateLimited
│   ├── Requests/    # FormRequest validation
│   └── Traits/      # ApiResponse
├── Listeners/       # Event handlers
├── Mail/            # Mailables (welcome, OTP, réservation, paiement)
├── Models/          # Eloquent models
├── Notifications/   # Database + Email notifications
├── Policies/        # Authorization
└── Services/        # LabPay, OTP, Contract, PDF, Upload, Logs
```

## API REST

Base URL : `/api/v1`

### Authentification

```bash
POST /api/v1/login
POST /api/v1/register
POST /api/v1/logout  (Bearer token)
GET  /api/v1/me      (Bearer token)
```

### Ressources

```bash
GET/POST/PUT/DELETE /api/v1/vehicles
GET                 /api/v1/brands
GET                 /api/v1/categories
GET/POST            /api/v1/reservations
```

### Format de réponse

```json
{
  "status": true,
  "message": "Succès",
  "data": {},
  "errors": null
}
```

## Conformité modules FASI/UPC

| # | Module | Implémentation |
|---|--------|----------------|
| 1 | MVC | Models, Controllers, Services, vues Blade séparés |
| 2 | Base de données | Migrations, relations Eloquent, seeders idempotents |
| 3 | CRUD | Resource controllers (users, brands, categories, vehicles, API) |
| 4 | Routage | `Route::resource` / `apiResource`, routes nommées web + api |
| 5 | Blade | `@extends`, `@section`, partials, `@auth`, `@can` |
| 6 | Validation | Form Requests + messages personnalisés |
| 7 | Auth multi-rôles | Admin, Gestionnaire, Client + redirection dashboard |
| 8 | Middleware | CheckRole, CheckAccountActive, RateLimited |
| 9 | Dashboard admin | Chart.js, stats, utilisateurs, logs, véhicules/paiements/contrats |
| 10 | Mailing | Mailables + Queue (`ShouldQueue`) |
| 11 | 2FA | OTP email, expiration 5 min, activation/désactivation |
| 12 | API REST | Sanctum, 5 endpoints/entité, format JSON standard |
| 13 | Upload | Images véhicules + PDF (contrats, reçus, factures) |
| 14 | Notifications | Base de données + email + cloche UI |
| 15 | Events | UserRegistered, ReservationCreated, PaymentCompleted |
| 16 | LabPay | Initiation → confirmation → callback API → reçu |
| 17 | PDF | DomPDF : contrat, facture, reçu |
| 18 | Recherche | Filtres combinés + AJAX (`data-ajax-search`) |
| 19 | Logs | `Log::info/warning/error` + interface admin |
| 20 | Déploiement | `.env.example`, README, `docs/schema.md` |

Schéma détaillé : voir [`docs/schema.md`](docs/schema.md).

## Module Mailing (FASI/UPC — Module 10)

### Configuration

| Environnement | Configuration |
|---------------|---------------|
| **Développement** | Mailtrap SMTP (`sandbox.smtp.mailtrap.io:2525`) |
| **Production** | SMTP classique via variables `.env` |
| **Fallback local** | `MAIL_MAILER=log` |

```bash
php artisan config:clear
php artisan queue:work   # traiter les emails en arrière-plan
```

### Mailables (`ShouldQueue`)

| Email | Classe | Déclencheur |
|-------|--------|-------------|
| Bienvenue | `WelcomeMail` | `UserRegistered` |
| Vérification email | `VerifyEmailMail` | Inscription (lien signé, 60 min) |
| Confirmation réservation | `ReservationConfirmedMail` | `ReservationCreated` |
| Confirmation paiement | `PaymentConfirmedMail` | `PaymentCompleted` |
| Contrat signé | `ContractSignedMail` | `ContractSigned` |
| Code OTP 2FA | `OtpMail` | Connexion 2FA |
| Notifications auto | `AutomatedNotificationMail` | Statuts, compte activé/désactivé |

Layout unique : `resources/views/emails/layout.blade.php`.

`SafeMailService` journalise les erreurs SMTP sans provoquer d'erreur 500.

## Module 2FA (FASI/UPC — Module 11)

### Activation

**Mon profil** → mot de passe actuel → Activer/Désactiver 2FA (`users.two_factor_enabled`).

### Workflow

```
Email + mot de passe → [2FA ?] → OTP email (5 min) → /two-factor → connexion
```

### Sécurité

- Table `otp_codes` (code hashé)
- Renvoi : 1× / 60 secondes
- Blocage : 5 tentatives → 15 minutes + alerte admin

### API

```http
POST /api/v1/login       → { requires_2fa, challenge_token } ou { token }
POST /api/v1/verify-otp  → { challenge_token, code }
POST /api/v1/resend-otp  → { challenge_token }
```

```bash
php artisan test --filter=TwoFactorAuthenticationTest
php artisan test --filter=MailingTest
```

### Dépannage — emails absents de Mailtrap

| Symptôme | Cause | Solution |
|----------|-------|----------|
| Aucun email dans Mailtrap | `MAIL_MAILER=log` | Mettre `MAIL_MAILER=smtp` + identifiants Mailtrap |
| Jobs bloqués, rien n'arrive | `QUEUE_CONNECTION=database` sans worker | `QUEUE_CONNECTION=sync` en local **ou** `php artisan queue:work` |
| Identifiants vides | `MAIL_USERNAME` / `MAIL_PASSWORD` non renseignés | `bash scripts/setup-mailtrap.sh` |
| Mailable `ShouldQueue` + `Mail::send()` | Laravel met quand même en queue | Corrigé : `SafeMailService` utilise `sendNow()` en mode sync |

```bash
php artisan config:clear
php artisan mail:test votre@email.test
```

## Schéma base de données (MCD)

```
users ──┬── vehicles ──┬── reservations ──┬── payments
        │              │                  ├── contracts
        │              │                  └── deposits
        │              └── reviews
        ├── documents
        ├── transactions
        ├── otp_codes
        └── activity_logs

brands ──── vehicles
categories ─ vehicles
```

## Workflow paiement LabPay

1. Création réservation
2. Paiement caution (LabPay via API Labyrinthe + Cloudflare Tunnel pour callbacks)
3. Confirmation → mise à jour statut
4. Génération contrat + reçu PDF
5. Notification + email

## Déploiement (Railway / VPS)

1. Configurer variables d'environnement (`APP_ENV=production`, `APP_DEBUG=false`)
2. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
3. Configurer un worker pour les queues : `php artisan queue:work --daemon`
4. Lier le stockage : `php artisan storage:link`
5. Configurer HTTPS et `SANCTUM_STATEFUL_DOMAINS`

## Difficultés rencontrées

| Difficulté | Solution |
|---|---|
| Signature numérique + QR | DomPDF + SimpleSoftwareIO QR Code |
| 2FA OTP | Service dédié avec expiration 5 min + Mailable en queue |
| Paiement mobile | Service LabPay (API réelle) + Cloudflare Tunnel pour callbacks HTTPS |
| Multi-rôles | Middleware CheckRole + redirection dashboard par rôle |

---

**Développé conformément au cahier des charges FASI/UPC — Examen final Laravel**
