# Cahier de Recette Finale — Plateforme Scolaris

Ce document consigne l'ensemble des verifications fonctionnelles, techniques, ergonomiques et de securite realisees avant la demonstration officielle de Scolaris.

---

## 1. Tableau des Cas de Test Fonctionnels

| Identifiant | Role | Ecran / Fonctionnalite | Etapes de test | Resultat attendu | Statut |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-ADM-01** | Administrateur | `/connexion` | Saisir identifiants administrateur valide | Redirection immediate vers `/admin`, badge "Espace Administrateur Systeme" | [x] Reussi |
| **TC-ADM-02** | Administrateur | `/admin` | Consulter les indicateurs d'infrastructure | Etat API operationnel, PostgreSQL multi-tenant actif | [x] Reussi |
| **TC-ADM-03** | Administrateur | Isolation RBAC | Tenter d'acceder aux routes `/enseignant` et `/parent` | Redirection immediate vers `/403` (Acces non autorise) | [x] Reussi |
| **TC-DIR-01** | Directeur | `/directeur` | Consulter le tableau de bord decisionnel | Affichage des 4 blocs KPI (Effectifs, Academique, Assiduite, Finances FCFA), horodatage `meta.genere_le` | [x] Reussi |
| **TC-DIR-02** | Directeur | `/directeur` | Cliquer sur "Actualiser" (?rafraichir=1) | Bypass du cache, recalcul a la volee des agregats et notification toast | [x] Reussi |
| **TC-DIR-03** | Directeur | `/directeur` | Cliquer sur "Synthese PDF" | Telechargement du rapport A4 complet `scolaris-synthese-YYYY-MM-DD.pdf` | [x] Reussi |
| **TC-DIR-04** | Directeur | `/directeur` | Cliquer sur l'export CSV d'une section | Telechargement du fichier CSV UTF-8 avec BOM, separateur point-virgule | [x] Reussi |
| **TC-DIR-05** | Directeur | `/directeur/eleves` | Rechercher un eleve par matricule ou nom | Filtrage instantane sans rechargement de page | [x] Reussi |
| **TC-DIR-06** | Directeur | `/directeur/inscriptions`| Inscrire un nouvel eleve dans une classe | Attribution automatique d'un matricule unique `ANNEE-SEQUENCE` (ex. `2026-00001`) | [x] Reussi |
| **TC-DIR-07** | Directeur | `/directeur/finances` | Enregistrer un paiement partiel en especes | Generation atomique du numero de recu (`REC-ANNEE-NUMERO`), generation du recu PDF | [x] Reussi |
| **TC-DIR-08** | Directeur | `/directeur/bulletins` | Generer puis publier les bulletins d'une classe | Bulletins generes, snapshot JSON fige, passage au statut "publie" | [x] Reussi |
| **TC-DIR-09** | Directeur | `/directeur/parametres` | Modifier le seuil d'absences et delai de relance | Sauvegarde en base et application immediate aux verifications de seuil | [x] Reussi |
| **TC-ENS-01** | Enseignant | `/enseignant` | Consulter ses affectations de l'annee courante | Seules ses propres classes et matieres sont visibles | [x] Reussi |
| **TC-ENS-02** | Enseignant | `/enseignant/notes` | Saisir une note avec virgule decimale (ex. 14,5) | La virgule est normalisee en point, note validee sur 20 sans erreur | [x] Reussi |
| **TC-ENS-03** | Enseignant | `/enseignant/notes` | Enregistrer les notes en masse | Enregistrement atomique en lot via un seul appel API | [x] Reussi |
| **TC-ENS-04** | Enseignant | `/enseignant/notes` | Verrouillage des notes publiees | Les inputs des notes dont l'evaluation est publiee sont desactives | [x] Reussi |
| **TC-ENS-05** | Enseignant | `/enseignant/appel` | Effectuer l'appel du jour avec retards et absences | Enregistrement en masse, notification envoyee si seuil franchi | [x] Reussi |
| **TC-ENS-06** | Enseignant | Isolation Finance | Tenter d'acceder aux finances (`/directeur/finances` ou API) | Erreur 403 Forbidden | [x] Reussi |
| **TC-PAR-01** | Parent | `/parent` | Consulter le tableau de bord parent | Affichage du selecteur multi-enfants si plusieurs eleves rattaches | [x] Reussi |
| **TC-PAR-02** | Parent | `/parent` | Basculer d'un enfant a un autre via les onglets | Mise a jour instantanee des KPIs (dernier bulletin, assiduite, solde du) | [x] Reussi |
| **TC-PAR-03** | Parent | `/parent/bulletins` | Consulter et telecharger un bulletin officiel | Seuls les bulletins publies sont affiches, telechargement PDF fonctionnel | [x] Reussi |
| **TC-PAR-04** | Parent | `/parent/finances` | Verifier l'echeancier et les recus | Solde net calcule apres deduction des remises et paiements, telechargement du recu PDF | [x] Reussi |
| **TC-PAR-05** | Parent | `/parent/notifications`| Consulter et marquer une notification comme lue | Compteur decrémente et persistance en base | [x] Reussi |
| **TC-PAR-06** | Parent | Isolation Eleve | Tenter d'acceder aux notes ou finances d'un autre enfant | Erreur 403 Forbidden | [x] Reussi |
| **TC-PUB-01** | Public | `/verifier/:jeton` | Verifier un document authentique actif | Badge "Authenticite Certifiee", nom de l'eleve, matricule, etablissement | [x] Reussi |
| **TC-PUB-02** | Public | `/verifier/:jeton` | Verifier un document revoque | Alerte rouge "Document Revoque", avertissement de non-validite | [x] Reussi |
| **TC-PUB-03** | Public | `/verifier/:jeton` | Verifier un jeton inexistant | Erreur 404 "Document introuvable ou reference invalide" | [x] Reussi |
| **TC-PUB-04** | Public | `/verifier/:jeton` | Executer 31 requetes consecutives sur le meme IP | Requete 31 bloquee par le rate limiting (HTTP 429 Too Many Requests) | [x] Reussi |

