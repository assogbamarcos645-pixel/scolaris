<?php

namespace App\Services;

use App\Models\Matiere;
use App\Models\Niveau;
use Illuminate\Support\Facades\DB;

/**
 * Référentiel officiel des coefficients du secondaire général et technique au Bénin (MESTFP / DOB).
 * - Enseignement Secondaire Général (Arrêté n°029/089/MESTFP du 6 mai 2024) : 6ème à Terminale, séries A1, A2, B, C, D.
 * - Lycées Techniques (Industriels & Tertiaires) : séries E, F1, F2, F3, F4, EA, G1, G2, G3.
 * Modèle : niveau + série + matière -> coefficient.
 */
class GrilleCoefficientsBeninService
{
    public const SERIES_GENERAL = ['A1', 'A2', 'B', 'C', 'D'];

    public const SERIES_TECHNIQUE_INDUSTRIEL = ['E', 'F1', 'F2', 'F3', 'F4', 'EA'];

    public const SERIES_TECHNIQUE_TERTIAIRE = ['G1', 'G2', 'G3'];

    public const SERIES_SECOND_CYCLE = [
        'A1', 'A2', 'B', 'C', 'D',
        'E', 'F1', 'F2', 'F3', 'F4', 'EA',
        'G1', 'G2', 'G3',
    ];

    /**
     * Métadonnées lisibles des 14 séries officielles du Bénin.
     *
     * @return list<array{code: string, libelle: string, filiere: string}>
     */
    public function catalogueSeries(): array
    {
        return [
            ['code' => 'A1', 'libelle' => 'A1 — Lettres & Langues', 'filiere' => 'general'],
            ['code' => 'A2', 'libelle' => 'A2 — Lettres & Sciences Humaines', 'filiere' => 'general'],
            ['code' => 'B', 'libelle' => 'B — Lettres & Sciences Économiques', 'filiere' => 'general'],
            ['code' => 'C', 'libelle' => 'C — Mathématiques & Sciences Physiques', 'filiere' => 'general'],
            ['code' => 'D', 'libelle' => 'D — Mathématiques & SVT', 'filiere' => 'general'],
            ['code' => 'E', 'libelle' => 'E — Mathématiques & Techniques', 'filiere' => 'technique_industriel'],
            ['code' => 'F1', 'libelle' => 'F1 — Construction Mécanique', 'filiere' => 'technique_industriel'],
            ['code' => 'F2', 'libelle' => 'F2 — Électronique', 'filiere' => 'technique_industriel'],
            ['code' => 'F3', 'libelle' => 'F3 — Électrotechnique', 'filiere' => 'technique_industriel'],
            ['code' => 'F4', 'libelle' => 'F4 — Génie Civil (BTP)', 'filiere' => 'technique_industriel'],
            ['code' => 'EA', 'libelle' => 'EA — Eau et Assainissement', 'filiere' => 'technique_industriel'],
            ['code' => 'G1', 'libelle' => 'G1 — Techniques Administratives & Bureautique', 'filiere' => 'technique_tertiaire'],
            ['code' => 'G2', 'libelle' => 'G2 — Techniques Quantitatives de Gestion (Comptabilité)', 'filiere' => 'technique_tertiaire'],
            ['code' => 'G3', 'libelle' => 'G3 — Techniques Commerciales & Marketing', 'filiere' => 'technique_tertiaire'],
        ];
    }

