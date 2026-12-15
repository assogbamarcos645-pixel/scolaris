<?php

namespace Database\Seeders;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeDocument;
use App\Enums\TypeEvaluation;
use App\Enums\TypeFrais;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Document;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Frais;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\Inscription;
use App\Models\User;
use App\Services\BulletinService;
use App\Services\DocumentService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    /**
     * Seed production-safe demo data for Scolaris.
     * Passwords are read strictly from environment variables:
     * DEMO_ADMIN_PASSWORD, DEMO_DIRECTEUR_PASSWORD, DEMO_ENSEIGNANT_PASSWORD, DEMO_PARENT_PASSWORD.
     * If not provided, strong random passwords are generated and logged.
     */
    public function run(): void
    {
        $adminPasswordEnv = env('DEMO_ADMIN_PASSWORD');
        $directeurPasswordEnv = env('DEMO_DIRECTEUR_PASSWORD');
        $enseignantPasswordEnv = env('DEMO_ENSEIGNANT_PASSWORD');
        $parentPasswordEnv = env('DEMO_PARENT_PASSWORD');

        $adminPassword = $adminPasswordEnv ?: Str::random(16);
        $directeurPassword = $directeurPasswordEnv ?: Str::random(16);
        $enseignantPassword = $enseignantPasswordEnv ?: Str::random(16);
        $parentPassword = $parentPasswordEnv ?: Str::random(16);

        if (! $adminPasswordEnv) {
            $this->command?->info("Mot de passe Admin genere aleatoirement : {$adminPassword}");
        }

        if (! $directeurPasswordEnv) {
            $this->command?->info("Mot de passe Directeur genere aleatoirement : {$directeurPassword}");
        }

        if (! $enseignantPasswordEnv) {
            $this->command?->info("Mot de passe Enseignant genere aleatoirement : {$enseignantPassword}");
        }

        if (! $parentPasswordEnv) {
            $this->command?->info("Mot de passe Parent genere aleatoirement : {$parentPassword}");
        }

        DB::transaction(function () use (
            $adminPassword,
            $directeurPassword,
            $enseignantPassword,
            $parentPassword,
            $adminPasswordEnv,
            $directeurPasswordEnv,
            $enseignantPasswordEnv,
            $parentPasswordEnv
        ) {
            // 1. Etablissement fictif (format Benin : +229 01 XX XX XX XX, Cotonou, .bj)
            $etablissement = Etablissement::updateOrCreate(
                ['code' => 'DEMO-LYCEE'],
                [
                    'nom' => "Lycee d'Excellence Demo",
                    'type' => 'lycee',
                    'adresse' => 'Boulevard de la Marina, Cotonou, Benin',
                    'telephone' => '+229 01 21 30 00 01',
                    'email' => 'contact@lycee-demo.bj',
                    'actif' => true,
                    'conduite_incluse' => true,
                    'seuil_absences_notification' => 3,
                    'delai_relances_jours' => 7,
                ]
            );

            // 2. Utilisateur Administrateur Global
            $adminUser = User::firstOrCreate(
                ['email' => 'admin.demo@scolaris.test'],
                [
                    'name' => 'Super Admin Demo',
                    'password' => $adminPassword,
                    'role' => Role::ADMIN,
                    'actif' => true,
                ]
            );
            if ($adminPasswordEnv) {
                $adminUser->update(['password' => $adminPassword, 'actif' => true]);
            }

            // 3. Utilisateur Directeur d'etablissement
            $directeurUser = User::firstOrCreate(
                ['email' => 'directeur.demo@scolaris.test'],
                [
                    'name' => 'KOUADIO Jean-Paul',
                    'password' => $directeurPassword,
                    'role' => Role::DIRECTEUR,
                    'etablissement_id' => $etablissement->id,
                    'actif' => true,
                ]
            );
            if ($directeurPasswordEnv) {
                $directeurUser->update(['password' => $directeurPassword, 'actif' => true]);
            }

            // 4. Annee Scolaire courante
            $anneeCourante = AnneeScolaire::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => '2026-2027',
                ],
                [
                    'date_debut' => '2026-09-01',
                    'date_fin' => '2027-06-30',
                    'est_courante' => true,
                    'regime' => RegimePeriode::TRIMESTRIEL->value,
                ]
            );

            // Periodes (Trimestres)
            $p1 = Periode::withoutGlobalScopes()->firstOrCreate(
                ['annee_scolaire_id' => $anneeCourante->id, 'numero' => 1],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => '1er Trimestre',
                    'date_debut' => '2026-09-01',
                    'date_fin' => '2026-12-15',
                ]
            );

            $p2 = Periode::withoutGlobalScopes()->firstOrCreate(
                ['annee_scolaire_id' => $anneeCourante->id, 'numero' => 2],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => '2eme Trimestre',
                    'date_debut' => '2027-01-05',
                    'date_fin' => '2027-03-31',
                ]
            );

            $p3 = Periode::withoutGlobalScopes()->firstOrCreate(
                ['annee_scolaire_id' => $anneeCourante->id, 'numero' => 3],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => '3eme Trimestre',
                    'date_debut' => '2027-04-06',
                    'date_fin' => '2027-06-30',
                ]
            );

            // 5. Niveau et Classes
            $niveau6 = Niveau::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => 'Classe de Sixieme'],
                ['ordre' => 1]
            );

            $classe6A = Classe::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => '6eme A'],
                [
                    'niveau_id' => $niveau6->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                    'effectif_max' => 35,
                    'est_classe_examen' => false,
                ]
            );

            // 6. Matieres avec coefficients
            $matMaths = Matiere::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => 'Mathematiques'],
                ['code' => 'MATH']
            );

            $matFr = Matiere::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => 'Francais'],
                ['code' => 'FRAN']
            );

            $niveau6->matieres()->syncWithoutDetaching([
                $matMaths->id => ['coefficient' => 4],
                $matFr->id => ['coefficient' => 3],
            ]);

            // 7. Enseignant
            $enseignantUser = User::firstOrCreate(
                ['email' => 'prof.maths.demo@scolaris.test'],
                [
                    'name' => 'KONE Mamadou',
                    'password' => $enseignantPassword,
                    'role' => Role::ENSEIGNANT,
                    'etablissement_id' => $etablissement->id,
                    'actif' => true,
                ]
            );
            if ($enseignantPasswordEnv) {
                $enseignantUser->update(['password' => $enseignantPassword, 'actif' => true]);
            }

            $enseignant = Enseignant::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => $enseignantUser->id],
                [
                    'etablissement_id' => $etablissement->id,
                    'nom' => 'KONE',
                    'prenoms' => 'Mamadou',
                    'sexe' => 'M',
                    'specialite' => 'Mathematiques',
                    'telephone' => '+229 01 97 00 00 01',
                    'email' => 'prof.maths.demo@scolaris.test',
                    'actif' => true,
                ]
            );

            // Affectation
            Affectation::withoutGlobalScopes()->firstOrCreate(
                [
                    'annee_scolaire_id' => $anneeCourante->id,
                    'classe_id' => $classe6A->id,
                    'matiere_id' => $matMaths->id,
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'enseignant_id' => $enseignant->id,
                ]
            );

            // 8. Parent d'eleve (avec 2 enfants)
            $parentUser = User::firstOrCreate(
                ['email' => 'parent.demo@scolaris.test'],
                [
                    'name' => 'KOUASSI Christine',
                    'password' => $parentPassword,
                    'role' => Role::PARENT,
                    'etablissement_id' => $etablissement->id,
                    'actif' => true,
                ]
            );
            if ($parentPasswordEnv) {
                $parentUser->update(['password' => $parentPassword, 'actif' => true]);
            }

            $parent = ParentEleve::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => $parentUser->id],
                [
                    'etablissement_id' => $etablissement->id,
                    'nom' => 'KOUASSI',
                    'prenoms' => 'Christine',
                    'telephone' => '+229 01 96 00 00 01',
                    'email' => 'parent.demo@scolaris.test',
                    'profession' => 'Comptable',
                    'adresse' => 'Akpakpa, Cotonou, Benin',
                ]
            );

            // 9. Eleves et Inscriptions (2 enfants pour le parent)
            $eleve1 = Eleve::withoutGlobalScopes()->updateOrCreate(
                ['etablissement_id' => $etablissement->id, 'matricule' => 'MAT-2026-00001'],
                [
                    'nom' => 'KOUASSI',
                    'prenoms' => 'Aya Grace',
                    'sexe' => 'F',
                    'date_naissance' => '2014-04-12',
                    'lieu_naissance' => 'Cotonou',
                    'adresse' => 'Akpakpa, Cotonou, Benin',
                ]
            );

            $eleve2 = Eleve::withoutGlobalScopes()->updateOrCreate(
                ['etablissement_id' => $etablissement->id, 'matricule' => 'MAT-2026-00002'],
                [
                    'nom' => 'KOUASSI',
                    'prenoms' => 'Koffi Moussa',
                    'sexe' => 'M',
                    'date_naissance' => '2012-08-25',
                    'lieu_naissance' => 'Porto-Novo',
                    'adresse' => 'Akpakpa, Cotonou, Benin',
                ]
            );

            // Lier les 2 enfants au compte parent Christine KOUASSI
            $eleve1->parents()->syncWithoutDetaching([
                $parent->id => [
                    'lien' => 'mere',
                    'est_contact_principal' => true,
                ],
            ]);

            $eleve2->parents()->syncWithoutDetaching([
                $parent->id => [
                    'lien' => 'mere',
                    'est_contact_principal' => true,
                ],
            ]);

            // Inscriptions actives
            Inscription::withoutGlobalScopes()->firstOrCreate(
                [
                    'eleve_id' => $eleve1->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'classe_id' => $classe6A->id,
                    'statut' => StatutInscription::ACTIVE->value,
                    'date_inscription' => '2026-09-02',
                    'type' => 'nouvelle',
                ]
            );

            Inscription::withoutGlobalScopes()->firstOrCreate(
                [
                    'eleve_id' => $eleve2->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'classe_id' => $classe6A->id,
                    'statut' => StatutInscription::ACTIVE->value,
                    'date_inscription' => '2026-09-03',
                    'type' => 'nouvelle',
                ]
            );

            // 10. Frais & Echeancier (avec impaye visible)
            $frais = Frais::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                    'niveau_id' => $niveau6->id,
                    'libelle' => 'Scolarite Annuelle 6eme',
                ],
                [
                    'type' => TypeFrais::SCOLARITE->value,
                    'montant' => 150000,
                    'obligatoire' => true,
                ]
            );

            $dateAujourdhui = Carbon::now();
            $ech1 = Echeance::withoutGlobalScopes()->firstOrCreate(
                ['frais_id' => $frais->id, 'ordre' => 1],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => 'Tranche 1 - Rentrée',
                    'montant' => 50000,
                    'date_limite' => $dateAujourdhui->copy()->subDays(30)->toDateString(),
                ]
            );

            $ech2 = Echeance::withoutGlobalScopes()->firstOrCreate(
                ['frais_id' => $frais->id, 'ordre' => 2],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => 'Tranche 2 - Janvier',
                    'montant' => 50000,
                    'date_limite' => $dateAujourdhui->copy()->addDays(45)->toDateString(),
                ]
            );

            $ech3 = Echeance::withoutGlobalScopes()->firstOrCreate(
                ['frais_id' => $frais->id, 'ordre' => 3],
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => 'Tranche 3 - Avril',
                    'montant' => 50000,
                    'date_limite' => $dateAujourdhui->copy()->addDays(120)->toDateString(),
                ]
            );

            // Paiement partiel de 50 000 FCFA uniquement pour Aya Grâce (eleve 1)
            Paiement::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'eleve_id' => $eleve1->id,
                    'numero_recu' => 'REC-2026-00001',
                ],
                [
                    'annee_scolaire_id' => $anneeCourante->id,
                    'frais_id' => $frais->id,
                    'echeance_id' => $ech1->id,
                    'montant' => 50000,
                    'mode' => ModePaiement::ESPECES->value,
                    'date_paiement' => '2026-09-10',
                    'recu_par_user_id' => $directeurUser->id,
                    'statut' => 'valide',
                ]
            );

            // 11. Evaluations et Notes (Notes Publiées + Évaluation en cours)
            // Evaluation 1 : Interrogation 1 (Publiée)
            $eval1 = Evaluation::withoutGlobalScopes()->firstOrCreate(
                [
                    'classe_id' => $classe6A->id,
                    'matiere_id' => $matMaths->id,
                    'periode_id' => $p1->id,
                    'type' => TypeEvaluation::INTERROGATION->value,
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                    'enseignant_id' => $enseignant->id,
                    'titre' => 'Interrogation 1 : Fractions',
                    'date_evaluation' => '2026-10-10',
                    'bareme' => 20,
                    'statut' => StatutEvaluation::PUBLIEE->value,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                ['evaluation_id' => $eval1->id, 'eleve_id' => $eleve1->id],
                [
                    'valeur' => 16.5,
                    'absent' => false,
                    'observation' => 'Tres bonne assimilation',
                    'saisi_par' => $enseignantUser->id,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                ['evaluation_id' => $eval1->id, 'eleve_id' => $eleve2->id],
                [
                    'valeur' => 12.0,
                    'absent' => false,
                    'observation' => 'Travail satisfaisant',
                    'saisi_par' => $enseignantUser->id,
                ]
            );

            // Evaluation 2 : Devoir Surveille 1 (Publié)
            $eval2 = Evaluation::withoutGlobalScopes()->firstOrCreate(
                [
                    'classe_id' => $classe6A->id,
                    'matiere_id' => $matMaths->id,
                    'periode_id' => $p1->id,
                    'type' => TypeEvaluation::DEVOIR->value,
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                    'enseignant_id' => $enseignant->id,
                    'titre' => 'Devoir Surveillé 1 : Géométrie & Fractions',
                    'date_evaluation' => '2026-11-15',
                    'bareme' => 20,
                    'statut' => StatutEvaluation::PUBLIEE->value,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                ['evaluation_id' => $eval2->id, 'eleve_id' => $eleve1->id],
                [
                    'valeur' => 15.0,
                    'absent' => false,
                    'observation' => 'Excellente precision',
                    'saisi_par' => $enseignantUser->id,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                ['evaluation_id' => $eval2->id, 'eleve_id' => $eleve2->id],
                [
                    'valeur' => 11.5,
                    'absent' => false,
                    'observation' => 'Efforts a poursuivre',
                    'saisi_par' => $enseignantUser->id,
                ]
            );

            // Evaluation 3 : Interrogation 2 (Brouillon au 2eme Trimestre / En cours de saisie pour l'enseignant)
            Evaluation::withoutGlobalScopes()->firstOrCreate(
                [
                    'classe_id' => $classe6A->id,
                    'matiere_id' => $matMaths->id,
                    'periode_id' => $p2->id,
                    'titre' => 'Interrogation 2 : Equations simples',
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $anneeCourante->id,
                    'enseignant_id' => $enseignant->id,
                    'type' => TypeEvaluation::INTERROGATION->value,
                    'date_evaluation' => '2027-01-15',
                    'bareme' => 20,
                    'statut' => StatutEvaluation::BROUILLON->value,
                ]
            );

            // 12. Bulletin officiel publie pour Aya Grace (generer() renvoie le bulletin existant s'il est deja publie)
            $bulletinService = app(BulletinService::class);
            $bulletin = $bulletinService->generer($eleve1, $p1, $classe6A);
            if (! $bulletin->estPublie()) {
                $bulletinService->publier($bulletin);
            }

            // 13. Document officiel certifie avec QR Code (Certificat de scolarite), emis une seule fois
            $certificatExiste = Document::withoutGlobalScopes()
                ->where('eleve_id', $eleve1->id)
                ->where('annee_scolaire_id', $anneeCourante->id)
                ->where('type', TypeDocument::CERTIFICAT_SCOLARITE->value)
                ->where('statut', 'valide')
                ->exists();

            if (! $certificatExiste) {
                $documentService = app(DocumentService::class);
                $documentService->emettre($eleve1, $anneeCourante, TypeDocument::CERTIFICAT_SCOLARITE, $directeurUser);
            }

            // 14. Compte de connexion Espace Eleve pour le premier eleve demo
            $elevePassword = env('DEMO_ELEVE_PASSWORD') ?: $parentPassword;
            $eleveUser = User::firstOrCreate(
                ['email' => 'eleve.demo@scolaris.test'],
                [
                    'name' => trim($eleve1->prenoms.' '.$eleve1->nom),
                    'password' => $elevePassword,
                    'role' => Role::ELEVE,
                    'etablissement_id' => $etablissement->id,
                    'actif' => true,
                ]
            );
            if ($parentPasswordEnv || env('DEMO_ELEVE_PASSWORD')) {
                $eleveUser->update(['password' => $elevePassword, 'actif' => true]);
            }
            if (! $eleve1->user_id) {
                $eleve1->update(['user_id' => $eleveUser->id]);
            }
        });

        $this->command?->info("DemoSeeder execute avec succes : etablissement complet, parent avec 2 enfants, notes publiees, bulletin officiel, impaye reel et document avec QR code generes.");
    }
}
