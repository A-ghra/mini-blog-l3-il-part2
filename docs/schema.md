# Schéma de base de données — AutoShare

Application de location de véhicules entre particuliers (FASI/UPC).

## Diagramme entité-relation

```
┌─────────────┐       ┌─────────────┐       ┌──────────────┐
│   brands    │       │ categories  │       │    users     │
│─────────────│       │─────────────│       │──────────────│
│ id (PK)     │       │ id (PK)     │       │ id (PK)      │
│ name        │       │ name        │       │ name, email  │
│ slug        │       │ slug        │       │ role (enum)  │
│ is_active   │       │ icon        │       │ is_active    │
└──────┬──────┘       └──────┬──────┘       │ 2fa_enabled  │
       │                     │              └──────┬───────┘
       │    ┌────────────────┴───────────────┐     │
       │    │           vehicles             │     │
       └───►│────────────────────────────────│◄────┘
            │ id (PK), user_id (FK)          │
            │ brand_id (FK), category_id(FK) │
            │ title, slug, plate_number      │
            │ price_per_day, deposit_amount  │
            │ status (enum)                  │
            └───────────────┬────────────────┘
                            │
            ┌───────────────┼───────────────────────────────┐
            │               │                               │
     ┌──────▼──────┐  ┌─────▼──────┐                 ┌──────▼──────┐
     │reservations │  │  reviews   │                 │  documents  │
     │─────────────│  │────────────│                 │─────────────│
     │ client_id   │  │ vehicle_id │                 │ user_id     │
     │ owner_id    │  │ reviewer_id│                 │ type, path  │
     │ vehicle_id  │  │ rating     │                 └─────────────┘
     │ status      │  └────────────┘
     │ dates, total│
     └──────┬──────┘
            │
    ┌───────┼───────────────┬─────────────┐
    │       │               │             │
┌───▼───┐ ┌─▼────────┐ ┌────▼────┐ ┌─────▼─────┐
│payments│ │contracts │ │deposits │ │histories  │
│────────│ │──────────│ │─────────│ │───────────│
│amount  │ │signatures│ │amount   │ │action     │
│status  │ │pdf_path  │ │status   │ │entity_type│
│labpay  │ │qr_code   │ └─────────┘ └───────────┘
└───┬───┘ └──────────┘
    │
┌───▼──────────┐    ┌──────────────┐    ┌─────────────┐
│ transactions │    │ activity_logs│    │    otps     │
│──────────────│    │──────────────│    │─────────────│
│ payment_id   │    │ user_id      │    │ user_id     │
│ type, amount │    │ level, action│    │ code, type  │
└──────────────┘    └──────────────┘    │ expires_at  │
                                        └─────────────┘
```

## Tables principales

| Table | Clé primaire | Clés étrangères | Description |
|-------|--------------|-----------------|-------------|
| `users` | `id` | — | Comptes Admin / Gestionnaire / Client |
| `brands` | `id` | — | Marques automobiles |
| `categories` | `id` | — | Catégories (Berline, SUV…) |
| `vehicles` | `id` | `user_id`, `brand_id`, `category_id` | Annonces véhicules |
| `reservations` | `id` | `vehicle_id`, `client_id`, `owner_id` | Réservations |
| `payments` | `id` | `reservation_id`, `user_id` | Paiements LabPay |
| `contracts` | `id` | `reservation_id` | Contrats numériques |
| `deposits` | `id` | `reservation_id`, `payment_id` | Cautions |
| `reviews` | `id` | `reservation_id`, `vehicle_id`, `reviewer_id`, `reviewed_id` | Avis clients |
| `documents` | `id` | `user_id`, `vehicle_id` | Permis, PDF uploadés |
| `transactions` | `id` | `payment_id`, `user_id`, `reservation_id` | Historique financier |
| `histories` | `id` | `user_id` | Historique actions utilisateur |
| `activity_logs` | `id` | `user_id` | Logs système (admin) |
| `otps` | `id` | `user_id` | Codes 2FA (expiration 5 min) |
| `notifications` | `id` | `notifiable_id` | Notifications Laravel |

## Relations Eloquent

| Modèle | Relation | Cible |
|--------|----------|-------|
| `User` | `hasMany` | `Vehicle`, `Reservation`, `Payment`, `Review`, `History` |
| `Vehicle` | `belongsTo` | `User` (owner), `Brand`, `Category` |
| `Vehicle` | `hasMany` | `Reservation`, `Review` |
| `Reservation` | `belongsTo` | `Vehicle`, `User` (client, owner) |
| `Reservation` | `hasOne/hasMany` | `Contract`, `Payment`, `Deposit` |
| `Payment` | `belongsTo` | `Reservation`, `User` |
| `Contract` | `belongsTo` | `Reservation` |

## Contraintes

- `users.email` : UNIQUE
- `vehicles.plate_number`, `vehicles.slug` : UNIQUE
- `reservations.reference` : UNIQUE
- `payments.reference`, `payments.labpay_reference` : UNIQUE
- `contracts.contract_number` : UNIQUE
- Suppression en cascade : `vehicles` → `reservations` → `payments`, `contracts`

## Seeders

| Seeder | Clé idempotente | Données |
|--------|-----------------|---------|
| `UserSeeder` | `email` | 3 comptes test |
| `BrandSeeder` | `slug` | 8 marques |
| `CategorySeeder` | `slug` | 6 catégories |
| `VehicleSeeder` | `plate_number` | 5 véhicules démo |
| `DemoDataSeeder` | `reservations.reference` | Réservation, paiement, contrat, avis, historique |

## Comptes de test

| Email | Rôle | Mot de passe |
|-------|------|--------------|
| admin@exemple.com | Admin | password |
| gestionnaire@exemple.com | Gestionnaire | password |
| client@exemple.com | Client | password |
