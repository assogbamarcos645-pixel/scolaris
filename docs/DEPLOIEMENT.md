# Guide de Deploiement en Production (Gratuit) - Scolaris

Ce document detaille pas a pas la procedure pour deployer l'application Scolaris en production sans frais, en combinant :
- **Backend API (Laravel 11 / Docker)** : Heberge sur **Render** (plan gratuit).
- **Frontend (React 19 / TypeScript / Vite)** : Heberge sur **Vercel** (plan Hobby gratuit).
- **Base de donnees relationnelle** : **PostgreSQL** heberge sur **Neon.tech** ou **Supabase** (plans gratuits avec SSL).

---

## Architecture de Deploiement

```
                      +-----------------------------+
                      |       Client Navigateur     |
                      +--------------+--------------+
                                     |
             +-----------------------+-----------------------+
             | (Requetes HTTPS)                              | (Assets & SPA)
             v                                               v
+---------------------------+                   +---------------------------+
|    Render (Web Service)   |                   |       Vercel (Hobby)      |
|     Backend Laravel 11    |                   |     Frontend React 19     |
|   (Docker / PHP 8.3 CLI)  |                   |   (Vite SPA + Tailwind)   |
|   https://api.domaine.com |                   |    https://domaine.com    |
+-------------+-------------+                   +---------------------------+
              |
              | (Connexion TCP securisee SSL / Port 5432)
              v
+---------------------------+
|   PostgreSQL Manage (SSL) |
|    (Neon.tech / Supabase) |
+---------------------------+
```

---

## 1. Base de donnees PostgreSQL (Neon ou Supabase)

Le plan gratuit de Render n'inclut plus de base de donnees PostgreSQL persistante gratuite sur le long terme. Il est donc recommande d'utiliser **Neon.tech** (recommande, 0.5 Go gratuit, branchement Git-like) ou **Supabase** (500 Mo gratuits).