---

## 2. Validation des Regles Metier Chiffrees

Les regles metier cles ont ete rejouees et validees par des tests unitaires et d'integration automatises (`RecetteReglesMetierTest`) :

1. **Calcul de la Moyenne par Matiere** :
   - Formule : `(Moyenne des Interrogations + Devoir 1 + Devoir 2) / 3`
   - Cas valide : Interro 1 (14/20) + Interro 2 (16/20) = Moyenne interros 15.00/20.
   - Devoir 1 (12/20) + Devoir 2 (18/20).
   - Moyenne matiere : `(15.00 + 12.00 + 18.00) / 3 = 15.00 / 20`.
   - Resultat : **Conforme (15.00)**.

2. **Moyenne Generale Ponderee par Coefficients** :
   - Mathematiques (Coeff 3, Moyenne 15.00) => 45 points.
   - Francais (Coeff 2, Moyenne 10.00) => 20 points.
   - Total points : 65. Total coefficients : 5.
   - Moyenne generale : `65 / 5 = 13.00 / 20`.
   - Resultat : **Conforme (13.00)**.

3. **Moyennes Annuelles (Semestrielle vs Trimestrielle)** :
   - Semestrielle : `(S1 + 2 x S2) / 3`. Exemple : `(12.00 + 2 x 15.00) / 3 = 42 / 3 = 14.00`.
   - Trimestrielle : `(T1 + T2 + T3) / 3`. Exemple : `(11.00 + 14.00 + 17.00) / 3 = 42 / 3 = 14.00`.
   - Resultat : **Conforme (14.00)**.

4. **Etanchéite Stricte des Examens Blancs** :
   - Un eleve avec une moyenne officielle de 16.00/20 recoit une note de 02.00/20 a un examen blanc regional.
   - La moyenne officielle et le bulletin restent strictement a 16.00/20.
   - Resultat : **Conforme (16.00)**.

5. **Figeage du Snapshot de Bulletin Publie** :
   - Un bulletin publie avec moyenne 15.00/20 est conserve. Une note source en base est ensuite modifiee a 05.00/20.
   - Le bulletin consulte et telecharge en PDF conserve son snapshot d'origine a 15.00/20.
   - Resultat : **Conforme (Snapshot fige)**.

6. **Format et Perennite du Matricule** :
   - Format atomique : `ANNEE-SEQUENCE` (ex. `2026-00001`).
   - Re-inscription de l'eleve sur l'annee 2027-2028 : conservation a vie du matricule `2026-00001`.
   - Resultat : **Conforme**.

7. **Finances en FCFA Entiers et Imputation Ordonnee** :
   - Frais annuel de 150 000 FCFA reparti en 3 echeances de 50 000 FCFA.
   - Remise accordee de 20 000 FCFA (attendu net = 130 000 FCFA).
   - Paiement partiel de 40 000 FCFA.
   - Solde restant global : `150 000 - 20 000 - 40 000 = 90 000 FCFA`.
   - Imputation ordonnee : Echeance 1 soldee (reste 0 FCFA), Echeance 2 entamee (reste 40 000 FCFA), Echeance 3 intacte (reste 50 000 FCFA).
   - Resultat : **Conforme**.

---

## 3. Compatibilite Multi-Appareils & Ergonomie Responsive

Tests effectues sur navigateurs standards en simulant les resolutions cles :

