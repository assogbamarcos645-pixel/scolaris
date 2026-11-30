# Scolaris Frontend

Interface utilisateur web moderne et réactive pour la plateforme de gestion scolaire **Scolaris**.

Développée avec **React 19**, **TypeScript**, **Vite** et **Tailwind CSS**, elle se connecte à l'API RESTful Laravel via Laravel Sanctum.

---

## Fonctionnalités du Socle Frontend

1. **Client API & Authentification Sanctum (`src/lib/api.ts`)** :
   - Instance Axios configurée avec `baseURL` dynamique via `VITE_API_URL`.
   - Intercepteur de requête injectant automatiquement le token Sanctum (`Bearer <token>`).
   - Intercepteur de réponse gérant l'expiration de session (401) avec redirection automatique vers `/connexion`.
   - Normalisation automatique en français des erreurs de validation Laravel (422).

2. **Gestion de Session & Contexte (`src/context/AuthContext.tsx`)** :
   - Stockage persistant du token (`localStorage`).
   - Rechargement et synchronisation automatique de session via `GET /api/me`.
   - Informations utilisateur, rôle et établissement actif partagés dans toute l'application.

3. **Routage Dynamique & Gardes de Rôle (`src/components/auth/RequireRole.tsx`)** :
   - Redirection intelligente post-connexion selon le rôle (`/admin`, `/directeur`, `/enseignant`, `/parent`).
   - Protection stricte des routes avec le composant `<RequireRole roles={[...]}>`.
   - Pages d'erreur dédiées : **403 (Accès interdit)** et **404 (Introuvable)**.

4. **Layout Responsive (`src/components/layout/AppLayout.tsx`)** :
   - Barre latérale (sidebar) repliable pour écrans de bureau et menu burger coulissant sur smartphone.
   - Menus de navigation contextuels selon le profil de l'utilisateur.
   - En-tête affichant le nom de l'établissement et l'année scolaire active.

5. **Bibliothèque de Composants UI Réutilisables (`src/components/ui/`)** :
   - `Button` : Variantes (primary, secondary, outline, danger, ghost), tailles et état de chargement (`isLoading`).
   - `Input` : Champ texte avec label, gestion d'erreurs et texte d'aide.
   - `Select` : Sélecteur personnalisé avec options typées.
   - `Card` : Conteneur structuré avec en-tête, titre, sous-titre et slot d'action.
   - `Table` : Tableau de données paginé avec gestion du chargement et état vide.
   - `Badge` : Badges d'état (succès, avertissement, danger, info, neutre).
   - `Modal` : Boîte de dialogue accessible avec gestion de la touche Échap et backdrop flouté.
   - `Toast` : Notifications éphémères in-app (succès, erreur, information).
   - `Spinner` : Indicateur de chargement circulaire fluide.
   - `EmptyState` & `ErrorState` : Vues d'absence de données et de gestion d'erreur avec bouton de réessai.