### Option A : Neon.tech (Recommande)
1. Creez un compte sur [neon.tech](https://neon.tech).
2. Creez un nouveau projet nomme `scolaris-prod`.
3. Dans le tableau de bord Neon, selectionnez la branche principale (`main`) et copiez les parametres de connexion :
   - Hote (`DB_HOST`) : ex. `ep-xyz-123456.eu-central-1.aws.neon.tech`
   - Port (`DB_PORT`) : `5432`
   - Base de donnees (`DB_DATABASE`) : `neondb` (ou creez `scolaris`)
   - Utilisateur (`DB_USERNAME`) : ex. `neondb_owner`
   - Mot de passe (`DB_PASSWORD`) : votre mot de passe securise
4. **Important** : Neon requiert imperativement le chiffrement SSL :
   ```env
   DB_SSLMODE=require
   ```

### Option B : Supabase
1. Creez un projet sur [supabase.com](https://supabase.com).
2. Dans **Project Settings > Database**, recuperez les identifiants de connexion directe (Host, Database, Port 5432, User postgres, Password).
3. Assurez-vous d'utiliser `DB_SSLMODE=require`.

---

## 2. Deploiement du Backend sur Render

Le backend Laravel est pret pour Docker via `backend/Dockerfile` et le fichier Blueprint `render.yaml`.

### Methode 1 : Via Blueprint Render (Recommande)
1. Connectez votre compte GitHub sur [render.com](https://render.com).
2. Cliquez sur **New > Blueprint**.
3. Selectionnez votre depot GitHub `scolaris`.
4. Render detectera automatiquement le fichier `render.yaml` a la racine du projet.
5. Remplissez les variables d'environnement manquantes dans le formulaire avant de valider le deploiement.

### Methode 2 : Deploiement Manuel d'un Web Service Docker
1. Dans le tableau de bord Render, cliquez sur **New > Web Service**.
2. Associez votre depot `scolaris`.
3. Renseignez les champs suivants :
   - **Name** : `scolaris-api`
   - **Region** : Frankfurt (EU Central) ou Oregon (choisir la region la plus proche de votre base de donnees Neon/Supabase)
   - **Root Directory** : laisser vide (recommande, utilise le `Dockerfile` racine)
   - **Runtime** : `Docker`
   - **Dockerfile Path** : `./Dockerfile` (ou `Dockerfile`)
   - **Instance Type** : `Free`
   - **Health Check Path** : `/api/health`

*(Note : Si vous definissez Root Directory sur `backend`, definissez alors Dockerfile Path sur `backend/Dockerfile`)*

### Variables d'environnement Backend (Render)

Renseignez les variables suivantes dans l'onglet **Environment** de votre Web Service sur Render :

| Variable | Exemple de valeur | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `Scolaris` | Nom de l'application |
| `APP_ENV` | `production` | Environnement d'execution |
| `APP_KEY` | `base64:AbCdEf...` | Cle de chiffrement Laravel (generee via `php artisan key:generate --show`) |
| `APP_DEBUG` | `false` | Desactiver le mode debug en production |
| `APP_URL` | `https://scolaris-api.onrender.com` | URL publique de votre API Render (sans slash terminal) |
| `FRONTEND_URL` | `https://scolaris.vercel.app` | URL publique de votre application frontend Vercel |
| `DB_CONNECTION` | `pgsql` | Driver de base de donnees |
| `DB_HOST` | `ep-xyz.eu-central-1.aws.neon.tech` | Hote PostgreSQL distant |
| `DB_PORT` | `5432` | Port PostgreSQL standard |
| `DB_DATABASE` | `scolaris` | Nom de la base de donnees |
| `DB_USERNAME` | `scolaris_user` | Nom d'utilisateur de la base |
| `DB_PASSWORD` | `VOTRE_MOT_DE_PASSE_DB` | Mot de passe de la base de donnees |
| `DB_SSLMODE` | `require` | Exige la connexion SSL securisee |
| `CORS_ALLOWED_ORIGINS` | `https://scolaris.vercel.app,http://localhost:5173` | Origines frontend autorisees (separees par virgule) |
| `SANCTUM_STATEFUL_DOMAINS` | `scolaris.vercel.app,localhost:5173` | Domaines Sanctum (sans protocole) |
| `SESSION_DRIVER` | `database` | Stockage des sessions en base |
| `SESSION_SECURE_COOKIE` | `true` | Cookies securises HTTPS |
| `QUEUE_CONNECTION` | `sync` | Traitement synchrone des notifications sur le plan gratuit |
| `CACHE_STORE` | `database` | Stockage du cache en base de donnees |
| `LOG_CHANNEL` | `stderr` | Routage des logs vers la console Render |
| `FILESYSTEM_DISK` | `local` | Disque de stockage par defaut |
| `MAIL_MAILER` | `log` | Journalisation des e-mails (ou configurer Resend/Sendgrid) |
| `SMS_DRIVER` | `log` | Passerelle SMS (mode journalisation) |
| `DEMO_ADMIN_PASSWORD` | `SecretAdmin123!` | Mot de passe admin pour le DemoSeeder |
| `DEMO_DIRECTEUR_PASSWORD`| `SecretDirecteur123!`| Mot de passe directeur pour le DemoSeeder |
| `DEMO_ENSEIGNANT_PASSWORD`| `SecretProf123!` | Mot de passe enseignant pour le DemoSeeder |
| `DEMO_PARENT_PASSWORD` | `SecretParent123!` | Mot de passe parent pour le DemoSeeder |

---

## 3. Demarrage et Initialisation des donnees

### Fonctionnement de l'Entrypoint Docker
A chaque deploiement de conteneur, le script `backend/docker/entrypoint.sh` execute automatiquement :
1. Verification de la disponibilite du port PostgreSQL distant (jusqu'a 30 tentatives).
2. Application des migrations : `php artisan migrate --force --no-interaction`.
3. Mise en cache de la configuration et des routes : `php artisan config:cache`, `route:cache`, `view:cache`.
4. Lancement du serveur Web sur le port dynamique `$PORT` fourni par Render.

### Endpoint Healthcheck
Le backend expose un point de controle public sans acces base ni authentification :
```http
GET /api/health
```
Reponse attendue :
```json
{
  "status": "ok"
}
```

### Seeder de Demonstration (Optionnel)
Pour alimenter la base de donnees avec un jeu complet de donnees de demonstration (1 etablissement, annees scolaires, niveaux, classes, enseignants, affectations, inscriptions, paiements, evaluations) :
1. Dans le tableau de bord Render, ouvrez l'onglet **Shell** de votre service `scolaris-api`.
2. Executez la commande suivante :
   ```bash
   php artisan db:seed --class=DemoSeeder --force
   ```
3. Les utilisateurs crees utiliseront les mots de passe definis dans vos variables d'environnement (`DEMO_*_PASSWORD`). Si ces variables ne sont pas renseignees, des mots de passe aleatoires securises seront generes et affiches dans la sortie console du seeder.

---

## 4. Deploiement du Frontend sur Vercel

1. Connectez votre compte GitHub sur [vercel.com](https://vercel.com).
2. Cliquez sur **Add New > Project** et importez le depot `scolaris`.
3. Dans la configuration du projet Vercel :
   - **Framework Preset** : `Vite`
   - **Root Directory** : `frontend` (cliquez sur Edit et selectionnez le dossier `frontend`)
   - **Build Command** : `npm run build`
   - **Output Directory** : `dist`
   - **Install Command** : `npm install`
4. Dans la section **Environment Variables**, ajoutez :
   - `VITE_API_URL` = `https://scolaris-api.onrender.com/api`
   *(Important : ajoutez bien `/api` a la fin de l'URL, sans slash terminal)*.
5. Cliquez sur **Deploy**.

Vercel configure automatiquement les reecritures d'URL grace au fichier `frontend/vercel.json`, garantissant que toutes les routes SPA (comme `/directeur`, `/enseignant`, `/parent`, `/verifier/:token`) fonctionnent sans erreur 404 lors du rafraichissement de page.

---

## 5. Analyse des Contraintes et Risques du Mode Gratuit

### A. Démarrage a froid Render ("Cold Start")
Sur le plan gratuit Render, le conteneur s'endort apres **15 minutes d'inactivite**. La premiere requete entrante declenche un reveil ("cold start") qui dure entre **40 et 60 secondes**.
- **Impact** : Lors de la premiere visite, l'interface Vercel peut afficher un chargement prolonge pendant le reveil de l'API.
- **Solution de contournement** : Mettre en place un ping HTTP gratuit toutes les 10 minutes (via un service comme *CronJob.org* ou *UptimeRobot*) ciblant `GET https://scolaris-api.onrender.com/api/health` pour maintenir le conteneur actif durant les heures de bureau.

### B. Stockage ephemere des fichiers (Photos et PDFs)
Sur le plan gratuit de Render, le systeme de fichiers du conteneur est **ephemere**. A chaque redemarrage ou nouveau deploiement, les fichiers ecrits sur le disque local dans `storage/app/public` (photos d'identite des eleves, eventuels fichiers temporaires) sont supprimes.
- **Impact** : Les photos uploadees sur le disque local ne persistent pas entre les deploiements.
- **Solution recommandee (Gratuite)** :
  Utiliser un stockage objet compatible S3 :
  1. **Cloudflare R2** : 10 Go de stockage gratuit par mois, 0 frais de transfert sortant (egress gratuit).
  2. **Supabase Storage** : 1 Go gratuit inclus avec le projet PostgreSQL.
  3. Il suffit ensuite d'installer le driver S3 Flysystem (`composer require league/flysystem-aws-s3-v3`) et de configurer `FILESYSTEM_DISK=s3` avec les identifiants R2/Supabase.

### C. Execution des Queues (Notifications)
Sur le plan gratuit, Render n'autorise qu'un seul service Web sans worker d'arriere-plan persistant :
- La configuration par defaut utilise `QUEUE_CONNECTION=sync` : les notifications (relances, absences, publication de bulletins) sont envoyees de maniere synchrone lors de la requete HTTP.
- **Risque** : Si un traitement par lot de notifications est long (ex. relances massives), la requete HTTP peut atteindre le timeout de 30 secondes de Render.
- **Evolution recommandee** : Passer a `QUEUE_CONNECTION=database` avec un worker dedie sur un plan Render payant ou un cron periodique `php artisan queue:work --stop-when-empty`.

---

## 6. Checklist de Verification Post-Deploiement

- [ ] L'URL `GET https://scolaris-api.onrender.com/api/health` repond `{"status":"ok"}`.
- [ ] L'URL Frontend `https://scolaris.vercel.app` s'affiche correctement sans erreur dans la console navigateur.
- [ ] La connexion fonctionne avec un compte directeur ou enseignant.
- [ ] La route de verification de document `https://scolaris.vercel.app/verifier/<jeton>` est accessible publiquement sans redirection vers `/connexion`.
- [ ] Les en-tetes CORS autorisent bien les requetes depuis votre domaine Vercel vers Render.
