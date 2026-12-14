<?php

namespace App\Services;

use App\Models\Matiere;
use App\Models\Niveau;
use Illuminate\Support\Facades\DB;

/**
 * Référentiel officiel des coefficients de l'enseignement secondaire général au Bénin.
 * Source : Arrêté n°029/089/MESTFP du 6 mai 2024 (articles 43, annexe 2 et annexe 3).
 * Modèle : niveau + série + matière -> coefficient.
 */
class GrilleCoefficientsBeninService
{
    public const SERIES_SECOND_CYCLE = ['A1', 'A2', 'B', 'C', 'D'];

    /**
     * Catalogue officiel des matières (code => libellé).
     * Note : En 4ème et 3ème, le Français est scindé en deux composantes officielles :
     * « Français — Lecture » (coeff 2) et « Français — Communication écrite » (coeff 2).
     *
     * @return array<string, string>
     */
    public function catalogueMatieres(): array
    {
        return [
            'FR' => 'Français',
            'FR-LEC' => 'Français — Lecture',
            'FR-CE' => 'Français — Communication écrite',
            'ANG' => 'Anglais',
            'LV1' => 'Langue Vivante 1 (LV1)',
            'LV2' => 'Langue Vivante 2 (LV2)',
            'LV2-EA' => 'Espagnol / Allemand',
            'HG' => 'Histoire-Géographie',
            'PHILO' => 'Philosophie',
            'ECO' => 'Économie',
            'MATH' => 'Mathématiques',
            'PCT' => 'PCT',
            'SVT' => 'SVT',
            'TECH' => 'Technologie / Économie familiale',
            'EPS' => 'EPS',
        ];
    }

    /**
     * Niveaux officiels du secondaire général au Bénin.
     *
     * @return list<array{libelle: string, ordre: int, cycle: int}>
     */
    public function catalogueNiveaux(): array
    {
        return [
            ['libelle' => '6ème', 'ordre' => 1, 'cycle' => 1],
            ['libelle' => '5ème', 'ordre' => 2, 'cycle' => 1],
            ['libelle' => '4ème', 'ordre' => 3, 'cycle' => 1],
            ['libelle' => '3ème', 'ordre' => 4, 'cycle' => 1],
            ['libelle' => '2nde', 'ordre' => 5, 'cycle' => 2],
            ['libelle' => '1ère', 'ordre' => 6, 'cycle' => 2],
            ['libelle' => 'Terminale', 'ordre' => 7, 'cycle' => 2],
        ];
    }

