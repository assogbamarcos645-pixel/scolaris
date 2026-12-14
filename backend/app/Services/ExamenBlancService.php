<?php

namespace App\Services;

use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEvaluation;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\SessionExamenBlanc;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamenBlancService
{
    /**
     * Calcule la moyenne de l'examen blanc d'un élève pour une session donnée :
     * somme(note examen blanc de la matière × coefficient matière niveau) / somme des coefficients,
     * sur les matières dont l'élève a une note PUBLIEE (absences exclues, notes ramenées sur 20).
     * Calcul interne sans arrondi, arrondi à 2 décimales uniquement au résultat final.
     * Retourne la moyenne arrondie ou null si aucune note valide.
     */
    public function moyenneExamenBlanc(Eleve $eleve, SessionExamenBlanc $session, ?Classe $classe = null): ?float
    {
        $brute = $this->calculerMoyenneExamenBlancBrute($eleve, $session, $classe);

        return $brute !== null ? round($brute, 2) : null;
    }

    /**
     * Calcule le rang d'un élève dans sa classe pour une session d'examen blanc.
     * Mêmes règles que le rang normal :
     * - classement sur la moyenne arrondie à 2 décimales
     * - ex æquo = même rang (ex. 1, 2, 2, 4)
     * - les élèves sans moyenne n'ont pas de rang (null)
     */
    public function rangExamenBlanc(Eleve $eleve, Classe $classe, SessionExamenBlanc $session): ?int
    {
        $resultats = $this->calculerResultatsClasse($classe, $session);

        foreach ($resultats['eleves'] as $ligne) {
            if ((int) $ligne['eleve']['id'] === (int) $eleve->id) {
                return $ligne['rang'];
            }
        }

        return null;
    }

    /**
     * Calcule l'ensemble des résultats de la classe pour une session d'examen blanc :
     * - notes par matière pour chaque élève
     * - moyenne de session
     * - rang
     * - effectif
     * - statistiques de classe (moyenne de classe, plus forte, plus faible)
     *
     * @return array{
     *   classe_id: int,
     *   session_id: int,
     *   effectif: int,
     *   statistiques: array{
     *     moyenne_classe: float|null,
     *     plus_forte_moyenne: float|null,
     *     plus_faible_moyenne: float|null
     *   },
     *   eleves: list<array<string, mixed>>
     * }
     */
    public function calculerResultatsClasse(Classe $classe, SessionExamenBlanc $session): array
    {
        // 1. Élèves inscrits actifs dans la classe
        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get()
            ->sortBy(fn (Inscription $ins): string => ($ins->eleve?->nom ?? '').' '.($ins->eleve?->prenoms ?? ''))
            ->values();

        // 2. Matières du niveau avec leurs coefficients
        $coefficientsParMatiere = $this->chargerCoefficientsMatieresPourClasse($classe);

        // 3. Évaluations d'examen blanc PUBLIEES pour cette classe et cette session
        $evaluationsPubliees = Evaluation::withoutGlobalScopes()
            ->with('notes')
            ->where('classe_id', $classe->id)
            ->where('session_examen_blanc_id', $session->id)
            ->where('type', TypeEvaluation::EXAMEN_BLANC->value)
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('matiere_id');

        $resultatsEleves = [];

        foreach ($inscriptions as $inscription) {
            $eleve = $inscription->eleve;
            if (! $eleve) {
                continue;
            }

            $eleveId = (int) $eleve->id;
            $notesMatieres = [];
            $sommePonderee = 0.0;
            $sommeCoefficients = 0.0;

            foreach ($coefficientsParMatiere as $matiereId => $infoMatiere) {
                /** @var Evaluation|null $evaluation */
                $evaluation = $evaluationsPubliees->get($matiereId);
                $noteSur20 = null;
                $valeurBrute = null;
                $absent = false;

                if ($evaluation && (float) $evaluation->bareme > 0) {
                    /** @var Note|null $note */
                    $note = $evaluation->notes->firstWhere('eleve_id', $eleveId);
                    if ($note) {
                        $absent = (bool) $note->absent;
                        if (! $absent && $note->valeur !== null) {
                            $valeurBrute = (float) $note->valeur;
                            $noteSur20 = ($valeurBrute / (float) $evaluation->bareme) * 20.0;
                        }
                    }
                }

                $coeff = $infoMatiere['coefficient'];

                if ($noteSur20 !== null && $coeff > 0) {
                    $sommePonderee += $noteSur20 * $coeff;
                    $sommeCoefficients += $coeff;
                }

                $notesMatieres[] = [
                    'matiere_id' => $matiereId,
                    'libelle' => $infoMatiere['libelle'],
                    'code' => $infoMatiere['code'],
                    'coefficient' => $coeff,
                    'note' => $noteSur20 !== null ? round($noteSur20, 2) : null,
                    'note_brute' => $valeurBrute !== null ? round($valeurBrute, 2) : null,
                    'bareme' => $evaluation ? (float) $evaluation->bareme : null,
                    'absent' => $absent,
                ];
            }

            $moyenneBrute = $sommeCoefficients > 0 ? ($sommePonderee / $sommeCoefficients) : null;
            $moyenneArrondie = $moyenneBrute !== null ? round($moyenneBrute, 2) : null;

            $resultatsEleves[] = [
                'eleve' => [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                    'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                    'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
                ],
                'moyenne_brute' => $moyenneBrute,
                'moyenne' => $moyenneArrondie,
                'rang' => null, // Attribué après tri
                'matieres' => $notesMatieres,
            ];
        }

        // Attribution des rangs selon la règle standard :
        // 1. Filtrer les élèves ayant une moyenne non nulle
        // 2. Trier par moyenne décroissante
        // 3. Ex æquo = même rang (1, 2, 2, 4)
        $elevesAvecMoyenne = array_filter(
            $resultatsEleves,
            static fn (array $e): bool => $e['moyenne'] !== null
        );

        usort($elevesAvecMoyenne, static function (array $a, array $b): int {
            return $b['moyenne'] <=> $a['moyenne'];
        });

        $rangCourant = 1;
        $rangsParEleveId = [];
        $precedenteMoyenne = null;
        $indexDansLeGroupe = 0;

        foreach ($elevesAvecMoyenne as $ligne) {
            $indexDansLeGroupe++;
            if ($precedenteMoyenne !== null && $ligne['moyenne'] < $precedenteMoyenne) {
                $rangCourant = $indexDansLeGroupe;
            }
            $rangsParEleveId[$ligne['eleve']['id']] = $rangCourant;
            $precedenteMoyenne = $ligne['moyenne'];
        }

        foreach ($resultatsEleves as &$ligne) {
            $ligne['rang'] = $rangsParEleveId[$ligne['eleve']['id']] ?? null;
            unset($ligne['moyenne_brute']);
        }
        unset($ligne);

        // Statistiques de la classe
        $moyennesValides = array_values(array_filter(
            array_column($resultatsEleves, 'moyenne'),
            static fn (?float $m): bool => $m !== null
        ));

        $stats = [
            'moyenne_classe' => $moyennesValides !== []
                ? round(array_sum($moyennesValides) / count($moyennesValides), 2)
                : null,
            'plus_forte_moyenne' => $moyennesValides !== [] ? max($moyennesValides) : null,
            'plus_faible_moyenne' => $moyennesValides !== [] ? min($moyennesValides) : null,
        ];

        return [
            'classe_id' => (int) $classe->id,
            'session_id' => (int) $session->id,
            'effectif' => count($inscriptions),
            'statistiques' => $stats,
            'eleves' => $resultatsEleves,
        ];
    }

    /**
     * Calcule le relevé complet de l'examen blanc pour un élève individuel.
     *
     * @return array{
     *   eleve: array<string, mixed>,
     *   classe: array<string, mixed>,
     *   session: array<string, mixed>,
     *   moyenne: float|null,
     *   rang: int|null,
     *   effectif: int,
     *   statistiques: array{
     *     moyenne_classe: float|null,
     *     plus_forte_moyenne: float|null,
     *     plus_faible_moyenne: float|null
     *   },
     *   matieres: list<array<string, mixed>>
     * }
     */
    public function resultatsEleve(Eleve $eleve, SessionExamenBlanc $session): array
    {
        $inscription = Inscription::withoutGlobalScopes()
            ->with('classe')
            ->where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $session->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->first();

        $classe = $inscription?->classe;
        if (! $classe) {
            return [
                'eleve' => [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                ],
                'classe' => null,
                'session' => [
                    'id' => $session->id,
                    'nom' => $session->nom,
                ],
                'moyenne' => null,
                'rang' => null,
                'effectif' => 0,
                'statistiques' => [
                    'moyenne_classe' => null,
                    'plus_forte_moyenne' => null,
                    'plus_faible_moyenne' => null,
                ],
                'matieres' => [],
            ];
        }

        $resultatsClasse = $this->calculerResultatsClasse($classe, $session);

        $donneesEleve = null;
        foreach ($resultatsClasse['eleves'] as $ligne) {
            if ((int) $ligne['eleve']['id'] === (int) $eleve->id) {
                $donneesEleve = $ligne;
                break;
            }
        }

        return [
            'eleve' => $donneesEleve['eleve'] ?? [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
            ],
            'classe' => [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
            ],
            'session' => [
                'id' => $session->id,
                'nom' => $session->nom,
                'date_debut' => $session->date_debut?->format('Y-m-d'),
                'date_fin' => $session->date_fin?->format('Y-m-d'),
            ],
            'moyenne' => $donneesEleve['moyenne'] ?? null,
            'rang' => $donneesEleve['rang'] ?? null,
            'effectif' => $resultatsClasse['effectif'],
            'statistiques' => $resultatsClasse['statistiques'],
            'matieres' => $donneesEleve['matieres'] ?? [],
        ];
    }

    /**
     * Calcule la moyenne non arrondie d'un élève pour une session d'examen blanc.
     */
    private function calculerMoyenneExamenBlancBrute(
        Eleve $eleve,
        SessionExamenBlanc $session,
        ?Classe $classe = null
    ): ?float {
        if (! $classe) {
            $inscription = Inscription::withoutGlobalScopes()
                ->with('classe')
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $session->annee_scolaire_id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->first();

            $classe = $inscription?->classe;
        }

        if (! $classe) {
            return null;
        }

        $coefficientsParMatiere = $this->chargerCoefficientsMatieresPourClasse($classe);
        if ($coefficientsParMatiere === []) {
            return null;
        }

        $evaluations = Evaluation::withoutGlobalScopes()
            ->with(['notes' => function ($query) use ($eleve): void {
                $query->where('eleve_id', $eleve->id);
            }])
            ->where('classe_id', $classe->id)
            ->where('session_examen_blanc_id', $session->id)
            ->where('type', TypeEvaluation::EXAMEN_BLANC->value)
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('matiere_id');

        $sommePonderee = 0.0;
        $sommeCoefficients = 0.0;

        foreach ($coefficientsParMatiere as $matiereId => $infoMatiere) {
            /** @var Evaluation|null $evaluation */
            $evaluation = $evaluations->get($matiereId);
            if (! $evaluation || (float) $evaluation->bareme <= 0) {
                continue;
            }

            /** @var Note|null $note */
            $note = $evaluation->notes->first();
            if (! $note || $note->absent || $note->valeur === null) {
                continue;
            }

            $valeurSur20 = ((float) $note->valeur / (float) $evaluation->bareme) * 20.0;
            $coeff = $infoMatiere['coefficient'];

            if ($coeff > 0) {
                $sommePonderee += $valeurSur20 * $coeff;
                $sommeCoefficients += $coeff;
            }
        }

        if ($sommeCoefficients <= 0) {
            return null;
        }

        return $sommePonderee / $sommeCoefficients;
    }

    /**
     * Charge les matières du niveau de la classe avec leurs coefficients.
     *
     * @return array<int, array{libelle: string, code: string|null, coefficient: float}>
     */
    private function chargerCoefficientsMatieresPourClasse(Classe $classe): array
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
        if ($lignesPivot->isEmpty()) {
            $lignesPivot = $baseQuery()->whereNull('matiere_niveau.serie')->get();
        }

        $resultats = [];
        foreach ($lignesPivot as $ligne) {
            $resultats[(int) $ligne->matiere_id] = [
                'libelle' => $ligne->libelle,
                'code' => $ligne->code,
                'coefficient' => (float) $ligne->coefficient,
            ];
        }

        return $resultats;
    }
}
