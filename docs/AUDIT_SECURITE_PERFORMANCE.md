# Audit Complet de Securite et de Performance — Scolaris

Date de l'audit : 14 decembre 2026
Perimetre : Backend Laravel 11 (Docker / Nginx / PHP-FPM 8.4 / PostgreSQL Neon), Frontend React 19 / Vite (Vercel), RBAC multi-etablissements.

---

## 1. Synthese Globale

| Axe | Niveau actuel | Principaux points forts | Priorites d'amelioration |
| :--- | :---: | :--- | :--- |
| **Securite applicative** | **Bon (8/10)** | Zero injection SQL, zero XSS, isolation multi-tenant sur 22 modeles, re-encodage GD des photos, RBAC granulaire | Expiration tokens Sanctum, en-tetes HTTP de securite (Nginx/Vercel), throttle sur exports PDF |
| **Performance** | **Moyen -> Bon (6.5/10)** | Nginx + PHP-FPM + OPcache + Gzip actifs, `CACHE_STORE=file`, index PostgreSQL composites | Aligner la region Render (Virginia) et Neon (Frankfurt), decouper le bundle JS (`1.18 Mo`) en lazy-loading |

---

## 2. Audit de Securite (OWASP Top 10 & Multi-Tenant)

### A. Points conformes et valides dans le code
1. **Injection SQL (A03)** : **Conforme**. Aucune concatenation de variable utilisateur dans `DB::raw` ou `whereRaw` (`MoyenneService` utilise des parametres lies `?` ; les `DB::raw` des tableaux de bord sont des agregations SQL statiques).
2. **XSS / Injection HTML (A03)** : **Conforme**. Zero `{!! !!}` dans les templates Blade PDF, zero `dangerouslySetInnerHTML`, `innerHTML` ou `eval()` dans le frontend React.
3. **Isolation Multi-Tenant (A01)** : **Conforme**. Les 22 modeles metier appliquent le trait `AppartientAEtablissement` (Global Scope strict par `etablissement_id`). Les tests d'isolation croisee renvoient `404` / `403`.
4. **Controle d'acces RBAC (A01)** : **Conforme**. Middleware `permission:...` avec matrice de 16 permissions sur les 10 roles (incluant Directeur adjoint, Censeur + adjoint, Surveillant + adjoint, Prefet de discipline) et surcharges `permissions_custom`.
5. **Upload de fichiers (A04)** : **Conforme**. `ElevePhotoService` re-encode systematiquement chaque image via PHP GD (`imagecreatefromstring` -> `imagejpeg`/`imagepng`), neutralisant tout payload PHP/polyglotte et supprimant les metadonnees EXIF.
6. **Injection de formules CSV** : **Conforme**. Neutralisation des cellules commencant par `=`, `+`, `-`, `@` dans `DashboardDirecteurController`.
7. **Fuite d'erreurs & secrets** : **Conforme**. `APP_DEBUG=false`, `expose_php = Off`, aucun `console.log`, aucun mot de passe en dur dans le code ou les seeders.

### B. Failles / faiblesses identifiees a corriger

| Priorite | Constat | Emplacement | Risque | Correction recommandee |
| :---: | :--- | :--- | :--- | :--- |
| **P1** | **Tokens Sanctum sans expiration** (`'expiration' => null`) + stockage `localStorage` | `backend/config/sanctum.php:53` | Un jeton vole ou une session laissee ouverte sur un PC partage de l'ecole reste valide indefiniment | Definir `'expiration' => env('SANCTUM_EXPIRATION', 480)` (8 heures) et `'token_prefix' => 'scl_'` |
| **P1** | **En-tetes HTTP de securite absents** | `backend/docker/nginx.conf.template`, `frontend/vercel.json` | Exposition au clickjacking (`X-Frame-Options`), MIME sniffing (`X-Content-Type-Options`) | Ajouter `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` |
| **P1** | **Absence de rate-limiting sur les exports PDF/CSV** | `backend/routes/api.php` | Un utilisateur connecte peut lancer des dizaines de generations DomPDF simultanees et saturer les 512 Mo RAM du conteneur Render | Ajouter `throttle:20,1` sur les routes `/export/pdf`, `/export/csv`, `/bulletins/*/pdf`, `/paiements/*/recu`, `/documents/*/pdf` |
| **P2** | **URL de preview Vercel codee en dur dans le fallback Sanctum** | `backend/config/sanctum.php:23` | Domaine obsolet dans la liste des domaines stateful par defaut | Supprimer `frontend-h7hn0nqo1-...vercel.app` du fallback par defaut |
| **P2** | **Mot de passe minimal a 8 caracteres sans complexite imposee** | `PersonnelController`, `LoginRequest` | Mots de passe faibles possibles pour les comptes d'encadrement | Utiliser `Password::min(8)->letters()->numbers()` lors de la creation de comptes |