    /**
     * Grille complète des coefficients par (niveau, série) => [code_matiere => coefficient].
     * La clé de série '' (chaîne vide) représente le 1er cycle (sans série, `serie = null` en base).
     *
     * @return array<string, array<string, array<string, int>>>
     */
    public function grilleOfficielle(): array
    {
        // Article 43 : en 6ème et 5ème, toutes les disciplines ont le coefficient 1.
        $sixiemeCinquieme = [
            'FR' => 1,
            'ANG' => 1,
            'HG' => 1,
            'MATH' => 1,
            'PCT' => 1,
            'SVT' => 1,
            'TECH' => 1,
            'EPS' => 1,
        ];

        // 4ème et 3ème : Total = 18 (Français scindé en Lecture 2 + Communication écrite 2)
        $quatriemeTroisieme = [
            'MATH' => 3,
            'PCT' => 2,
            'SVT' => 2,
            'FR-LEC' => 2,
            'FR-CE' => 2,
            'ANG' => 2,
            'LV2-EA' => 2,
            'HG' => 2,
            'EPS' => 1,
        ];

        return [
            '6ème' => ['' => $sixiemeCinquieme],
            '5ème' => ['' => $sixiemeCinquieme],
            '4ème' => ['' => $quatriemeTroisieme],
            '3ème' => ['' => $quatriemeTroisieme],

            // Annexe 2, tableau 2 : Seconde (A1, A2, B, C, D)
            '2nde' => [
                'A1' => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'A2' => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'B'  => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'ECO' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'C'  => ['FR' => 1, 'ANG' => 2, 'PHILO' => 2, 'HG' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 3, 'EPS' => 1],
                'D'  => ['FR' => 1, 'ANG' => 2, 'PHILO' => 2, 'HG' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 3, 'EPS' => 1],
            ],

            // Annexe 2 : Première (A1, A2, B, C, D)
            '1ère' => [
                'A1' => ['FR' => 5, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 4, 'HG' => 3, 'MATH' => 2, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'A2' => ['FR' => 4, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 3, 'HG' => 5, 'MATH' => 2, 'SVT' => 1, 'EPS' => 1],
                'B'  => ['FR' => 4, 'LV1' => 3, 'LV2' => 1, 'PHILO' => 3, 'HG' => 4, 'ECO' => 4, 'MATH' => 2, 'SVT' => 1, 'EPS' => 1],
                'C'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 6, 'PCT' => 5, 'SVT' => 2, 'EPS' => 1],
                'D'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 4, 'PCT' => 4, 'SVT' => 5, 'EPS' => 1],
            ],

            // Annexe 2 : Terminale (A1, A2, B, C, D)
            'Terminale' => [
                'A1' => ['FR' => 5, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 4, 'HG' => 3, 'MATH' => 2, 'PCT' => 1, 'SVT' => 2, 'EPS' => 1],
                'A2' => ['FR' => 4, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 3, 'HG' => 5, 'MATH' => 2, 'PCT' => 1, 'SVT' => 2, 'EPS' => 1],
                'B'  => ['FR' => 4, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 3, 'HG' => 4, 'ECO' => 4, 'MATH' => 2, 'SVT' => 2, 'EPS' => 1],
                'C'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 6, 'PCT' => 5, 'SVT' => 2, 'EPS' => 1],
                'D'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 4, 'PCT' => 4, 'SVT' => 5, 'EPS' => 1],
            ],
        ];
    }

    /**
     * Applique de manière idempotente la grille officielle béninoise 2024 à un établissement.
     * Crée ou met à jour les niveaux, matières et coefficients (niveau + série + matière).
     *
     * @return array{niveaux_count: int, matieres_count: int, coefficients_count: int}
     */
    public function appliquerPourEtablissement(int $etablissementId): array
    {
        return DB::transaction(function () use ($etablissementId): array {
            $matieresParCode = [];
            foreach ($this->catalogueMatieres() as $code => $libelle) {
                $matiere = Matiere::withoutGlobalScopes()->updateOrCreate(
                    [
                        'etablissement_id' => $etablissementId,
                        'code' => $code,
                    ],
                    [
                        'libelle' => $libelle,
                    ]
                );
                $matieresParCode[$code] = $matiere;
            }

            $niveauxParLibelle = [];
            foreach ($this->catalogueNiveaux() as $nivInfo) {
                $niveau = Niveau::withoutGlobalScopes()->updateOrCreate(
                    [
                        'etablissement_id' => $etablissementId,
                        'libelle' => $nivInfo['libelle'],
                    ],
                    [
                        'ordre' => $nivInfo['ordre'],
                    ]
                );
                $niveauxParLibelle[$nivInfo['libelle']] = $niveau;
            }

            $coefficientsCount = 0;
            $now = now();

            foreach ($this->grilleOfficielle() as $niveauLibelle => $seriesMap) {
                $niveau = $niveauxParLibelle[$niveauLibelle];

                foreach ($seriesMap as $serieKey => $matieresCoeffs) {
                    $serieVal = $serieKey === '' ? null : $serieKey;

                    foreach ($matieresCoeffs as $codeMatiere => $coeff) {
                        $matiere = $matieresParCode[$codeMatiere];

                        $existsQuery = DB::table('matiere_niveau')
                            ->where('niveau_id', $niveau->id)
                            ->where('matiere_id', $matiere->id);

                        if ($serieVal === null) {
                            $existsQuery->whereNull('serie');
                        } else {
                            $existsQuery->where('serie', $serieVal);
                        }

                        if ($existsQuery->exists()) {
                            $existsQuery->update([
                                'coefficient' => $coeff,
                                'updated_at' => $now,
                            ]);
                        } else {
                            DB::table('matiere_niveau')->insert([
                                'niveau_id' => $niveau->id,
                                'matiere_id' => $matiere->id,
                                'serie' => $serieVal,
                                'coefficient' => $coeff,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }

                        $coefficientsCount++;
                    }
                }
            }

            return [
                'niveaux_count' => count($niveauxParLibelle),
                'matieres_count' => count($matieresParCode),
                'coefficients_count' => $coefficientsCount,
            ];
        });
    }
}
