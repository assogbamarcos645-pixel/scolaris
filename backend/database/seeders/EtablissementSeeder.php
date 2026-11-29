<?php

namespace Database\Seeders;

use App\Enums\LienParente;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use App\Services\InscriptionService;
use Illuminate\Database\Seeder;
use RuntimeException;

class EtablissementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('DIRECTEUR_PASSWORD');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'La variable d\'environnement DIRECTEUR_PASSWORD est absente ou vide dans le fichier .env. Veuillez définir un mot de passe directeur avant de lancer le seeder.'
            );
        }

        $enseignantPassword = env('ENSEIGNANT_PASSWORD', $password);

        $etablissement = Etablissement::firstOrCreate(
            ['code' => 'CEG-DEMO'],
            [
                'nom' => 'CEG Démo',
                'type' => TypeEtablissement::CEG,
                'adresse' => 'Cotonou, Bénin',
                'telephone' => '+229 01 00 00 00 00',
                'email' => 'contact@ceg-demo.scolaris.test',
                'actif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'directeur@ceg-demo.scolaris.test'],
            [
                'name' => 'Directeur CEG Démo',
                'password' => $password,
                'role' => Role::DIRECTEUR,
                'actif' => true,
                'etablissement_id' => $etablissement->id,
            ]
        );

        $annee = AnneeScolaire::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'libelle' => '2026-2027',
            ],
            [
                'date_debut' => '2026-09-14',
                'date_fin' => '2027-06-30',
                'regime' => RegimePeriode::SEMESTRIEL,
                'est_courante' => true,
            ]
        );

        $annee->activer();
        $annee->genererPeriodesParDefaut();

        // Niveaux 6e à 3e
        $niveauxData = [
            ['libelle' => '6e', 'ordre' => 1],
            ['libelle' => '5e', 'ordre' => 2],
            ['libelle' => '4e', 'ordre' => 3],
            ['libelle' => '3e', 'ordre' => 4],
        ];

        $niveaux = [];
        foreach ($niveauxData as $niveauData) {
            $niveaux[$niveauData['libelle']] = Niveau::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => $niveauData['libelle'],
                ],
                [
                    'ordre' => $niveauData['ordre'],
                ]
            );
        }

        // Classes pour l'année 2026-2027
        $classesData = [
            ['libelle' => '6e A', 'niveau' => '6e', 'effectif_max' => 50],
            ['libelle' => '6e B', 'niveau' => '6e', 'effectif_max' => 50],
            ['libelle' => '5e A', 'niveau' => '5e', 'effectif_max' => 50],
            ['libelle' => '4e A', 'niveau' => '4e', 'effectif_max' => 45],
            ['libelle' => '3e A', 'niveau' => '3e', 'effectif_max' => 45],
        ];

        $classes = [];
        foreach ($classesData as $classeData) {
            $classes[$classeData['libelle']] = Classe::withoutGlobalScopes()->firstOrCreate(
                [
                    'annee_scolaire_id' => $annee->id,
                    'libelle' => $classeData['libelle'],
                ],
                [
                    'etablissement_id' => $etablissement->id,
                    'niveau_id' => $niveaux[$classeData['niveau']]->id,
                    'effectif_max' => $classeData['effectif_max'],
                ]
            );
        }

        // Matières usuelles avec coefficients par niveau (6e/5e vs 4e/3e)
        $matieresData = [
            ['libelle' => 'Mathématiques', 'code' => 'MATH', 'coeffs' => ['6e' => 3, '5e' => 3, '4e' => 4, '3e' => 4]],
            ['libelle' => 'Français', 'code' => 'FR', 'coeffs' => ['6e' => 3, '5e' => 3, '4e' => 4, '3e' => 4]],
            ['libelle' => 'Anglais', 'code' => 'ANG', 'coeffs' => ['6e' => 2, '5e' => 2, '4e' => 2, '3e' => 2]],
            ['libelle' => 'SVT', 'code' => 'SVT', 'coeffs' => ['6e' => 2, '5e' => 2, '4e' => 2, '3e' => 2]],
            ['libelle' => 'Physique-Chimie et Technologie', 'code' => 'PCT', 'coeffs' => ['6e' => 2, '5e' => 2, '4e' => 3, '3e' => 3]],
            ['libelle' => 'Histoire-Géographie', 'code' => 'HG', 'coeffs' => ['6e' => 2, '5e' => 2, '4e' => 2, '3e' => 2]],
            ['libelle' => 'Éducation Physique et Sportive', 'code' => 'EPS', 'coeffs' => ['6e' => 1, '5e' => 1, '4e' => 1, '3e' => 1]],
        ];

        $matieres = [];
        $syncByNiveau = ['6e' => [], '5e' => [], '4e' => [], '3e' => []];

        foreach ($matieresData as $matiereData) {
            $matiere = Matiere::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'libelle' => $matiereData['libelle'],
                ],
                [
                    'code' => $matiereData['code'],
                ]
            );

            $matieres[$matiereData['code']] = $matiere;

            foreach ($matiereData['coeffs'] as $niveauLibelle => $coeff) {
                $syncByNiveau[$niveauLibelle][$matiere->id] = ['coefficient' => $coeff];
            }
        }

        foreach ($syncByNiveau as $niveauLibelle => $pivotData) {
            $niveaux[$niveauLibelle]->matieres()->syncWithoutDetaching($pivotData);
        }

        // Élèves et parents fictifs pour « CEG Démo »
        $parent1 = ParentEleve::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'telephone' => '+229 01 97 11 22 33',
            ],
            [
                'nom' => 'HOUNGBÉDJI',
                'prenoms' => 'Koffi Mensah',
                'email' => 'koffi.houngbedji@demo.scolaris.test',
                'profession' => 'Enseignant universitaire',
                'adresse' => 'Quartier Zogbo, Cotonou',
            ]
        );

        $parent2 = ParentEleve::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'telephone' => '+229 01 96 44 55 66',
            ],
            [
                'nom' => 'DOSSOU',
                'prenoms' => 'Afiavi Clarisse',
                'email' => 'clarisse.dossou@demo.scolaris.test',
                'profession' => 'Commerçante',
                'adresse' => 'Akpakpa, Cotonou',
            ]
        );

        $eleve1 = Eleve::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'nom' => 'HOUNGBÉDJI',
                'prenoms' => 'Sèna Romaric',
            ],
            [
                'matricule' => null,
                'sexe' => Sexe::MASCULIN,
                'date_naissance' => '2014-04-12',
                'lieu_naissance' => 'Cotonou',
                'adresse' => 'Quartier Zogbo, Cotonou',
            ]
        );

        $eleve2 = Eleve::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'nom' => 'DOSSOU',
                'prenoms' => 'Yèmissi Fifamè',
            ],
            [
                'matricule' => null,
                'sexe' => Sexe::FEMININ,
                'date_naissance' => '2013-08-25',
                'lieu_naissance' => 'Porto-Novo',
                'adresse' => 'Akpakpa, Cotonou',
            ]
        );

        $eleve1->parents()->syncWithoutDetaching([
            $parent1->id => [
                'lien' => LienParente::PERE->value,
                'est_contact_principal' => true,
            ],
        ]);

        $eleve2->parents()->syncWithoutDetaching([
            $parent2->id => [
                'lien' => LienParente::MERE->value,
                'est_contact_principal' => true,
            ],
        ]);

        // Inscription des élèves fictifs dans les classes de l'année courante (matricules générés par le service)
        /** @var InscriptionService $inscriptionService */
        $inscriptionService = app(InscriptionService::class);

        $dejaInscrit1 = Inscription::withoutGlobalScopes()
            ->where('eleve_id', $eleve1->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->exists();

        if (! $dejaInscrit1) {
            if ($eleve1->matricule === 'DEMO-2026-0001') {
                $eleve1->update(['matricule' => null]);
            }
            $inscriptionService->inscrire($eleve1, $classes['6e A'], $annee, [
                'type' => TypeInscription::NOUVELLE,
                'date_inscription' => '2026-09-10',
            ]);
        }

        $dejaInscrit2 = Inscription::withoutGlobalScopes()
            ->where('eleve_id', $eleve2->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->exists();

        if (! $dejaInscrit2) {
            if ($eleve2->matricule === 'DEMO-2026-0002') {
                $eleve2->update(['matricule' => null]);
            }
            $inscriptionService->inscrire($eleve2, $classes['5e A'], $annee, [
                'type' => TypeInscription::NOUVELLE,
                'date_inscription' => '2026-09-10',
            ]);
        }

        // 3 enseignants fictifs pour « CEG Démo » (dont 1 avec compte User)
        $enseignantUser = User::firstOrCreate(
            ['email' => 'enseignant@ceg-demo.scolaris.test'],
            [
                'name' => 'Comlan Serge AKPLOGAN',
                'password' => $enseignantPassword,
                'role' => Role::ENSEIGNANT,
                'actif' => true,
                'etablissement_id' => $etablissement->id,
            ]
        );

        $enseignant1 = Enseignant::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'email' => 'enseignant@ceg-demo.scolaris.test',
            ],
            [
                'user_id' => $enseignantUser->id,
                'nom' => 'AKPLOGAN',
                'prenoms' => 'Comlan Serge',
                'sexe' => Sexe::MASCULIN,
                'telephone' => '+229 01 95 10 20 30',
                'specialite' => 'Mathématiques',
                'date_embauche' => '2020-10-01',
                'actif' => true,
            ]
        );

        $enseignant2 = Enseignant::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'email' => 'nadine.soglo@ceg-demo.scolaris.test',
            ],
            [
                'nom' => 'SOGLO',
                'prenoms' => 'Nadine Ablawa',
                'sexe' => Sexe::FEMININ,
                'telephone' => '+229 01 95 40 50 60',
                'specialite' => 'Français',
                'date_embauche' => '2021-09-15',
                'actif' => true,
            ]
        );

        $enseignant3 = Enseignant::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'email' => 'ulrich.gnacadja@ceg-demo.scolaris.test',
            ],
            [
                'nom' => 'GNACADJA',
                'prenoms' => 'Ulrich Codjo',
                'sexe' => Sexe::MASCULIN,
                'telephone' => '+229 01 95 70 80 90',
                'specialite' => 'SVT',
                'date_embauche' => '2022-09-19',
                'actif' => true,
            ]
        );

        // Affectations sur l'année courante 2026-2027
        Affectation::withoutGlobalScopes()->firstOrCreate(
            [
                'annee_scolaire_id' => $annee->id,
                'classe_id' => $classes['6e A']->id,
                'matiere_id' => $matieres['MATH']->id,
            ],
            [
                'etablissement_id' => $etablissement->id,
                'enseignant_id' => $enseignant1->id,
            ]
        );

        Affectation::withoutGlobalScopes()->firstOrCreate(
            [
                'annee_scolaire_id' => $annee->id,
                'classe_id' => $classes['6e A']->id,
                'matiere_id' => $matieres['FR']->id,
            ],
            [
                'etablissement_id' => $etablissement->id,
                'enseignant_id' => $enseignant2->id,
            ]
        );

        Affectation::withoutGlobalScopes()->firstOrCreate(
            [
                'annee_scolaire_id' => $annee->id,
                'classe_id' => $classes['5e A']->id,
                'matiere_id' => $matieres['SVT']->id,
            ],
            [
                'etablissement_id' => $etablissement->id,
                'enseignant_id' => $enseignant3->id,
            ]
        );

        // Professeur principal de la 6e A : M. AKPLOGAN
        $classes['6e A']->update([
            'professeur_principal_id' => $enseignant1->id,
        ]);

        // Évaluations de démonstration pour le Semestre 1 en 6e A (Mathématiques)
        $semestre1 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->where('numero', 1)
            ->first();

        if ($semestre1) {
            Evaluation::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $annee->id,
                    'periode_id' => $semestre1->id,
                    'classe_id' => $classes['6e A']->id,
                    'matiere_id' => $matieres['MATH']->id,
                    'titre' => 'Interrogation écrite n°1',
                ],
                [
                    'enseignant_id' => $enseignant1->id,
                    'type' => TypeEvaluation::INTERROGATION,
                    'date_evaluation' => '2026-10-12',
                    'bareme' => 20.00,
                    'statut' => StatutEvaluation::BROUILLON,
                ]
            );

            Evaluation::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etablissement->id,
                    'annee_scolaire_id' => $annee->id,
                    'periode_id' => $semestre1->id,
                    'classe_id' => $classes['6e A']->id,
                    'matiere_id' => $matieres['MATH']->id,
                    'titre' => 'Devoir surveillé n°1',
                ],
                [
                    'enseignant_id' => $enseignant1->id,
                    'type' => TypeEvaluation::DEVOIR,
                    'date_evaluation' => '2026-11-09',
                    'bareme' => 20.00,
                    'statut' => StatutEvaluation::BROUILLON,
                ]
            );
        }
    }
}
