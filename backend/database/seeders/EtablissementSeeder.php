<?php

namespace Database\Seeders;

use App\Enums\LienParente;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\User;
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

        foreach ($classesData as $classeData) {
            Classe::withoutGlobalScopes()->firstOrCreate(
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
                'matricule' => 'DEMO-2026-0001',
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
                'matricule' => 'DEMO-2026-0002',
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
    }
}