---

## 3. Audit de Performance

### A. Optimisations deja en place (commit `db9d147`)
- **Nginx + PHP-FPM 8.4 (8 workers dynamiques) + OPcache (96 Mo, `validate_timestamps=0`) + Gzip** : supprime le goulot d'etranglement mono-thread de `php artisan serve`.
- **`CACHE_STORE=file`** : les lectures du cache dashboard (TTL 600s) s'executent en < 1 ms sur disque local au lieu de requeter PostgreSQL.
- **Index PostgreSQL composites** : presents sur `inscriptions (classe_id, statut)`, `absences (eleve_id, justifiee, type)`, `paiements (date_paiement)`, `evaluations`, `notification_envois`.

### B. Goulots d'etranglement restants (par impact)

| Impact | Constat | Mesure / Cause | Gain estime apres correction |
| :---: | :--- | :--- | :--- |
| **CRITIQUE** | **Decalage geographique Render (Virginia, US) <-> Neon (Frankfurt, EU)** | Chaque requete SQL traverse l'Atlantique (~90 a 120 ms par aller-retour). Une page a 10 requetes perd ~1.1 s uniquement en latence reseau | **-70 % a -85 %** sur le temps de reponse API en placant Render et Neon dans la meme region (ex. tous deux a **Frankfurt**, plus proche du Benin !) |
| **ELEVE** | **Bundle JS monolithique (`1 185 kB` / `336 kB` gzip)** | `frontend/src/App.tsx` importe toutes les pages (Admin, Directeur, Recharts, Enseignant, Parent) des le chargement de `/connexion` ou `/verifier/:jeton` | **-65 %** de JS initial sur mobile (3G/4G au Benin) via `React.lazy()` + `Suspense` et decoupage `manualChunks` (Recharts isole dans son propre chunk) |
| **MOYEN** | **Cold start Render plan gratuit (~45-50 s)** | Mise en veille apres 15 min d'inactivite | Maintien a chaud par ping UptimeRobot gratuit toutes les 10 min sur `/api/health` |
| **MOYEN** | **Stockage ephemere des photos eleves** | Disque local Render reinitialise a chaque redeploiement | Migration vers **Cloudflare R2** (10 Go gratuits) ou **Supabase Storage** (1 Go gratuit) |

---

## 4. Plan d'Action Recommande (Quick Wins immediats)

1. **Securite (10 min)** :
   - Activer l'expiration des tokens Sanctum (`480` min) et nettoyer le fallback `sanctum.php`.
   - Ajouter les en-tetes de securite HTTP dans `nginx.conf.template` et `frontend/vercel.json`.
   - Ajouter `throttle:20,1` sur les endpoints PDF/CSV.
2. **Performance Frontend (10 min)** :
   - Passer les routes de `frontend/src/App.tsx` en `React.lazy()` + `Suspense` et separer `recharts` dans `vite.config.ts`.
3. **Performance Reseau / Infra (15 min)** :
   - Aligner la region Render et Neon (**Frankfurt** recommande pour le Benin : latence optimale Europe-Afrique de l'Ouest, et Neon `scolaris-prod` y est deja !).
