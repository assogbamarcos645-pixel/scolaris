<?php

namespace App\Services;

use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Models\Absence;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\Periode;
use Illuminate\Support\Collection;

class AbsenceService
{
    /**
     * Calcule les totaux d'absences et de retards pour un élève sur une période donnée :
     * - nb_absences : nombre total d'absences (justifiées ou non)
     * - nb_absences_justifiees : nombre d'absences justifiées
     * - nb_absences_non_justifiees : nombre d'absences non justifiées
     * - nb_retards : nombre total de retards
     * - nb_retards_justifies : nombre de retards justifiés
     * - total_minutes_retard : somme des durées de retard en minutes
     * - total_heures_minutes_retard : format textuel "Xh Ymin"
     *
     * @return array{
     *   eleve_id: int,
     *   periode_id: int,
     *   nb_absences: int,
     *   nb_absences_justifiees: int,
     *   nb_absences_non_justifiees: int,
     *   nb_retards: int,
     *   nb_retards_justifies: int,
     *   total_minutes_retard: int,
     *   total_heures_minutes_retard: string
     * }
     */
    public function totauxEleve(Eleve $eleve, Periode $periode): array
    {
        $absences = Absence::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('periode_id', $periode->id)
            ->whereNull('deleted_at')
            ->get();

        return $this->agregerTotaux($absences, (int) $eleve->id, (int) $periode->id);
    }

    /**
     * Calcule les mêmes totaux pour chaque élève inscrit dans une classe pour une période donnée.
     *
     * @return array{
     *   classe_id: int,
     *   periode_id: int,
     *   effectif: int,
     *   eleves: list<array<string, mixed>>
     * }
     */
    public function totauxClasse(Classe $classe, Periode $periode): array
    {
        // 1. Liste ordonnée des inscriptions actives
        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get()
            ->sortBy(fn (Inscription $ins): string => ($ins->eleve?->nom ?? '').' '.($ins->eleve?->prenoms ?? ''))
            ->values();

        // 2. Toutes les absences de la classe et de la période
        $absencesParEleve = Absence::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('eleve_id');

        $resultats = [];

        foreach ($inscriptions as $inscription) {
            $eleve = $inscription->eleve;
            if (! $eleve) {
                continue;
            }

            /** @var Collection<int, Absence> $absencesEleve */
            $absencesEleve = $absencesParEleve->get($eleve->id, collect());
            $totaux = $this->agregerTotaux($absencesEleve, (int) $eleve->id, (int) $periode->id);

            $resultats[] = [
                'eleve' => [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                    'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                ],
                'totaux' => $totaux,
            ];
        }

        return [
            'classe_id' => (int) $classe->id,
            'periode_id' => (int) $periode->id,
            'effectif' => count($inscriptions),
            'eleves' => $resultats,
        ];
    }

    /**
     * Agrège les indicateurs d'absences et de retards à partir d'une collection.
     *
     * @param  Collection<int, Absence>  $absences
     * @return array{
     *   eleve_id: int,
     *   periode_id: int,
     *   nb_absences: int,
     *   nb_absences_justifiees: int,
     *   nb_absences_non_justifiees: int,
     *   nb_retards: int,
     *   nb_retards_justifies: int,
     *   total_minutes_retard: int,
     *   total_heures_minutes_retard: string
     * }
     */
    private function agregerTotaux(Collection $absences, int $eleveId, int $periodeId): array
    {
        $nbAbsences = 0;
        $nbAbsencesJustifiees = 0;
        $nbRetards = 0;
        $nbRetardsJustifies = 0;
        $totalMinutes = 0;

        foreach ($absences as $absence) {
            $type = $absence->type instanceof TypeAbsence ? $absence->type : TypeAbsence::tryFrom((string) $absence->type);

            if ($type === TypeAbsence::ABSENCE) {
                $nbAbsences++;
                if ($absence->justifiee) {
                    $nbAbsencesJustifiees++;
                }
            } elseif ($type === TypeAbsence::RETARD) {
                $nbRetards++;
                if ($absence->justifiee) {
                    $nbRetardsJustifies++;
                }
                $totalMinutes += (int) ($absence->duree_minutes ?? 0);
            }
        }

        $heures = intdiv($totalMinutes, 60);
        $minutesRestantes = $totalMinutes % 60;
        $formatHeuresMinutes = $heures > 0 ? "{$heures}h {$minutesRestantes}min" : "{$minutesRestantes}min";

        return [
            'eleve_id' => $eleveId,
            'periode_id' => $periodeId,
            'nb_absences' => $nbAbsences,
            'nb_absences_justifiees' => $nbAbsencesJustifiees,
            'nb_absences_non_justifiees' => $nbAbsences - $nbAbsencesJustifiees,
            'nb_retards' => $nbRetards,
            'nb_retards_justifies' => $nbRetardsJustifies,
            'total_minutes_retard' => $totalMinutes,
            'total_heures_minutes_retard' => $formatHeuresMinutes,
        ];
    }
}