    /**
     * Catalogue exhaustif des matières dispensées sur l'ensemble du territoire béninois
     * (Collèges, Lycées Généraux, Lycées Techniques Industriels, Tertiaires, Agricoles et Professionnels).
     * En 4ème et 3ème, le Français est scindé en deux composantes officielles :
     * « Français — Lecture » (coeff 2) et « Français — Communication écrite » (coeff 2).
     *
     * @return array<string, string>
     */
    public function catalogueMatieres(): array
    {
        return [
            // 1. Lettres, Langues & Sciences Humaines
            'FR' => 'Français',
            'FR-LEC' => 'Français — Lecture',
            'FR-CE' => 'Français — Communication écrite',
            'ANG' => 'Anglais',
            'ESP' => 'Espagnol',
            'ALL' => 'Allemand',
            'LV1' => 'Langue Vivante 1 (LV1)',
            'LV2' => 'Langue Vivante 2 (LV2)',
            'LV2-EA' => 'Espagnol / Allemand',
            'ARABE' => 'Arabe',
            'CHIN' => 'Chinois (Mandarin)',
            'LANG-NAT' => 'Langues Nationales (Fon, Yoruba, Bariba, Dendi, Goun, Adja)',
            'HG' => 'Histoire-Géographie',
            'PHILO' => 'Philosophie',
            'ECM' => 'Éducation Civique et Morale',
            'COND' => 'Conduite',

            // 2. Sciences, Mathématiques, Numérique, Arts, Culture & Sport
            'MATH' => 'Mathématiques',
            'PCT' => 'Physique, Chimie et Technologie (PCT)',
            'SVT' => 'Sciences de la Vie et de la Terre (SVT)',
            'INFO' => 'Informatique / TIC',
            'TECH' => 'Technologie / Économie Familiale et Sociale (EFS)',
            'EPS' => 'Éducation Physique et Sportive (EPS)',
            'MUS' => 'Musique / Éducation Musicale',
            'ART' => 'Dessin / Arts Plastiques',
            'THEATRE' => 'Arts Dramatiques & Théâtre',
            'DANSE' => 'Danse & Expressions Culturelles',
            'ENTREPR' => 'Entrepreneuriat & Éducation Financière',
            'HYG-ENV' => 'Éducation à la Santé, Hygiène & Environnement',
            'ED-REL' => 'Éducation Religieuse & Morale (Établissements confessionnels)',

            // 3. Économie, Gestion, Droit & Séries Tertiaires (B, G1, G2, G3)
            'ECO' => 'Économie',
            'ECO-GEN' => 'Économie Générale',
            'ECO-ENT' => 'Économie d\'Entreprise & Organisation',
            'COMPTA' => 'Comptabilité Générale & Analytique',
            'GEST-FIN' => 'Gestion Financière & Fiscalité',
            'DROIT' => 'Droit & Législation',
            'TECH-ADM' => 'Techniques Administratives & Bureautique',
            'SECR' => 'Secrétariat & Communication Professionnelle',
            'TECH-COM' => 'Techniques Commerciales & Marketing',
            'MATH-APP' => 'Mathématiques Appliquées / Financières & Statistiques',

            // 4. Lycées Techniques Industriels (E, F1, F2, F3, F4, EA)
            'CONST-MEC' => 'Construction Mécanique & Dessin Technique',
            'TECH-FAB' => 'Technologie & Fabrication Mécanique',
            'MECA-AUTO' => 'Mécanique Automobile & Motorisation',
            'ELEC-N' => 'Électronique & Systèmes Numériques',
            'ELEC-T' => 'Électrotechnique & Schémas Électriques',
            'ENERG-REN' => 'Énergies Renouvelables, Froid & Climatisation',
            'GC-BTP' => 'Génie Civil, Dessin & Calcul de Structures (BTP)',
            'TOPO' => 'Topographie & Métrologie',
            'MENUIS' => 'Menuiserie, Bois & Ébénisterie',
            'HYD-EA' => 'Hydraulique, Eau & Assainissement',
            'TP-SPEC' => 'Travaux Pratiques de Spécialité & Atelier',

            // 5. Lycées Techniques Agricoles (LTA) & Métiers de Services
            'AGRO' => 'Agronomie & Production Végétale',
            'ZOOTECH' => 'Zootechnie & Production Animale',
            'HALIEUT' => 'Pêche & Aquaculture (Halieutique)',
            'FOREST' => 'Foresterie & Gestion de l\'Environnement',
            'NUTR-ALIM' => 'Nutrition, Transformation Agroalimentaire & Hygiène',
            'HOT-REST' => 'Hôtellerie, Restauration & Tourisme',
            'COUT-MOD' => 'Couture, Mode & Textile',
        ];
    }