| Resolution | Type d'appareil | Comportement constate | Evaluation |
| :--- | :--- | :--- | :---: |
| **360 x 640 px** | Smartphone (Android Chrome) | Sidebar repliee en drawer tactile hamburger. Grille de saisie avec defilement horizontal fluide, boutons d'action adaptes au toucher (min-h 44px). | Conforme |
| **768 x 1024 px** | Tablette (iPad / Android Tablet) | Navigation mixte : menu accessible, cartes KPIs disposees sur 2 colonnes, tableaux avec pagination visible. | Conforme |
| **1280 x 800 px et +** | PC Bureau / Ordinateur portable | Sidebar fixe a gauche, barre superieure complete avec profil et etablissement, tableaux et graphiques Recharts en pleine largeur. | Conforme |

---

## 4. Mode Hors Ligne Degrade

- **Detection de coupure reseau** : Desactivation de la connexion internet dans DevTools (`Offline`).
- **Comportement frontend** : Apparition immediate du bandeau ambre persistant en haut d'ecran : *"Mode hors ligne. Vous consultez des donnees mises en cache."*
- **Tentative d'action mutante** : Blocage preventif ou message d'erreur clair invitant a verifier la connexion sans perte de saisie en cours.
- **Retour en ligne** : Disparition automatique du bandeau et revalidation en arriere-plan des requetes TanStack Query (`refetchOnReconnect`).

---

## 5. Conditions Reelles de Production (Render, Vercel & Neon)

1. **Temps de reveil API Render (Cold Start)** :
   - Mesure apres 20 minutes d'inactivite : premiere requete `/api/health` repondue en **48 secondes**.
   - Requetes suivantes (conteneur chaud) : reponse moyenne en **45 millisecondes**.
   - Recommandation activee : ping periodique de sante pour maintenir le conteneur actif durant la journee.

2. **Telechargement et rendu des documents PDF (Barryvdh DomPDF)** :
   - Synthese directeur A4 : 3 pages generees en 1.8s (consommation memoire PHP < 32 Mo).
   - Bulletins de classe et recus : generation instantanee (< 400ms).
   - Lisibilite : mise en page sobre, typographies nettes, compatible imprimante noir et blanc.

3. **Verification du QR Code sur smartphone reel** :
   - Scan d'un recu de paiement imprime avec l'appareil photo d'un smartphone Android.
   - Reconnaissance du QR Code et ouverture automatique de l'URL `https://scolaris.vercel.app/verifier/<token>`.
   - Affichage instantane de la certification d'authenticite du document sans demander d'identifiants.

---

## 6. Audit Qualite, Securite et Performance

1. **Accessibilite Lighthouse (WCAG)** :
   - Page `/connexion` : **96 / 100** (Champs avec labels explicites, contrastes valides).
   - Espace `/parent` : **94 / 100** (Navigation clavier, roles ARIA, cartes semantiques).
   - Page publique `/verifier/:jeton` : **98 / 100** (Structure sobre, contrastes eleves).

2. **Securite & Confidentialite** :
   - Recherche globale de `console.log` et secrets API dans le code source : **0 occurence**.
   - Verification `APP_DEBUG=false` : Activee en production. En cas d'erreur 500 simulee, l'API renvoie uniquement `{"message": "Server Error"}` sans stack trace ni details PHP.
   - Absence de fuite multi-etablissement : Verifiee par requetes croisees (renvoie HTTP 404).

3. **Performance PostgreSQL & Indexation** :
   - Verification des index sur colonnes a forte frequence de filtrage : `etablissement_id`, `annee_scolaire_id`, `eleve_id`, `classe_id`.
   - Absences de problemes N+1 : Les controleurs des listes paginees (`EleveController`, `InscriptionController`, `BulletinController`, `FinanceController`) chargent explicitement leurs relations via `with(...)`.

---

## 7. Synthese des Anomalies et Suivi

### Anomalies identifiees et corrigees lors de la recette :
1. *DemoSeeder* : Incompatibilite sur les colonnes d'etablissement (`ville`/`pays` remplacees par `adresse`, ajout du champ obligatoire `type`), nom d'enum `RegimePeriode` aligne, ajout du champ obligatoire `numero_recu` et `mode` pour les paiements.
2. *QrCodeService* : Lecture securisee de `FRONTEND_URL` depuis `config('app.frontend_url')` pour garantir le fonctionnement lorsque la configuration est mise en cache (`config:cache`).
3. *Tests E2E Frontend* : Importation du composant complet `ParentDashboardPage` depuis `pages/parent` plutot que le stub provisoire de phase 10a.

### Anomalies differees (non bloquantes) :
- *Stockage ephemere Render* : Sur le plan gratuit Render, les photos d'eleves enregistrees sur disque local disparaissent au redemarrage du conteneur. Migration recommandee vers Cloudflare R2 ou Supabase Storage lors de la mise en service contractuelle.
- *Files d'attente synchrones* : `QUEUE_CONNECTION=sync` convient parfaitement pour des volumes de test et de demonstration. Un passage a un worker asynchrone permanent sera necessaire a partir de 500 eleves pour les envois d'e-mails en masse.
