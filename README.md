# Scolaris

Scolaris est une application de gestion scolaire moderne, complète et sécurisée pour établissements d'enseignement primaire et secondaire (collèges et lycées).

## Stack Technique
- **Backend** : Laravel 11, PHP 8.3+, Laravel Sanctum
- **Base de données** : PostgreSQL (avec isolation multi-tenant stricte via `AppartientAEtablissement`)
- **Moteur PDF** : Barryvdh DomPDF + SVG/PNG QR Code
- **Notifications & Queues** : Database, Mail, SMS Channel (driver modulaire avec passerelle `LogSmsGateway`), Laravel Queues
- **Cache des Agrégats** : Cache Laravel (`rememberCache`) avec versionnage étanche par établissement sans dépendance Redis, invalidation automatique via `DashboardCacheObserver`

---

## État d'avancement des phases

| Phase | Description | Statut |
| :--- | :--- | :--- |
| **Phase 1** | Socle multi-établissement, authentification Sanctum & RBAC (Admin, Directeur, Enseignant, Parent) | Terminé |
| **Phase 2** | Années scolaires, régimes (semestriel / trimestriel) et périodes | Terminé |
| **Phase 3** | Niveaux, classes, matières et coefficients | Terminé |
| **Phase 4** | Élèves, parents, affiliations, inscriptions et générateur atomique de matricules | Terminé |
| **Phase 5** | Enseignants, affectations, saisie des notes, validation, réouverture, calcul des moyennes et classements | Terminé |
| **Phase 6a** | Gestion des absences, retards, appel par classe et justifications | Terminé |
| **Phase 6b** | Examens blancs isolés, bulletins périodiques et annuels avec snapshots figés et export PDF | Terminé |
| **Phase 7a** | Frais scolaires, échéanciers ordonnés et gestion des remises | Terminé |
| **Phase 7b** | Enregistrement des paiements, reçu officiel avec numérotation atomique sécurisée et annulation | Terminé |
| **Phase 7c** | Situation financière par élève / classe, impayés, journal de caisse et export PDF | Terminé |
| **Phase 8a** | Photos élèves, documents administratifs sécurisés avec QR code et endpoint de vérification publique | Terminé |
| **Phase 8b** | Notifications in-app, relances de paiement multi-canaux (Database, Mail, SMS) et commande CLI artisan | Terminé |
| **Phase 8c** | Notifications d'événements (publication bulletins, seuil d'absences), paramétrage établissement et statistiques | Terminé |
| **Phase 9a** | KPIs décisionnels et tableau de bord directeur (effectifs, académique sans examens blancs, assiduité, finances FCFA, bulletins, notifications, synthèse) | Terminé |
| **Phase 9b** | Tableaux de bord enseignant (classes affectées, évaluations incomplètes, moyennes, assiduité récente, vue PP) et parent (enfants rattachés, dernier bulletin publié, assiduité, finances & prochaine échéance, notifications, graphique d'évolution) | Terminé |
| **Phase 9c** | Exports rapport PDF A4, exports CSV streaming (UTF-8 avec BOM, séparateur point-virgule) et cache intelligent des agrégats avec invalidation événementielle | Terminé |
| **Phase 10a** | Socle frontend React 19 + TypeScript + Vite + Tailwind CSS (Auth Sanctum, gardes de rôles, layout responsive, design tokens) | Terminé |
| **Phase 10b** | Espace Directeur frontend (Tableau de bord décisionnel Recharts, exports PDF/CSV, gestion des élèves, inscriptions, classes, bulletins, finances, paramètres) | Terminé |
| **Phase 10c** | Espace Enseignant frontend (Mes classes, gestion des évaluations, saisie des notes avec virgule et navigation clavier, appel en lot, examens blancs) | Terminé |
| **Phase 10d** | Espace Parent frontend (Sélecteur multi-enfants, bulletins PDF, assiduité, situation financière & reçus, notifications) & Page publique de vérification QR Code (`/verifier/:jeton`) | **Phase 10 terminée** |

---

## Tableaux de Bord & Endpoints

### 1. Directeur & Administrateur (`role:admin,directeur`)
- `GET /api/dashboard/directeur` : Synthèse globale décisionnelle (effectifs, académique, assiduité, finances, bulletins, notifications récentes).
- `GET /api/dashboard/directeur/effectifs` : KPIs détaillés des effectifs (inscrits actifs, par sexe, par niveau, par classe, évolution vs N-1).
- `GET /api/dashboard/directeur/academique` : Performance académique globale (moyenne générale, taux de réussite, moyennes par classe, top/bas 5 classes, moyennes par matière).
- `GET /api/dashboard/directeur/assiduite` : Absentéisme et discipline (taux non justifié, cumul par classe, top 10 élèves absents, seuil d'alerte).
- `GET /api/dashboard/directeur/finances` : KPIs financiers en FCFA (total attendu, total encaissé, reste à recouvrer, taux de recouvrement, par classe, encaissements 30 jours).
- `GET /api/dashboard/directeur/bulletins` : État d'avancement des bulletins (brouillon, validé, publié, taux de publication, par classe).
- `GET /api/dashboard/directeur/export/pdf` : Rapport complet de synthèse A4 en PDF téléchargeable / imprimable.
- `GET /api/dashboard/directeur/export/csv?section={section}` : Export CSV en streaming avec UTF-8 BOM, séparateur `;`, en-têtes français (`section` : `effectifs`, `academique`, `assiduite`, `finances`).

*Paramètre universel : `?rafraichir=1` permet de court-circuiter le cache et de recalculer les agrégats à la volée.*
*Chaque réponse JSON inclut l'horodatage `meta.genere_le` (ISO 8601).*

### 2. Enseignant (`role:enseignant`, ou directeur/admin via `?enseignant_id=`)
- `GET /api/dashboard/enseignant` : Classes affectées, matières, évaluations avec saisie incomplète (notes manquantes), moyennes de classe, assiduité récente (7j), vue professeur principal.

### 3. Parent (`role:parent`, ou directeur/admin via `?parent_id=`)
- `GET /api/dashboard/parent` : Vue 360° des enfants rattachés (dernier bulletin publié, assiduité de la période, situation financière FCFA & prochaine échéance, notifications non lues, graphique d'évolution des moyennes périodiques).

### 4. Vérification Publique de Document (Public, sans authentification)
- `GET /api/verification/{token}` : Authentification instantanée des documents officiels émis avec QR Code (certificats, attestations, bulletins).

---

## Architecture Frontend (React 19 + TypeScript + Vite)

L'application frontend (`/frontend`) est configurée pour un déploiement continu fluide (notamment sur **Vercel** avec `vercel.json` assurant la réécriture d'URL SPA).
- **Navigation adaptative et responsive** : Bureau avec sidebar, smartphone avec drawer tactile.
- **Mode hors ligne dégradé** : Détection native de l'état réseau avec bandeau d'alerte contextuel.
- **Sécurité et RBAC** : Isolation étanche des périmètres d'accès (`<RequireRole />`) validée par tests E2E.
- **Accessibilité (A11Y)** : Balises sémantiques, contrastes WCAG, navigation clavier complète dans les grilles et formulaires.

---

## Déploiement en Production (Gratuit)

L'application Scolaris est prête pour un déploiement 100% gratuit :
- **Backend API** : Déployé sur **Render** via Docker (`backend/Dockerfile`, Blueprint `render.yaml`), point de contrôle `/api/health`.
- **Frontend SPA** : Déployé sur **Vercel** (`frontend/vercel.json`, preset Vite).
- **Base de données** : PostgreSQL managé avec SSL sur **Neon.tech** ou **Supabase**.
- **Données initiales** : Seeder de démonstration sécurisé `DemoSeeder` (`php artisan db:seed --class=DemoSeeder`).

Pour le guide pas à pas complet, les variables d'environnement requises et les solutions pour le stockage persistant (Cloudflare R2 / Supabase Storage), consultez la documentation détaillée :
[Guide de Déploiement en Production](file:///c:/Users/PC/Desktop/Mes%20projets/scolaris/docs/DEPLOIEMENT.md).

---

## Configuration des Queues

Les notifications (`RelancePaiementNotification`, `BulletinPublieNotification`, `AbsenceNonJustifieeNotification`) implémentent `ShouldQueue` :
- **Hébergement sans worker persistant (ex: Render Gratuit)** : définir `QUEUE_CONNECTION=sync` dans `.env` pour un envoi synchrone immédiat lors de la requête.
- **Hébergement avec worker d'arrière-plan** : définir `QUEUE_CONNECTION=database` et exécuter `php artisan queue:work --tries=3`.

---

## Exécution des tests

```bash
cd backend
php artisan test
```
*Couverture actuelle : 220 tests, 1413 assertions, 0 échec (100% vert).*
