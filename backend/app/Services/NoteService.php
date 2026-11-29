<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\NoteHistorique;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class NoteService
{
    /**
     * Vérifie que l'utilisateur a le droit de lire la grille de notes d'une évaluation.
     */
    public function verifierDroitLectureEvaluation(Evaluation $evaluation, User $user): void
    {
        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                throw new AccessDeniedHttpException('Accès refusé. Vous ne pouvez consulter que les notes de vos propres évaluations.');
            }
        }
    }

    /**
     * Retourne la liste complète des élèves ayant une inscription ACTIVE dans la classe de l'évaluation,
     * accompagnés de leur note (ou null si non encore saisie).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getGrilleNotes(Evaluation $evaluation): Collection
    {
        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $evaluation->classe_id)
            ->where('annee_scolaire_id', $evaluation->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get()
            ->sortBy(fn (Inscription $ins): string => ($ins->eleve?->nom ?? '').' '.($ins->eleve?->prenoms ?? ''))
            ->values();

        $notesParEleve = Note::where('evaluation_id', $evaluation->id)
            ->get()
            ->keyBy('eleve_id');

        return $inscriptions->map(function (Inscription $inscription) use ($notesParEleve): array {
            $eleve = $inscription->eleve;
            /** @var Note|null $note */
            $note = $notesParEleve->get($inscription->eleve_id);

            return [
                'eleve_id' => $inscription->eleve_id,
                'eleve' => $eleve ? [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                ] : null,
                'note' => $note ? [
                    'id' => $note->id,
                    'evaluation_id' => $note->evaluation_id,
                    'eleve_id' => $note->eleve_id,
                    'valeur' => $note->valeur !== null ? (float) $note->valeur : null,
                    'absent' => (bool) $note->absent,
                    'observation' => $note->observation,
                    'saisi_par' => $note->saisi_par,
                ] : null,
            ];
        });
    }

    /**
     * Saisie en masse des notes d'une évaluation (en transaction).
     * Crée une entrée dans note_historiques à chaque modification d'une note existante.
     *
     * @param  list<array<string, mixed>>  $lignesNotes
     * @return Collection<int, Note>
     */
    public function saisirEnMasse(
        Evaluation $evaluation,
        array $lignesNotes,
        User $user,
        ?string $motif = null
    ): Collection {
        // 1. Contrôle des permissions selon le statut de l'évaluation
        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                throw new AccessDeniedHttpException('Accès refusé. Vous ne pouvez saisir les notes que pour vos propres évaluations.');
            }

            if ($evaluation->statut !== StatutEvaluation::BROUILLON) {
                throw new AccessDeniedHttpException('Impossible de modifier les notes d\'une évaluation déjà validée ou publiée.');
            }
        } else {
            // Directeur ou Admin : motif obligatoire si l'évaluation est déjà validée ou publiée
            if ($evaluation->statut !== StatutEvaluation::BROUILLON && (! is_string($motif) || trim($motif) === '')) {
                throw ValidationException::withMessages([
                    'motif' => ['Un motif est obligatoire pour modifier les notes d\'une évaluation validée ou publiée.'],
                ]);
            }
        }

        // 2. Récupération des élèves ayant une inscription ACTIVE dans la classe de l'évaluation
        $eleveIdsInscritsActifs = Inscription::withoutGlobalScopes()
            ->where('classe_id', $evaluation->classe_id)
            ->where('annee_scolaire_id', $evaluation->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->pluck('eleve_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $inscritsMap = array_flip($eleveIdsInscritsActifs);
        $bareme = (float) $evaluation->bareme;
        $errors = [];

        foreach ($lignesNotes as $index => $ligne) {
            $eleveId = (int) $ligne['eleve_id'];
            $absent = (bool) ($ligne['absent'] ?? false);
            $valeur = $ligne['valeur'] ?? null;

            if (! isset($inscritsMap[$eleveId])) {
                $errors["notes.{$index}.eleve_id"][] = 'Cet élève n\'a pas d\'inscription active dans la classe de l\'évaluation.';
            }

            if ($absent) {
                if ($valeur !== null) {
                    $errors["notes.{$index}.valeur"][] = 'La valeur de la note doit être nulle (null) lorsque l\'élève est marqué absent.';
                }
            } else {
                if ($valeur === null) {
                    $errors["notes.{$index}.valeur"][] = 'La valeur de la note est obligatoire lorsque l\'élève n\'est pas absent.';
                } else {
                    $numValeur = (float) $valeur;
                    if ($numValeur < 0 || $numValeur > $bareme) {
                        $errors["notes.{$index}.valeur"][] = "La note doit être comprise entre 0 et le barème de l'évaluation ({$bareme}).";
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($evaluation, $lignesNotes, $user, $motif): Collection {
            $notesExistantes = Note::where('evaluation_id', $evaluation->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('eleve_id');

            $notesSauvegardees = collect();

            foreach ($lignesNotes as $ligne) {
                $eleveId = (int) $ligne['eleve_id'];
                $absent = (bool) ($ligne['absent'] ?? false);
                $nouvelleValeur = $absent ? null : ($ligne['valeur'] !== null ? round((float) $ligne['valeur'], 2) : null);
                $observation = $ligne['observation'] ?? null;

                /** @var Note|null $noteExistante */
                $noteExistante = $notesExistantes->get($eleveId);

                if ($noteExistante) {
                    $ancienneValeur = $noteExistante->valeur !== null ? round((float) $noteExistante->valeur, 2) : null;
                    $ancienAbsent = (bool) $noteExistante->absent;

                    $aChange = ($ancienneValeur !== $nouvelleValeur) || ($ancienAbsent !== $absent);

                    if ($aChange) {
                        NoteHistorique::create([
                            'note_id' => $noteExistante->id,
                            'ancienne_valeur' => $ancienneValeur,
                            'nouvelle_valeur' => $nouvelleValeur,
                            'ancien_absent' => $ancienAbsent,
                            'nouvel_absent' => $absent,
                            'modifie_par' => $user->id,
                            'motif' => $motif,
                            'created_at' => now(),
                        ]);
                    }

                    $noteExistante->update([
                        'valeur' => $nouvelleValeur,
                        'absent' => $absent,
                        'observation' => $observation,
                        'saisi_par' => $user->id,
                    ]);

                    $notesSauvegardees->push($noteExistante->fresh(['eleve']));
                } else {
                    $nouvelleNote = Note::create([
                        'evaluation_id' => $evaluation->id,
                        'eleve_id' => $eleveId,
                        'valeur' => $nouvelleValeur,
                        'absent' => $absent,
                        'observation' => $observation,
                        'saisi_par' => $user->id,
                    ]);

                    $notesSauvegardees->push($nouvelleNote->load('eleve'));
                }
            }

            return $notesSauvegardees;
        });
    }

    /**
     * Valide une évaluation (brouillon -> validee) après avoir vérifié que tous les élèves inscrits actifs
     * ont une note renseignée (valeur non null ou absent = true).
     */
    public function validerEvaluation(Evaluation $evaluation, User $user): Evaluation
    {
        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                throw new AccessDeniedHttpException('Accès refusé. Vous ne pouvez valider que vos propres évaluations.');
            }
        }

        $inscriptionsActives = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $evaluation->classe_id)
            ->where('annee_scolaire_id', $evaluation->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get();

        $notesParEleve = Note::where('evaluation_id', $evaluation->id)
            ->get()
            ->keyBy('eleve_id');

        $elevesManquants = [];

        foreach ($inscriptionsActives as $inscription) {
            /** @var Note|null $note */
            $note = $notesParEleve->get($inscription->eleve_id);

            $estRenseignee = $note && ($note->absent || $note->valeur !== null);
            if (! $estRenseignee) {
                $elevesManquants[] = [
                    'eleve_id' => (int) $inscription->eleve_id,
                    'nom' => $inscription->eleve?->nom,
                    'prenoms' => $inscription->eleve?->prenoms,
                    'matricule' => $inscription->eleve?->matricule,
                ];
            }
        }

        if ($elevesManquants !== []) {
            throw ValidationException::withMessages([
                'notes' => ['Impossible de valider l\'évaluation : certaines notes d\'élèves inscrits sont manquantes.'],
                'eleves_manquants' => [json_encode($elevesManquants, JSON_UNESCAPED_UNICODE)],
            ]);
        }

        $evaluation->update([
            'statut' => StatutEvaluation::VALIDEE,
        ]);

        return $evaluation->fresh(['classe', 'matiere', 'periode', 'enseignant']);
    }

    /**
     * Publie une évaluation (réservé au directeur ou à l'admin).
     */
    public function publierEvaluation(Evaluation $evaluation): Evaluation
    {
        if ($evaluation->statut === StatutEvaluation::BROUILLON) {
            throw ValidationException::withMessages([
                'statut' => ['L\'évaluation doit d\'abord être validée avant d\'être publiée.'],
            ]);
        }

        $evaluation->update([
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        return $evaluation->fresh(['classe', 'matiere', 'periode', 'enseignant']);
    }

    /**
     * Rouvre / dépublie une évaluation (retour au statut brouillon) avec un motif obligatoire.
     */
    public function rouvrirEvaluation(Evaluation $evaluation, string $motif): Evaluation
    {
        $evaluation->update([
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        return $evaluation->fresh(['classe', 'matiere', 'periode', 'enseignant']);
    }
}
