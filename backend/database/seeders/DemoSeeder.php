<?php

namespace Database\Seeders;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEvaluation;
use App\Enums\TypeFrais;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Frais;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\Inscription;
use App\Models\User;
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
        $adminPassword = env('DEMO_ADMIN_PASSWORD');
        $directeurPassword = env('DEMO_DIRECTEUR_PASSWORD');
        $enseignantPassword = env('DEMO_ENSEIGNANT_PASSWORD');
        $parentPassword = env('DEMO_PARENT_PASSWORD');

        if (! $adminPassword) {
            $adminPassword = Str::random(16);
            $this->command?->info("Mot de passe Admin genere aleatoirement : {$adminPassword}");
        }

        if (! $directeurPassword) {
            $directeurPassword = Str::random(16);
            $this->command?->info("Mot de passe Directeur genere aleatoirement : {$directeurPassword}");
        }

        if (! $enseignantPassword) {
            $enseignantPassword = Str::random(16);
            $this->command?->info("Mot de passe Enseignant genere aleatoirement : {$enseignantPassword}");
        }

        if (! $parentPassword) {
            $parentPassword = Str::random(16);
            $this->command?->info("Mot de passe Parent genere aleatoirement : {$parentPassword}");
        }

        DB::transaction(function () use ($adminPassword, $directeurPassword, $enseignantPassword, $parentPassword) {
            // 1. Etablissement fictif
            $etablissement = Etablissement::firstOrCreate(
                ['code' => 'DEMO-LYCEE'],
                [
                    'nom' => "Lycee d'Excellence Demo",
                    'type' => 'lycee',
                    'adresse' => 'Boulevard de la Republique, Abidjan',
                    'telephone' => '+225 07 00 00 00 01',
                    'email' => 'contact@lycee-demo.ci',
                    'actif' => true,
                    'conduite_incluse' => true,
                    'seuil_absences_notification' => 3,
                    'delai_relances_jours' => 7,
                ]
            );

            // 2. Utilisateur Administrateur Global
            User::firstOrCreate(
                ['email' => 'admin.demo@scolaris.test'],
                [
                    'name' => 'Super Admin Demo',
                    'password' => $adminPassword,
                    'role' => Role::ADMIN,
                    'actif' => true,
                ]
            );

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

            // 6. Matieres
            $matMaths = Matiere::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => 'Mathematiques'],
                ['code' => 'MATH']
            );

            $matFr = Matiere::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'libelle' => 'Francais'],
                ['code' => 'FRAN']
            );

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

            $enseignant = Enseignant::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $enseignantUser->id],
                [
                    'etablissement_id' => $etablissement->id,
                    'nom' => 'KONE',
                    'prenoms' => 'Mamadou',
                    'sexe' => 'M',
                    'specialite' => 'Mathematiques',
                    'telephone' => '+225 05 00 00 00 01',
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

            // 8. Parent d'eleve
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

            $parent = ParentEleve::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $parentUser->id],
                [
                    'etablissement_id' => $etablissement->id,
                    'nom' => 'KOUASSI',
                    'prenoms' => 'Christine',
                    'telephone' => '+225 01 00 00 00 01',
                    'email' => 'parent.demo@scolaris.test',
                    'profession' => 'Comptable',
                    'adresse' => 'Cocody, Abidjan',
                ]
            );

            // 9. Eleves et Inscriptions
            $eleve1 = Eleve::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'matricule' => 'MAT-2026-00001'],
                [
                    'nom' => 'KOUASSI',
                    'prenoms' => 'Aya Grace',
                    'sexe' => 'F',
                    'date_naissance' => '2014-04-12',
                    'lieu_naissance' => 'Abidjan',
                    'adresse' => 'Cocody, Abidjan',
                ]
            );

            $eleve2 = Eleve::withoutGlobalScopes()->firstOrCreate(
                ['etablissement_id' => $etablissement->id, 'matricule' => 'MAT-2026-00002'],
                [
                    'nom' => 'TRAORE',
                    'prenoms' => 'Moussa',
                    'sexe' => 'M',
                    'date_naissance' => '2014-07-25',
                    'lieu_naissance' => 'Bouake',
                    'adresse' => 'Yopougon, Abidjan',
                ]
            );

            // Lier parent et eleve
            $eleve1->parents()->syncWithoutDetaching([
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

            // 10. Frais & Echeances Demo
            Frais::withoutGlobalScopes()->firstOrCreate(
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

            // 11. Evaluation et Notes Demo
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
                    'statut' => StatutEvaluation::BROUILLON->value,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                [
                    'evaluation_id' => $eval1->id,
                    'eleve_id' => $eleve1->id,
                ],
                [
                    'valeur' => 16.5,
                    'absent' => false,
                    'observation' => 'Tres bonne assimilation',
                    'saisi_par' => $enseignantUser->id,
                ]
            );

            Note::withoutGlobalScopes()->firstOrCreate(
                [
                    'evaluation_id' => $eval1->id,
                    'eleve_id' => $eleve2->id,
                ],
                [
                    'valeur' => 13.0,
                    'absent' => false,
                    'observation' => 'Travail satisfaisant',
                    'saisi_par' => $enseignantUser->id,
                ]
            );
        });

        $this->command?->info("DemoSeeder execute avec succes : comptes crees pour admin, directeur, enseignant et parent.");
    }
}
