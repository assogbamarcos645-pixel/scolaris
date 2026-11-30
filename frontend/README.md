# Scolaris Frontend

Interface utilisateur web moderne et réactive pour la plateforme de gestion scolaire **Scolaris**.

Développée avec **React 19**, **TypeScript**, **Vite** et **Tailwind CSS**, elle se connecte à l'API RESTful Laravel via Laravel Sanctum.

---

## 🚀 Fonctionnalités du Socle Frontend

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

## 🛠️ Structure des Dossiers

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

## 💻 Installation & Démarrage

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

## 🧪 Tests & Build

- **Lancer les tests Vitest** :
  ```bash
  npm run test
  ```
  *(14 tests unitaires couvrant la connexion, les gardes de rôles, les intercepteurs API et les formateurs de devises)*

- **Compiler l'application pour la production** :
  ```bash
  npm run build
  ```
  *(Vérifie le typage strict TypeScript et génère le bundle optimisé dans `/dist`)*
