# Cloudflare Tunnel avec Laravel (AutoShare)

Ce guide explique comment exposer votre application Laravel en **HTTPS public** via **Cloudflare Tunnel**, sans Ngrok, pour recevoir les callbacks LabPay.

## Problème : seule la page d'accueil fonctionne

**Symptôme :** Firefox affiche « Adresse introuvable » sur `/login`, `/register`, etc.

**Causes vérifiées :**
1. Tunnel `cloudflared` arrêté → l'URL `*.trycloudflare.com` n'existe plus
2. `APP_URL` dans `.env` pointe vers une **ancienne** URL tunnel
3. Laravel générait tous les liens `route()` vers cette URL morte

**Solution :** les liens utilisent désormais l'hôte de la requête HTTP réelle (tunnel actif). Relancez le tunnel avec :

```bash
bash scripts/start-cloudflare-tunnel.sh
```

---

LabPay exige une URL de callback **HTTPS accessible depuis Internet**. En local (`http://127.0.0.1:8000`), les callbacks ne peuvent pas arriver. Cloudflare Tunnel crée une URL publique HTTPS qui redirige vers votre serveur Laravel local.

**Avantages par rapport à Ngrok :**
- Fonctionne même si Ngrok bloque votre IP (`ERR_NGROK_9040`)
- Tunnel rapide gratuit via `trycloudflare.com` (sans compte pour les tests)
- Compte Cloudflare gratuit pour les tunnels nommés persistants

---

## Prérequis

- Ubuntu (20.04, 22.04 ou 24.04)
- Laravel qui tourne sur le port **8000**
- Projet AutoShare configuré avec :

```env
APP_URL=https://passage-welcome-riding-periodically.trycloudflare.com
LABPAY_CALLBACK_URL="${APP_URL}/payment/callback"
```

> En développement avec Quick Tunnel, l'URL change à chaque redémarrage de `cloudflared`.
> Utilisez `bash scripts/start-cloudflare-tunnel.sh` pour mettre à jour `.env` automatiquement.

---

## 1. Installation de cloudflared (Ubuntu)

### Méthode recommandée — dépôt officiel Cloudflare

```bash
# Clé GPG Cloudflare
sudo mkdir -p --mode=0755 /usr/share/keyrings
curl -fsSL https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg >/dev/null

# Dépôt (remplacez jammy par noble si Ubuntu 24.04)
echo "deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared jammy main" | sudo tee /etc/apt/sources.list.d/cloudflared.list

sudo apt update
sudo apt install cloudflared
```

### Méthode alternative — paquet .deb

```bash
wget https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared-linux-amd64.deb
```

### Vérifier l'installation

```bash
cloudflared --version
```

---

## 2. Option A — Tunnel rapide (recommandé pour les tests LabPay)

**Aucune authentification Cloudflare requise.** Idéal pour tester les callbacks LabPay rapidement.

### Terminal 1 — Démarrer Laravel

```bash
cd /chemin/vers/mini-blog-l3-il-part2
php artisan serve --host=0.0.0.0 --port=8000
```

### Terminal 2 — Lancer le tunnel

```bash
cloudflared tunnel --url http://127.0.0.1:8000
```

### Récupérer l'URL publique

Dans la sortie, repérez la ligne :

```
Your quick Tunnel has been created! Visit it at (it may take some time to be reachable):
https://passage-welcome-riding-periodically.trycloudflare.com
```

L'URL valide actuelle du projet : `https://passage-welcome-riding-periodically.trycloudflare.com`

> **Important** : cette URL change à chaque redémarrage du tunnel rapide. Vous devrez mettre à jour `APP_URL` à chaque fois.

---

## 3. Option B — Tunnel nommé (persistant, compte Cloudflare)

Pour une URL stable avec votre propre domaine Cloudflare.

### Authentification

```bash
cloudflared login
```

Une page navigateur s'ouvre. Connectez-vous à Cloudflare et autorisez l'accès.

### Créer le tunnel

```bash
cloudflared tunnel create autoshare
```

Notez l'**UUID** du tunnel affiché.

### Configurer le tunnel

Créez `~/.cloudflared/config.yml` :

```yaml
tunnel: VOTRE-UUID-TUNNEL
credentials-file: /home/VOTRE_USER/.cloudflared/VOTRE-UUID-TUNNEL.json

ingress:
  - hostname: autoshare.votre-domaine.com
    service: http://127.0.0.1:8000
  - service: http_status:404
```

### Associer un sous-domaine DNS

```bash
cloudflared tunnel route dns autoshare autoshare.votre-domaine.com
```

### Lancer le tunnel nommé

```bash
cloudflared tunnel run autoshare
```

URL publique : `https://autoshare.votre-domaine.com`

---

## 4. Configuration du fichier `.env`

Modifiez **uniquement** `APP_URL` avec l'URL HTTPS du tunnel :

```env
APP_URL=https://passage-welcome-riding-periodically.trycloudflare.com
LABPAY_CALLBACK_URL="${APP_URL}/payment/callback"
```

Le callback LabPay devient automatiquement :

```
https://passage-welcome-riding-periodically.trycloudflare.com/payment/callback
```