    /**
     * Niveaux officiels du secondaire (collèges et lycées) au Bénin.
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
     * La clé de série '' représente le 1er cycle (sans série, `serie = null` en base).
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

            // SECONDE — ESG (A1, A2, B, C, D) + Lycées Techniques (E, F1..F4, EA, G1..G3)
            '2nde' => [
                'A1' => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'A2' => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'B'  => ['FR' => 2, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 2, 'HG' => 2, 'ECO' => 2, 'MATH' => 1, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'C'  => ['FR' => 1, 'ANG' => 2, 'PHILO' => 2, 'HG' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 3, 'EPS' => 1],
                'D'  => ['FR' => 1, 'ANG' => 2, 'PHILO' => 2, 'HG' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 3, 'EPS' => 1],
                // Lycées Techniques Industriels
                'E'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 4, 'PCT' => 3, 'CONST-MEC' => 3, 'TECH-FAB' => 2, 'EPS' => 1],
                'F1' => ['FR' => 2, 'ANG' => 2, 'MATH' => 3, 'PCT' => 3, 'CONST-MEC' => 4, 'TECH-FAB' => 3, 'TP-SPEC' => 3, 'EPS' => 1],
                'F2' => ['FR' => 2, 'ANG' => 2, 'MATH' => 3, 'PCT' => 3, 'ELEC-N' => 4, 'TP-SPEC' => 3, 'EPS' => 1],
                'F3' => ['FR' => 2, 'ANG' => 2, 'MATH' => 3, 'PCT' => 3, 'ELEC-T' => 4, 'TP-SPEC' => 3, 'EPS' => 1],
                'F4' => ['FR' => 2, 'ANG' => 2, 'MATH' => 3, 'PCT' => 3, 'GC-BTP' => 4, 'TP-SPEC' => 3, 'EPS' => 1],
                'EA' => ['FR' => 2, 'ANG' => 2, 'MATH' => 3, 'PCT' => 3, 'SVT' => 2, 'HYD-EA' => 4, 'TP-SPEC' => 3, 'EPS' => 1],
                // Lycées Techniques Tertiaires
                'G1' => ['FR' => 3, 'ANG' => 2, 'ECO' => 2, 'DROIT' => 2, 'TECH-ADM' => 4, 'INFO' => 2, 'MATH-APP' => 1, 'EPS' => 1],
                'G2' => ['FR' => 2, 'ANG' => 2, 'ECO' => 2, 'DROIT' => 2, 'COMPTA' => 4, 'MATH-APP' => 3, 'INFO' => 2, 'EPS' => 1],
                'G3' => ['FR' => 2, 'ANG' => 2, 'ECO' => 3, 'DROIT' => 2, 'TECH-COM' => 4, 'MATH-APP' => 2, 'INFO' => 2, 'EPS' => 1],
            ],

            // PREMIÈRE — ESG (A1, A2, B, C, D) + Lycées Techniques (E, F1..F4, EA, G1..G3)
            '1ère' => [
                'A1' => ['FR' => 5, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 4, 'HG' => 3, 'MATH' => 2, 'PCT' => 1, 'SVT' => 1, 'EPS' => 1],
                'A2' => ['FR' => 4, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 3, 'HG' => 5, 'MATH' => 2, 'SVT' => 1, 'EPS' => 1],
                'B'  => ['FR' => 4, 'LV1' => 3, 'LV2' => 1, 'PHILO' => 3, 'HG' => 4, 'ECO' => 4, 'MATH' => 2, 'SVT' => 1, 'EPS' => 1],
                'C'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 6, 'PCT' => 5, 'SVT' => 2, 'EPS' => 1],
                'D'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 4, 'PCT' => 4, 'SVT' => 5, 'EPS' => 1],
                // Lycées Techniques Industriels
                'E'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 5, 'PCT' => 4, 'CONST-MEC' => 4, 'TECH-FAB' => 3, 'EPS' => 1],
                'F1' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'CONST-MEC' => 5, 'TECH-FAB' => 4, 'TP-SPEC' => 4, 'EPS' => 1],
                'F2' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'ELEC-N' => 5, 'TP-SPEC' => 4, 'EPS' => 1],
                'F3' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'ELEC-T' => 5, 'TP-SPEC' => 4, 'EPS' => 1],
                'F4' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'GC-BTP' => 5, 'TP-SPEC' => 4, 'EPS' => 1],
                'EA' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 2, 'HYD-EA' => 5, 'TP-SPEC' => 4, 'EPS' => 1],
                // Lycées Techniques Tertiaires
                'G1' => ['FR' => 3, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 2, 'ECO-ENT' => 2, 'DROIT' => 2, 'TECH-ADM' => 5, 'INFO' => 3, 'EPS' => 1],
                'G2' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 2, 'ECO-ENT' => 2, 'DROIT' => 2, 'COMPTA' => 5, 'MATH-APP' => 3, 'INFO' => 2, 'EPS' => 1],
                'G3' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 3, 'ECO-ENT' => 3, 'DROIT' => 2, 'TECH-COM' => 5, 'MATH-APP' => 2, 'INFO' => 2, 'EPS' => 1],
            ],

            // TERMINALE — ESG (A1, A2, B, C, D) + Lycées Techniques (E, F1..F4, EA, G1..G3)
            'Terminale' => [
                'A1' => ['FR' => 5, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 4, 'HG' => 3, 'MATH' => 2, 'PCT' => 1, 'SVT' => 2, 'EPS' => 1],
                'A2' => ['FR' => 4, 'LV1' => 3, 'LV2' => 2, 'PHILO' => 3, 'HG' => 5, 'MATH' => 2, 'PCT' => 1, 'SVT' => 2, 'EPS' => 1],
                'B'  => ['FR' => 4, 'LV1' => 2, 'LV2' => 2, 'PHILO' => 3, 'HG' => 4, 'ECO' => 4, 'MATH' => 2, 'SVT' => 2, 'EPS' => 1],
                'C'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 6, 'PCT' => 5, 'SVT' => 2, 'EPS' => 1],
                'D'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 2, 'HG' => 2, 'MATH' => 4, 'PCT' => 4, 'SVT' => 5, 'EPS' => 1],
                // Lycées Techniques Industriels
                'E'  => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 5, 'PCT' => 4, 'CONST-MEC' => 4, 'TECH-FAB' => 3, 'EPS' => 1],
                'F1' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'CONST-MEC' => 5, 'TECH-FAB' => 4, 'TP-SPEC' => 5, 'EPS' => 1],
                'F2' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'ELEC-N' => 5, 'TP-SPEC' => 5, 'EPS' => 1],
                'F3' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'ELEC-T' => 5, 'TP-SPEC' => 5, 'EPS' => 1],
                'F4' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'GC-BTP' => 5, 'TP-SPEC' => 5, 'EPS' => 1],
                'EA' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'MATH' => 3, 'PCT' => 3, 'SVT' => 2, 'HYD-EA' => 5, 'TP-SPEC' => 5, 'EPS' => 1],
                // Lycées Techniques Tertiaires
                'G1' => ['FR' => 3, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 2, 'ECO-ENT' => 2, 'DROIT' => 2, 'TECH-ADM' => 6, 'INFO' => 3, 'EPS' => 1],
                'G2' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 2, 'ECO-ENT' => 2, 'DROIT' => 2, 'COMPTA' => 6, 'MATH-APP' => 3, 'INFO' => 2, 'EPS' => 1],
                'G3' => ['FR' => 2, 'ANG' => 2, 'PHILO' => 1, 'ECO' => 3, 'ECO-ENT' => 3, 'DROIT' => 2, 'TECH-COM' => 6, 'MATH-APP' => 2, 'INFO' => 2, 'EPS' => 1],
            ],
        ];
    }

    /**
     * Applique de manière idempotente la grille officielle béninoise 2024 (ESG + Lycées Techniques) à un établissement.
     *
     * @return array{niveaux_count: int, matieres_count: int, series_count: int, coefficients_count: int}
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
                'series_count' => count(self::SERIES_SECOND_CYCLE),
                'coefficients_count' => $coefficientsCount,
            ];
        });
    }
}
