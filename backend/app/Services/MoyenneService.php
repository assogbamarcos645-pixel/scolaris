<?php

namespace App\Services;

use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEvaluation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Periode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MoyenneService
{
    /**
     * Calcule la moyenne simple des interrogations PUBLIEES d'un élève pour une matière et une période.
     * Les absences (absent = true ou valeur = null) sont exclues.
     * Les notes sont ramenées sur 20 si le barème est différent.
     * Retourne la moyenne arrondie à 2 décimales, ou null si aucune interrogation notée.
     */
    public function moyenneInterrogations(
        Eleve $eleve,
        Classe $classe,
        Matiere $matiere,
        Periode $periode
    ): ?float {
        $brute = $this->calculerMoyenneInterrogationsBrute($eleve->id, $classe->id, $matiere->id, $periode->id);

        return $brute !== null ? round($brute, 2) : null;
    }

    /**
     * Calcule la moyenne d'une matière pour un élève sur une période :
     * (moyenne des interrogations + devoir 1 + devoir 2) / nombre de composants disponibles.
     * Si un composant est manquant (pas d'interro notée, ou un devoir absent/manquant),
     * il est exclu et le diviseur s'adapte au nombre de composants disponibles.
     * Retourne la moyenne arrondie à 2 décimales, ou null si aucun composant n'est disponible.
     */
    public function moyenneMatiere(
        Eleve $eleve,
        Classe $classe,
        Matiere $matiere,
        Periode $periode
    ): ?float {
        $brute = $this->calculerMoyenneMatiereBrute($eleve->id, $classe->id, $matiere->id, $periode->id);

        return $brute !== null ? round($brute, 2) : null;
    }

    /**
     * Calcule la moyenne générale d'un élève sur une période :
     * somme(moyenne matière brute × coefficient matière niveau) / somme des coefficients des matières ayant une moyenne non nulle.
     * Si l'établissement a conduite_incluse = true, la matière « Conduite » entre dans le calcul avec son coefficient (1 par défaut).
     * Si conduite_incluse = false, la matière « Conduite » est exclue.
     * Retourne la moyenne générale arrondie à 2 décimales, ou null si aucune matière n'a de moyenne.
     */
    public function moyenneGenerale(Eleve $eleve, Periode $periode, ?Classe $classe = null): ?float
    {
        $brute = $this->calculerMoyenneGeneraleBrute($eleve, $periode, $classe);

        return $brute !== null ? round($brute, 2) : null;
    }

    /**
     * Calcule la moyenne annuelle d'un élève sur une année scolaire :
     * somme(moyenne générale de période × coefficient de la période) / somme des coefficients des périodes disponibles.
     * Les coefficients de période sont lus dans la table periodes (S1=1, S2=2 en semestriel ; T1=1, T2=1, T3=1 en trimestriel).
     * Retourne la moyenne annuelle arrondie à 2 décimales, ou null si aucune période n'a de moyenne.
     */
    public function moyenneAnnuelle(Eleve $eleve, AnneeScolaire $anneeScolaire): ?float
    {
        $details = $this->calculerDetailsMoyenneAnnuelle($eleve, $anneeScolaire);

        return $details['moyenne_annuelle'];
    }

    /**
     * Retourne le détail complet de la moyenne annuelle d'un élève (moyennes par période + moyenne annuelle).
     *
     * @return array{
     *   eleve_id: int,
     *   annee_scolaire_id: int,
     *   periodes: list<array{periode_id: int, numero: int, libelle: string, coefficient: float, moyenne_generale: float|null}>,
     *   moyenne_annuelle: float|null
     * }
     */
    public function calculerDetailsMoyenneAnnuelle(Eleve $eleve, AnneeScolaire $anneeScolaire): array
    {
        $inscription = Inscription::withoutGlobalScopes()
            ->with('classe')
            ->where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->first();

        $periodes = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->orderBy('numero')
            ->get();

        $classe = $inscription?->classe;
        $sommePonderee = 0.0;
        $sommeCoefficients = 0.0;
        $periodesDetails = [];

        foreach ($periodes as $periode) {
            $coeffPeriode = (float) $periode->coefficient;
            $moyPeriodeBrute = $classe
                ? $this->calculerMoyenneGeneraleBrute($eleve, $periode, $classe)
                : null;

            $periodesDetails[] = [
                'periode_id' => (int) $periode->id,
                'numero' => (int) $periode->numero,
                'libelle' => $periode->libelle,
                'coefficient' => $coeffPeriode,
                'moyenne_generale' => $moyPeriodeBrute !== null ? round($moyPeriodeBrute, 2) : null,
            ];

            if ($moyPeriodeBrute !== null && $coeffPeriode > 0) {
                $sommePonderee += $moyPeriodeBrute * $coeffPeriode;
                $sommeCoefficients += $coeffPeriode;
            }
        }

        $moyenneAnnuelle = $sommeCoefficients > 0
            ? round($sommePonderee / $sommeCoefficients, 2)
            : null;

        return [
            'eleve_id' => (int) $eleve->id,
            'annee_scolaire_id' => (int) $anneeScolaire->id,
            'periodes' => $periodesDetails,
            'moyenne_annuelle' => $moyenneAnnuelle,
        ];
    }

    /**
     * Calcule le rang d'un élève dans sa classe pour une période donnée.
     * Ex æquo = même rang (classement compétition standard « 1, 2, 2, 4 »),
     * calculé sur la moyenne générale arrondie à 2 décimales.
     * Retourne null si l'élève n'a pas de moyenne générale sur la période.
     */
    public function rang(Eleve $eleve, Classe $classe, Periode $periode): ?int
    {
        $rapportClasse = $this->calculerMoyennesClasse($classe, $periode);

        foreach ($rapportClasse['eleves'] as $ligneEleve) {
            if ((int) $ligneEleve['eleve_id'] === (int) $eleve->id) {
                return $ligneEleve['rang'];
            }
        }

        return null;
    }

    /**
     * Calcule en un nombre constant de requêtes (sans N+1) les moyennes par matière,
     * la moyenne générale, le rang de chaque élève inscrit actif de la classe, ainsi que
     * les statistiques de la classe (effectif, moyenne de classe, plus forte et plus faible moyenne).
     *
     * @return array{
     *   classe_id: int,
     *   periode_id: int,
     *   effectif: int,
     *   statistiques: array{
     *     moyenne_classe: float|null,
     *     plus_forte_moyenne: float|null,
     *     plus_faible_moyenne: float|null
     *   },
     *   eleves: list<array<string, mixed>>
     * }
     */
    public function calculerMoyennesClasse(Classe $classe, Periode $periode): array
    {
        // 1. Une requête pour l'établissement (réglage conduite_incluse)
        $etablissement = Etablissement::withoutGlobalScopes()->find($classe->etablissement_id);
        $conduiteIncluse = (bool) ($etablissement?->conduite_incluse ?? false);

        // 2. Une requête pour tous les élèves inscrits actifs dans la classe
        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get()
            ->sortBy(fn (Inscription $ins): string => ($ins->eleve?->nom ?? '').' '.($ins->eleve?->prenoms ?? ''))
            ->values();

        // 3. Une requête pour les matières du niveau avec leurs coefficients (table matiere_niveau)
        $coefficientsParMatiere = $this->chargerCoefficientsMatieresPourClasse($classe, $conduiteIncluse);

        // 4. Une seule requête pour toutes les évaluations PUBLIEES de la classe et de la période (strictement interrogation et devoir)
        $evaluationsPubliees = Evaluation::withoutGlobalScopes()
            ->with('notes')
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->orderBy('date_evaluation')
            ->orderBy('id')
            ->get();

        $evaluationsParMatiere = $evaluationsPubliees->groupBy('matiere_id');

        $resultatsEleves = [];

        foreach ($inscriptions as $inscription) {
            $eleve = $inscription->eleve;
            if (! $eleve) {
                continue;
            }

            $eleveId = (int) $eleve->id;
            $moyennesMatieres = [];
            $sommePonderee = 0.0;
            $sommeCoefficients = 0.0;

            foreach ($coefficientsParMatiere as $matiereId => $infoMatiere) {
                /** @var Collection<int, Evaluation> $evalsMatiere */
                $evalsMatiere = $evaluationsParMatiere->get($matiereId, collect());

                $composants = $this->extraireComposantsMatiereEnMemoire($evalsMatiere, $eleveId);
                $moyMatiereBrute = $composants['moyenne_matiere_brute'];
                $coeff = $infoMatiere['coefficient'];

                if ($moyMatiereBrute !== null && $coeff > 0) {
                    $sommePonderee += $moyMatiereBrute * $coeff;
                    $sommeCoefficients += $coeff;
                }

                $moyennesMatieres[] = [
                    'matiere_id' => $matiereId,
                    'libelle' => $infoMatiere['libelle'],
                    'code' => $infoMatiere['code'],
                    'coefficient' => $coeff,
                    'moyenne_interrogations' => $composants['moyenne_interros_brute'] !== null
                        ? round($composants['moyenne_interros_brute'], 2)
                        : null,
                    'devoirs' => array_map(
                        static fn (float $d): float => round($d, 2),
                        $composants['devoirs_bruts']
                    ),
                    'moyenne_matiere' => $moyMatiereBrute !== null ? round($moyMatiereBrute, 2) : null,
                ];
            }

            $moyenneGeneraleBrute = $sommeCoefficients > 0
                ? ($sommePonderee / $sommeCoefficients)
                : null;

            $moyenneGeneraleArrondie = $moyenneGeneraleBrute !== null
                ? round($moyenneGeneraleBrute, 2)
                : null;

            $resultatsEleves[] = [
                'eleve_id' => $eleveId,
                'eleve' => [
                    'id' => $eleveId,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                ],
                'matieres' => $moyennesMatieres,
                'moyenne_generale' => $moyenneGeneraleArrondie,
                'rang' => null,
            ];
        }

        // 5. Calcul des rangs avec gestion des ex æquo (« 1, 2, 2, 4 ») sur la moyenne générale arrondie à 2 décimales
        $elevesAvecMoyenne = array_filter(
            $resultatsEleves,
            static fn (array $item): bool => $item['moyenne_generale'] !== null
        );

        usort(
            $elevesAvecMoyenne,
            static fn (array $a, array $b): int => $b['moyenne_generale'] <=> $a['moyenne_generale']
        );

        $rangsParEleve = [];
        $position = 0;
        $rangCourant = 0;
        $moyennePrecedente = null;

        foreach ($elevesAvecMoyenne as $item) {
            $position++;
            if ($moyennePrecedente === null || abs($item['moyenne_generale'] - $moyennePrecedente) >= 0.001) {
                $rangCourant = $position;
                $moyennePrecedente = $item['moyenne_generale'];
            }
            $rangsParEleve[$item['eleve_id']] = $rangCourant;
        }

        foreach ($resultatsEleves as &$ligne) {
            $ligne['rang'] = $rangsParEleve[$ligne['eleve_id']] ?? null;
        }
        unset($ligne);

        // 6. Statistiques de la classe
        $moyennesValides = array_values(array_map(
            static fn (array $item): float => (float) $item['moyenne_generale'],
            $elevesAvecMoyenne
        ));

        $nbValides = count($moyennesValides);
        $moyenneClasse = $nbValides > 0
            ? round(array_sum($moyennesValides) / $nbValides, 2)
            : null;
        $plusForte = $nbValides > 0 ? max($moyennesValides) : null;
        $plusFaible = $nbValides > 0 ? min($moyennesValides) : null;

        return [
            'classe_id' => (int) $classe->id,
            'periode_id' => (int) $periode->id,
            'effectif' => count($resultatsEleves),
            'statistiques' => [
                'moyenne_classe' => $moyenneClasse,
                'plus_forte_moyenne' => $plusForte,
                'plus_faible_moyenne' => $plusFaible,
            ],
            'eleves' => $resultatsEleves,
        ];
    }

    /**
     * Calcule la moyenne non arrondie des interrogations publiées d'un élève pour une matière et une période.
     */
    private function calculerMoyenneInterrogationsBrute(
        int $eleveId,
        int $classeId,
        int $matiereId,
        int $periodeId
    ): ?float {
        $evaluations = Evaluation::withoutGlobalScopes()
            ->with(['notes' => function ($query) use ($eleveId): void {
                $query->where('eleve_id', $eleveId);
            }])
            ->where('classe_id', $classeId)
            ->where('matiere_id', $matiereId)
            ->where('periode_id', $periodeId)
            ->where('type', TypeEvaluation::INTERROGATION->value)
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->get();

        $valeursSur20 = [];

        foreach ($evaluations as $evaluation) {
            /** @var Note|null $note */
            $note = $evaluation->notes->first();
            if ($note && ! $note->absent && $note->valeur !== null && (float) $evaluation->bareme > 0) {
                $valeursSur20[] = ((float) $note->valeur / (float) $evaluation->bareme) * 20.0;
            }
        }

        if ($valeursSur20 === []) {
            return null;
        }

        return array_sum($valeursSur20) / count($valeursSur20);
    }

    /**
     * Calcule la moyenne non arrondie d'une matière pour un élève sur une période.
     */
    private function calculerMoyenneMatiereBrute(
        int $eleveId,
        int $classeId,
        int $matiereId,
        int $periodeId
    ): ?float {
        $evaluations = Evaluation::withoutGlobalScopes()
            ->with(['notes' => function ($query) use ($eleveId): void {
                $query->where('eleve_id', $eleveId);
            }])
            ->where('classe_id', $classeId)
            ->where('matiere_id', $matiereId)
            ->where('periode_id', $periodeId)
            ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->orderBy('date_evaluation')
            ->orderBy('id')
            ->get();

        $composants = $this->extraireComposantsMatiereEnMemoire($evaluations, $eleveId);

        return $composants['moyenne_matiere_brute'];
    }

    /**
     * Calcule la moyenne générale non arrondie d'un élève sur une période.
     */
    private function calculerMoyenneGeneraleBrute(
        Eleve $eleve,
        Periode $periode,
        ?Classe $classe = null
    ): ?float {
        if (! $classe) {
            $inscription = Inscription::withoutGlobalScopes()
                ->with('classe')
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $periode->annee_scolaire_id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->first();

            $classe = $inscription?->classe;
        }

        if (! $classe) {
            return null;
        }

        $etablissement = Etablissement::withoutGlobalScopes()->find($classe->etablissement_id);
        $conduiteIncluse = (bool) ($etablissement?->conduite_incluse ?? false);

        $coefficientsParMatiere = $this->chargerCoefficientsMatieresPourClasse($classe, $conduiteIncluse);
        if ($coefficientsParMatiere === []) {
            return null;
        }

        $evaluationsPubliees = Evaluation::withoutGlobalScopes()
            ->with(['notes' => function ($query) use ($eleve): void {
                $query->where('eleve_id', $eleve->id);
            }])
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->orderBy('date_evaluation')
            ->orderBy('id')
            ->get()
            ->groupBy('matiere_id');

        $sommePonderee = 0.0;
        $sommeCoefficients = 0.0;

        foreach ($coefficientsParMatiere as $matiereId => $infoMatiere) {
            /** @var Collection<int, Evaluation> $evalsMatiere */
            $evalsMatiere = $evaluationsPubliees->get($matiereId, collect());
            $composants = $this->extraireComposantsMatiereEnMemoire($evalsMatiere, (int) $eleve->id);
            $moyMatiereBrute = $composants['moyenne_matiere_brute'];
            $coeff = $infoMatiere['coefficient'];

            if ($moyMatiereBrute !== null && $coeff > 0) {
                $sommePonderee += $moyMatiereBrute * $coeff;
                $sommeCoefficients += $coeff;
            }
        }

        if ($sommeCoefficients <= 0) {
            return null;
        }

        return $sommePonderee / $sommeCoefficients;
    }

    /**
     * Extrait en mémoire (sans requête SQL supplémentaire) la moyenne des interrogations,
     * les notes de devoirs (max 2) ramenées sur 20 et la moyenne de la matière non arrondie.
     *
     * @param  Collection<int, Evaluation>  $evaluationsMatiere
     * @return array{
     *   moyenne_interros_brute: float|null,
     *   devoirs_bruts: list<float>,
     *   moyenne_matiere_brute: float|null
     * }
     */
    private function extraireComposantsMatiereEnMemoire(Collection $evaluationsMatiere, int $eleveId): array
    {
        $interrosSur20 = [];
        $devoirsSur20 = [];

        foreach ($evaluationsMatiere as $evaluation) {
            $bareme = (float) $evaluation->bareme;
            if ($bareme <= 0) {
                continue;
            }

            /** @var Note|null $note */
            $note = $evaluation->notes->firstWhere('eleve_id', $eleveId);
            if (! $note || $note->absent || $note->valeur === null) {
                continue;
            }

            $valeurSur20 = ((float) $note->valeur / $bareme) * 20.0;
            $type = $evaluation->type instanceof TypeEvaluation
                ? $evaluation->type
                : TypeEvaluation::from((string) $evaluation->type);

            if ($type === TypeEvaluation::INTERROGATION) {
                $interrosSur20[] = $valeurSur20;
            } elseif ($type === TypeEvaluation::DEVOIR && count($devoirsSur20) < 2) {
                $devoirsSur20[] = $valeurSur20;
            }
        }

        $moyInterrosBrute = $interrosSur20 !== []
            ? (array_sum($interrosSur20) / count($interrosSur20))
            : null;

        $composantsMatiere = [];
        if ($moyInterrosBrute !== null) {
            $composantsMatiere[] = $moyInterrosBrute;
        }
        foreach ($devoirsSur20 as $devoirSur20) {
            $composantsMatiere[] = $devoirSur20;
        }

        $moyMatiereBrute = $composantsMatiere !== []
            ? (array_sum($composantsMatiere) / count($composantsMatiere))
            : null;

        return [
            'moyenne_interros_brute' => $moyInterrosBrute,
            'devoirs_bruts' => $devoirsSur20,
            'moyenne_matiere_brute' => $moyMatiereBrute,
        ];
    }

    /**
     * Charge en une requête les matières du (niveau, série) de la classe avec leurs coefficients depuis matiere_niveau
     * (conformément à l'arrêté MESTFP 2024 : niveau + série + matière -> coefficient),
     * en gérant l'inclusion ou l'exclusion de la matière « Conduite » selon le réglage conduite_incluse.
     *
     * @return array<int, array{libelle: string, code: string|null, coefficient: float}>
     */
    private function chargerCoefficientsMatieresPourClasse(Classe $classe, bool $conduiteIncluse): array
    {
        $baseQuery = fn () => DB::table('matiere_niveau')
            ->join('matieres', 'matieres.id', '=', 'matiere_niveau.matiere_id')
            ->where('matiere_niveau.niveau_id', $classe->niveau_id)
            ->where('matieres.etablissement_id', $classe->etablissement_id)
            ->select([
                'matieres.id as matiere_id',
                'matieres.libelle',
                'matieres.code',
                'matiere_niveau.coefficient',
            ])
            ->orderBy('matieres.libelle');

        $lignesPivot = collect();
        if (! empty($classe->serie)) {
            $lignesPivot = $baseQuery()->where('matiere_niveau.serie', $classe->serie)->get();
        }

        // Repli sur le tronc commun (serie IS NULL) si 1er cycle ou si aucune grille spécifique à la série
        if ($lignesPivot->isEmpty()) {
            $lignesPivot = $baseQuery()->whereNull('matiere_niveau.serie')->get();
        }

        $resultat = [];
        $conduitePresente = false;

        foreach ($lignesPivot as $ligne) {
            $estConduite = $this->estMatiereConduite((string) $ligne->libelle, $ligne->code);

            if ($estConduite) {
                $conduitePresente = true;
                if (! $conduiteIncluse) {
                    continue;
                }
            }

            $resultat[(int) $ligne->matiere_id] = [
                'libelle' => (string) $ligne->libelle,
                'code' => $ligne->code,
                'coefficient' => (float) $ligne->coefficient,
            ];
        }

        // Si conduite_incluse = true et que l'établissement possède une matière « Conduite »
        // non rattachée dans matiere_niveau, elle entre avec un coefficient par défaut de 1.0
        if ($conduiteIncluse && ! $conduitePresente) {
            $matiereConduite = Matiere::withoutGlobalScopes()
                ->where('etablissement_id', $classe->etablissement_id)
                ->where(function ($query): void {
                    $query->whereRaw('LOWER(libelle) = ?', ['conduite'])
                        ->orWhereRaw('LOWER(COALESCE(code, \'\')) = ?', ['cond']);
                })
                ->first();

            if ($matiereConduite) {
                $resultat[(int) $matiereConduite->id] = [
                    'libelle' => $matiereConduite->libelle,
                    'code' => $matiereConduite->code,
                    'coefficient' => 1.0,
                ];
            }
        }

        return $resultat;
    }

    /**
     * Détermine si une matière correspond à la matière spéciale « Conduite ».
     */
    private function estMatiereConduite(string $libelle, ?string $code): bool
    {
        return mb_strtolower(trim($libelle)) === 'conduite'
            || ($code !== null && mb_strtolower(trim($code)) === 'cond');
    }
}