### Sanctum (si vous testez l'API REST via le tunnel)

Ajoutez le domaine tunnel (sans `https://`) :

```env
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:8000,127.0.0.1,127.0.0.1:8000,passage-welcome-riding-periodically.trycloudflare.com
```

### Recharger la configuration Laravel

```bash
php artisan config:clear
php artisan optimize:clear
```

Vérifier :

```bash
php artisan tinker --execute="echo config('app.url').PHP_EOL.config('services.labpay.callback_url');"
```

Résultat attendu :

```
https://passage-welcome-riding-periodically.trycloudflare.com
https://passage-welcome-riding-periodically.trycloudflare.com/payment/callback
```

---

## 5. Test depuis un téléphone (même réseau Wi-Fi)

### Accès local direct (sans tunnel)

Utile pour naviguer dans l'app sans HTTPS :

```bash
hostname -I | awk '{print $1}'
```

Sur le téléphone : `http://ADRESSE_IP:8000`

### Accès via Cloudflare Tunnel (HTTPS)

Sur le téléphone (Wi-Fi ou 4G) :

```
https://passage-welcome-riding-periodically.trycloudflare.com
```

Le tunnel est accessible depuis **n'importe quel réseau**, pas seulement le Wi-Fi local.

---

## 6. Test des callbacks LabPay

### Prérequis

1. Laravel tourne : `php artisan serve --host=0.0.0.0 --port=8000`
2. Tunnel actif : `cloudflared tunnel --url http://127.0.0.1:8000`
3. `APP_URL` pointe vers l'URL HTTPS du tunnel
4. `LABPAY_TOKEN` renseigné dans `.env`
5. File d'attente active (si `QUEUE_CONNECTION=database`) :

```bash
php artisan queue:work
```

### Tester le callback manuellement

```bash
curl -X POST https://passage-welcome-riding-periodically.trycloudflare.com/payment/callback \
  -H "Content-Type: application/json" \
  -d '{"reference":"lab-ref-test","results":{"status":{"code":2}}}'
```

Réponse attendue : `{"received":true}`

### Tester un paiement complet

1. Connectez-vous en tant que client
2. Créez une réservation
3. Cliquez « Payer la caution » avec un numéro Mobile Money valide
4. Validez le push USSD sur le téléphone
5. Surveillez les logs :

```bash
tail -f storage/logs/laravel.log
```

Rechercher : `Callback LabPay reçu`, `Paiement confirmé`.

### Vérifier l'endpoint de santé

```bash
curl https://passage-welcome-riding-periodically.trycloudflare.com/up
```

---

## 7. Configuration Laravel appliquée

Le projet inclut déjà les réglages nécessaires pour Cloudflare Tunnel :

| Fichier | Configuration |
|---------|---------------|
| `bootstrap/app.php` | `trustProxies(at: '*')` — détecte HTTPS via les en-têtes Cloudflare |
| `app/Providers/AppServiceProvider.php` | `URL::forceRootUrl()` et `URL::forceScheme('https')` quand `APP_URL` est HTTPS |
| `config/services.php` | `callback_url` dérivé de `APP_URL` si `LABPAY_CALLBACK_URL` absent |
| `config/app.php` | `APP_URL` normalisée (sans slash final) |

Toutes les URLs de l'application passent par `config('app.url')`, `url()` et `route()` — aucune URL absolue codée en dur.

---

## 8. Commandes de démarrage complètes

**Terminal 1 — Laravel :**
```bash
php artisan optimize:clear
php artisan serve --host=0.0.0.0 --port=8000
```

**Terminal 2 — Tunnel Cloudflare :**
```bash
cloudflared tunnel --url http://127.0.0.1:8000
```

**Terminal 3 — Queue (si nécessaire) :**
```bash
php artisan queue:work
```

Puis mettez à jour `APP_URL` dans `.env` et exécutez `php artisan config:clear`.

---

## Problèmes fréquents

### « Invalid URI » dans Laravel

→ `APP_URL` contient une URL mal formée. Utilisez uniquement l'URL affichée par cloudflared (ex: `https://xxx.trycloudflare.com`).

### Le callback LabPay n'arrive pas

→ Vérifiez que `APP_URL` est en **HTTPS** et correspond à l'URL du tunnel actif.
→ Le tunnel rapide change d'URL à chaque redémarrage : mettez à jour `.env`.
→ Vérifiez `php artisan queue:work` si `QUEUE_CONNECTION=database`.

### Erreur 419 (CSRF) sur le callback

→ Le callback `/payment/callback` est exempté de CSRF dans `bootstrap/app.php`. Vérifiez que vous appelez bien `POST /payment/callback`.

### Mixed content (HTTP/HTTPS)

→ Avec un tunnel HTTPS, `APP_URL` doit être `https://...`. Laravel force automatiquement le schéma HTTPS.

### Tunnel inaccessible

→ Attendez 30–60 secondes après le lancement de cloudflared.
→ Vérifiez que Laravel écoute bien sur le port 8000 : `curl http://127.0.0.1:8000/up`

---

## Références

- [Documentation Cloudflare Tunnel](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/)
- [Guide LabPay du projet](./LABPAY.md)