6. **Utilitaires Scolaris (`src/utils/`)** :
   - `formatFCFA` : Formate les montants en FCFA (nombres entiers stricts avec séparateur d'espace).
   - `formatDate` : Formate les dates ISO au format francophone complet (ex. 1 septembre 2026).
   - `usePagination` : Hook personnalisé pour la pagination des listes et tableaux.

---

## Structure des Dossiers

```
frontend/
├── src/
│   ├── components/
│   │   ├── auth/          # Gardes de rôle et redirections (<RequireRole />, <RoleRedirect />)
│   │   ├── layout/        # Structure d'application (<AppLayout />)
│   │   └── ui/            # Composants graphiques atomiques réutilisables (Button, Input, Table, etc.)
│   ├── context/           # Contexte d'authentification Sanctum (AuthContext)
│   ├── hooks/             # Hooks React personnalisés (usePagination)
│   ├── lib/               # Instance Axios et configuration d'API (api.ts)
│   ├── pages/             # Pages complètes (ConnexionPage, Page403, Page404)
│   │   └── dashboards/    # Espaces d'accueil par profil (Admin, Directeur, Enseignant, Parent)
│   ├── test/              # Tests unitaires et d'intégration Vitest + Testing Library
│   ├── types/             # Définitions TypeScript globales (User, Role, Etablissement, etc.)
│   ├── utils/             # Utilitaires de formatage (formatFCFA, formatDate, cn)
│   ├── App.tsx            # Déclaration de l'arbre de routage (React Router)
│   └── main.tsx           # Point d'entrée Vite
├── tailwind.config.js     # Thème Tailwind (palette vert forêt institutionnelle)
├── vite.config.ts         # Configuration Vite, alias de chemin (@/) et runner Vitest
└── tsconfig.json          # Configuration du compilateur TypeScript
```

---

## Installation & Démarrage

### 1. Variables d'Environnement
Créez un fichier `.env` à la racine du dossier `frontend` :

```env
VITE_API_URL=http://localhost:8000/api
```

### 2. Installation des Dépendances
```bash
npm install
```

### 3. Démarrage en Mode Développement
```bash
npm run dev
```

---

## Écrans Directeur (/directeur/*) — Phase 10b

L'espace directeur et administration d'établissement regroupe les fonctionnalités de pilotage stratégique et opérationnel :

1. **Tableau de bord décisionnel (`/directeur`)** :
   - Cartes KPIs dynamiques : Effectifs actifs, Moyenne générale académique, Taux d'assiduité, Recouvrement financier en FCFA.
   - Graphiques analytiques (Recharts) : Répartition par niveau (BarChart), Parité filles/garçons (PieChart), Évolution des encaissements sur 30 jours (LineChart), Moyennes par classe.
   - Suivi d'avancement des publications de bulletins de notes et alertes impayés/absences critiques.
   - Rafraîchissement à la demande (`?rafraichir=1`) avec affichage de l'horodatage `meta.genere_le`.
   - Boutons d'export : Rapport de synthèse PDF A4 officiel et CSV séparés par section (`effectifs`, `academique`, `assiduite`, `finances`).

2. **Gestion des Élèves (`/directeur/eleves`)** :
   - Liste paginée avec recherche en temps réel (nom, prénoms, matricule).
   - Fiche élève complète (matricule officiel, photo d'identité, filiation/parents, inscription active).
   - Création d'élève avec validation Zod et téléversement/suppression de photo d'identité.

3. **Inscriptions & Mouvements Scolaires (`/directeur/inscriptions`)** :
   - Enregistrement des nouvelles inscriptions individuelles par classe.
   - Assistant de réinscription en masse pour bascule de promotions entières.
   - Changement de classe et annulation administrative avec motif.

4. **Classes, Enseignants & Affectations (`/directeur/classes`)** :
   - Liste des classes et effectifs inscrits.
   - Affectation des enseignants par matière et désignation du professeur principal.

5. **Bulletins de Notes (`/directeur/bulletins`)** :
   - Calcul et génération des moyennes/rangs par classe et période.
   - Publication en masse avec notifications aux parents.
   - Téléchargement individuel du bulletin PDF officiel.

6. **Gestion Financière (`/directeur/finances`)** :
   - Situation financière globale et par classe (montant facturé, encaissé, reste à recouvrer).
   - Suivi des impayés avec fiches familles.
   - Journal de caisse en temps réel et export PDF.
   - Enregistrement des encaissements avec impression immédiate du reçu officiel PDF.
   - Déclenchement des relances automatiques de paiement (email / SMS).

7. **Paramètres de l'Établissement (`/directeur/parametres`)** :
   - Configuration du seuil d'absences injustifiées déclenchant l'alerte parentale.
   - Délai de relance des paiements (en jours).
   - Activation/désactivation des canaux de notification (email, SMS).

---

## Écrans Enseignant (/enseignant/*) — Phase 10c

L'espace pédagogique dédié aux enseignants regroupe les outils de suivi et de gestion de classe :

1. **Tableau de bord enseignant (`/enseignant`)** :
   - Indicateurs synthétiques : mes classes/matières, total des évaluations, notes en attente de saisie, absences récentes (7 jours).
   - Carte de rôle « Professeur Principal » avec classes rattachées.
   - Liste des classes et matières dispensées pour l'année courante avec effectif d'élèves.
   - Moyennes de classe et taux de réussite en temps réel sur la période courante.
   - Alertes des évaluations avec saisie incomplète et absences injustifiées récentes.

2. **Mes classes et matières (`/enseignant/classes`)** :
   - Cartes de cours interactives par affectation active (classe, matière, code matière, professeur principal).
   - Raccourcis directs vers la création d'évaluations et l'appel de classe.

3. **Gestion des Évaluations (`/enseignant/evaluations`)** :
   - Liste des interrogations, devoirs et examens blancs avec filtres par classe, matière et type.
   - Création d'évaluation avec vérification des règles de gestion (max 2 devoirs par période, période obligatoire pour interro/devoir, session obligatoire pour examen blanc).
   - Validation directe de l'évaluation (passage du statut `brouillon` à `validee`).
   - Suppression des évaluations brouillon.

4. **Saisie des Notes (`/enseignant/notes`)** :
   - Grille de saisie par classe et évaluation avec calcul du barème.
   - Validation des notes sur 20 avec acceptation de la virgule décimale (`14,5` converti en `14.5`).
   - Gestion unitaire des absents : désactivation automatique de la note et neutralisation.
   - Navigation clavier fluide : touche `Entrée` ou `Tab` pour passer d'un élève au suivant.
   - Enregistrement en lot des notes et verrouillage automatique en lecture seule si validée ou publiée.

5. **Appel de Classe (`/enseignant/appel`)** :
   - Feuille d'appel interactive avec liste des élèves inscrits actifs.
   - Bouton d'action rapide « Tous Présents ».
   - Saisie en lot des présences, absences et retards avec durée (en minutes) et motifs éventuels.

6. **Résultats des Examens Blancs (`/enseignant/examens-blancs`)** :
   - Sélection par classe et session d'examen blanc.
   - Statistiques globales : effectif, taux de réussite, moyenne générale, meilleure et plus faible moyenne.
   - Tableau complet des élèves : notes par matière avec coefficients, total des points, moyenne sur 20, rang, mention et statut (admis / ajourné).

---

## Écrans Parent (/parent/*) & Vérification Publique — Phase 10d

L'espace parent offre aux familles un accès direct et transparent au dossier de leurs enfants :

1. **Tableau de Bord Parent (`/parent`)** :
   - Sélecteur multi-enfants dynamique pour les parents ayant plusieurs enfants scolarisés dans l'établissement.
   - Synthèse complète : dernier bulletin officiel publié avec moyenne et rang, assiduité de la période courante, situation financière FCFA et prochaine date d'échéance de scolarité.
   - Graphique de progression et d'évolution des moyennes périodiques.
   - Dernières notifications et alertes scolaires.

2. **Bulletins de Notes (`/parent/bulletins`)** :
   - Historique des bulletins périodiques et annuels publiés.
   - Téléchargement direct du bulletin officiel au format PDF.

3. **Assiduité & Absences (`/parent/assiduite`)** :
   - Cumul des absences et retards de la période.
   - Distinction claire entre absences justifiées et non justifiées.
   - Détail des motifs et durées de retards.

4. **Finances & Frais de Scolarité (`/parent/finances`)** :
   - Échéancier officiel par tranche avec dates limites et reste à payer.
   - Historique des encaissements enregistrés par l'école.
   - Téléchargement des reçus officiels de paiement en PDF avec numéro de quittance.

5. **Notifications & Alertes (`/parent/notifications`)** :
   - Liste des alertes d'absences, de relances et de publications de notes.
   - Actions « Marquer comme lu » et « Tout marquer comme lu ».

6. **Vérification Publique de Document (`/verifier/:jeton`)** :
   - Endpoint public accessible sans authentification via le QR Code imprimé sur les documents scolaires.
   - Contrôle d'authenticité cryptographique : vérifie la validité, la date d'émission, l'élève, la classe et l'établissement émetteur.
   - Détection et signalement explicite des documents falsifiés ou révoqués.

---

## Tests & Build

- **Lancer les tests Vitest** :
```bash
npm run test
```
*(9 suites de tests, 33 tests unitaires, d'intégration et E2E au vert)*

- **Compiler l'application pour production** :
```bash
npm run build
```
*(Vérifie le typage strict TypeScript et génère le bundle optimisé dans `/dist` pour déploiement Vercel avec `vercel.json`)*
