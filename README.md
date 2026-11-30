# Scolaris

Scolaris est une application de gestion scolaire moderne, complète et sécurisée pour établissements d'enseignement primaire et secondaire (collèges et lycées).

## Stack Technique
- **Backend** : Laravel 11, PHP 8.3+, Laravel Sanctum
- **Base de données** : PostgreSQL (avec isolation multi-tenant stricte via `AppartientAEtablissement`)
- **Moteur PDF** : Barryvdh DomPDF + SVG/PNG QR Code
- **Notifications & Queues** : Database, Mail, SMS Channel (driver modulaire avec passerelle `LogSmsGateway`), Laravel Queues

---

## État d'avancement des phases

| Phase | Description | Statut |
| :--- | :--- | :--- |
| **Phase 1** | Socle multi-établissement, authentification Sanctum & RBAC (Admin, Directeur, Enseignant, Parent) | ✅ Terminé |
| **Phase 2** | Années scolaires, régimes (semestriel / trimestriel) et périodes | ✅ Terminé |
| **Phase 3** | Niveaux, classes, matières et coefficients | ✅ Terminé |
| **Phase 4** | Élèves, parents, affiliations, inscriptions et générateur atomique de matricules | ✅ Terminé |
| **Phase 5** | Enseignants, affectations, saisie des notes, validation, réouverture, calcul des moyennes et classements | ✅ Terminé |
| **Phase 6a** | Gestion des absences, retards, appel par classe et justifications | ✅ Terminé |
| **Phase 6b** | Examens blancs isolés, bulletins périodiques et annuels avec snapshots figés et export PDF | ✅ Terminé |
| **Phase 7a** | Frais scolaires, échéanciers ordonnés et gestion des remises | ✅ Terminé |
| **Phase 7b** | Enregistrement des paiements, reçu officiel avec numérotation atomique sécurisée et annulation | ✅ Terminé |
| **Phase 7c** | Situation financière par élève / classe, impayés, journal de caisse et export PDF | ✅ Terminé |
| **Phase 8a** | Photos élèves, documents administratifs sécurisés avec QR code et endpoint de vérification publique | ✅ Terminé |
| **Phase 8b** | Notifications in-app, relances de paiement multi-canaux (Database, Mail, SMS) et commande CLI artisan | ✅ Terminé |
| **Phase 8c** | Notifications d'événements (publication bulletins, seuil d'absences), paramétrage établissement et statistiques | ✅ **Phase 8 terminée** |

---

## Prochaines étapes

1. **Phase 9 — Tableau de bord (Dashboard) & Statistiques décisionnelles** :
   - Indicateurs de performance scolaire par niveau et classe.
   - Suivi financier consolidé (taux de recouvrement, prévisions).
   - Indicateurs d'assiduité et alertes de décrochage.
2. **Frontend React** :
   - Interface utilisateur réactive (SPA React, Tailwind CSS / Vite) pour directeurs, enseignants et parents.

---

## Configuration des Queues & Déploiement

Les notifications (`RelancePaiementNotification`, `BulletinPublieNotification`, `AbsenceNonJustifieeNotification`) implémentent `ShouldQueue` :
- **Hébergement sans worker persistant (ex: Render Gratuit)** : définir `QUEUE_CONNECTION=sync` dans `.env` pour un envoi synchrone immédiat lors de la requête.
- **Hébergement avec worker d'arrière-plan** : définir `QUEUE_CONNECTION=database` et exécuter `php artisan queue:work --tries=3`.

---

## Exécution des tests

```bash
cd backend
php artisan test
```
*Couverture actuelle : 183 tests, 1115 assertions, 0 échec.*
