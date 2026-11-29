<?php

namespace App\Services;

use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Enums\TypeEvaluation;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\BulletinHistorique;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\NotificationEnvoi;
use App\Models\Periode;
use App\Models\User;
use App\Notifications\BulletinPublieNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BulletinService
{
    public function __construct(
        private readonly MoyenneService $moyenneService,
        private readonly AbsenceService $absenceService,
        private readonly NotificationDispatcherService $notificationDispatcher
    ) {}

    /**
     * Génère ou met à jour le bulletin d'une période pour un élève.
     * Si le bulletin existe et est déjà PUBLIE, son snapshot reste figé et est renvoyé tel quel.
     * Si des évaluations de la classe pour la période ne sont pas PUBLIEES, lève une ValidationException 422.
     *
     * @throws ValidationException
     */
    public function generer(Eleve $eleve, Periode $periode, ?Classe $classe = null): Bulletin
    {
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
            throw ValidationException::withMessages([
                'eleve_id' => ['L\'élève ne possède aucune inscription active pour cette période.'],
            ]);
        }

        // Vérifier si un bulletin publié existe déjà
        $bulletinExistant = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->first();

        if ($bulletinExistant && $bulletinExistant->estPublie()) {
            return $bulletinExistant;
        }

        // Vérification que toutes les évaluations de la période sont PUBLIEES
        $this->verifierEvaluationsPubliees($classe, $periode);

        // 1. Calculs via MoyenneService (notes interros + devoirs, moyenne générale, rang)
        $rapportClasse = $this->moyenneService->calculerMoyennesClasse($classe, $periode);

        $donneesEleve = null;
        foreach ($rapportClasse['eleves'] as $ligne) {
            if ((int) $ligne['eleve']['id'] === (int) $eleve->id) {
                $donneesEleve = $ligne;
                break;
            }
        }

        // 2. Calcul des absences via AbsenceService
        $totauxAbsences = $this->absenceService->totauxEleve($eleve, $periode);

        // 3. Attribution des rangs par matière
        $matieresAvecRang = $this->calculerRangsParMatiere($rapportClasse['eleves'], (int) $eleve->id);

        // 4. Constitution du snapshot
        $etablissement = Etablissement::withoutGlobalScopes()->find($classe->etablissement_id);
        $anneeScolaire = AnneeScolaire::withoutGlobalScopes()->find($classe->annee_scolaire_id);

        $snapshot = [
            'type' => 'periodique',
            'etablissement' => [
                'id' => $etablissement?->id,
                'nom' => $etablissement?->nom,
                'code' => $etablissement?->code,
                'email' => $etablissement?->email,
            ],
            'annee_scolaire' => [
                'id' => $anneeScolaire?->id,
                'libelle' => $anneeScolaire?->libelle,
            ],
            'periode' => [
                'id' => $periode->id,
                'numero' => $periode->numero,
                'libelle' => $periode->libelle,
                'coefficient' => (float) $periode->coefficient,
            ],
            'classe' => [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
            ],
            'eleve' => [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
                'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
            ],
            'effectif' => $rapportClasse['effectif'],
            'moyenne_generale' => $donneesEleve['moyenne_generale'] ?? null,
            'rang' => $donneesEleve['rang'] ?? null,
            'statistiques' => $rapportClasse['statistiques'],
            'matieres' => $matieresAvecRang,
            'absences' => $totauxAbsences,
            'decision' => $this->determinerMention($donneesEleve['moyenne_generale'] ?? null),
        ];

        if ($bulletinExistant) {
            $bulletinExistant->update([
                'snapshot' => $snapshot,
                'decision' => $bulletinExistant->decision ?? $snapshot['decision'],
            ]);

            return $bulletinExistant->fresh();
        }

        return Bulletin::create([
            'etablissement_id' => $classe->etablissement_id,
            'annee_scolaire_id' => $classe->annee_scolaire_id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'periode_id' => $periode->id,
            'snapshot' => $snapshot,
            'decision' => $snapshot['decision'],
            'statut' => StatutBulletin::BROUILLON,
        ]);
    }

    /**
     * Génère les bulletins de tous les élèves inscrits actifs dans une classe pour une période.
     *
     * @return Collection<int, Bulletin>
     * @throws ValidationException
     */
    public function genererClasse(Classe $classe, Periode $periode): Collection
    {
        // Vérification collective que toutes les évaluations sont publiées
        $this->verifierEvaluationsPubliees($classe, $periode);

        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get();

        $bulletins = collect();

        foreach ($inscriptions as $inscription) {
            if ($inscription->eleve) {
                $bulletins->push($this->generer($inscription->eleve, $periode, $classe));
            }
        }

        return $bulletins;
    }

    /**
     * Génère ou met à jour le bulletin annuel d'un élève.
     * Calcule la moyenne annuelle selon le régime de l'établissement (semestriel ou trimestriel),
     * son rang annuel et agrège les absences de l'ensemble des périodes.
     *
     * @throws ValidationException
     */
    public function genererAnnuel(Eleve $eleve, AnneeScolaire $anneeScolaire, ?Classe $classe = null): Bulletin
    {
        if (! $classe) {
            $inscription = Inscription::withoutGlobalScopes()
                ->with('classe')
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->first();

            $classe = $inscription?->classe;
        }

        if (! $classe) {
            throw ValidationException::withMessages([
                'eleve_id' => ['L\'élève ne possède aucune inscription active pour cette année scolaire.'],
            ]);
        }

        $bulletinExistant = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('classe_id', $classe->id)
            ->whereNull('periode_id')
            ->first();

        if ($bulletinExistant && $bulletinExistant->estPublie()) {
            return $bulletinExistant;
        }

        // 1. Calculs annuels via MoyenneService
        $detailsAnnuel = $this->moyenneService->calculerDetailsMoyenneAnnuelle($eleve, $anneeScolaire);
        $rangAnnuel = $this->calculerRangAnnuelClasse($classe, $anneeScolaire, (int) $eleve->id);

        // 2. Cumul des absences sur toute l'année scolaire
        $absencesAnnuelles = Absence::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->whereIn('periode_id', array_column($detailsAnnuel['periodes'], 'periode_id'))
            ->whereNull('deleted_at')
            ->get();

        $nbAbsences = 0;
        $nbJustifiees = 0;
        $nbRetards = 0;
        $totalMinutes = 0;

        foreach ($absencesAnnuelles as $abs) {
            $type = $abs->type instanceof TypeAbsence ? $abs->type->value : (string) ($abs->type?->value ?? $abs->type);
            if ($type === TypeAbsence::ABSENCE->value) {
                $nbAbsences++;
                if ($abs->justifiee) {
                    $nbJustifiees++;
                }
            } elseif ($type === TypeAbsence::RETARD->value) {
                $nbRetards++;
                $totalMinutes += (int) ($abs->duree_minutes ?? 0);
            }
        }

        $heures = intdiv($totalMinutes, 60);
        $minutesRestantes = $totalMinutes % 60;

        $etablissement = Etablissement::withoutGlobalScopes()->find($classe->etablissement_id);
        $effectifClasse = Inscription::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->count();

        $moyenneAnnuelle = $detailsAnnuel['moyenne_annuelle'];
        $decision = $this->determinerDecisionAnnuelle($moyenneAnnuelle, $etablissement);

        $snapshot = [
            'type' => 'annuel',
            'etablissement' => [
                'id' => $etablissement?->id,
                'nom' => $etablissement?->nom,
                'code' => $etablissement?->code,
                'email' => $etablissement?->email,
            ],
            'annee_scolaire' => [
                'id' => $anneeScolaire->id,
                'libelle' => $anneeScolaire->libelle,
            ],
            'classe' => [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
            ],
            'eleve' => [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
                'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
            ],
            'effectif' => $effectifClasse,
            'periodes' => $detailsAnnuel['periodes'],
            'moyenne_annuelle' => $moyenneAnnuelle,
            'rang' => $rangAnnuel,
            'absences' => [
                'nb_absences' => $nbAbsences,
                'nb_absences_justifiees' => $nbJustifiees,
                'nb_absences_non_justifiees' => $nbAbsences - $nbJustifiees,
                'nb_retards' => $nbRetards,
                'total_minutes_retard' => $totalMinutes,
                'total_heures_minutes_retard' => $heures > 0 ? "{$heures}h {$minutesRestantes}min" : "{$minutesRestantes}min",
            ],
            'decision' => $decision,
        ];

        if ($bulletinExistant) {
            $bulletinExistant->update([
                'snapshot' => $snapshot,
                'decision' => $bulletinExistant->decision ?? $decision,
            ]);

            return $bulletinExistant->fresh();
        }

        return Bulletin::create([
            'etablissement_id' => $classe->etablissement_id,
            'annee_scolaire_id' => $anneeScolaire->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'periode_id' => null,
            'snapshot' => $snapshot,
            'decision' => $decision,
            'statut' => StatutBulletin::BROUILLON,
        ]);
    }

    /**
     * Valide un bulletin (statut = valide).
     */
    public function valider(Bulletin $bulletin, User $user): Bulletin
    {
        $bulletin->update([
            'statut' => StatutBulletin::VALIDE,
            'valide_par' => $user->id,
        ]);

        return $bulletin->fresh();
    }

    /**
     * Publie un bulletin (statut = publie). Le snapshot devient définitivement figé.
     */
    public function publier(Bulletin $bulletin): Bulletin
    {
        $bulletin->update([
            'statut' => StatutBulletin::PUBLIE,
            'publie_le' => now(),
        ]);

        $this->notifierPublicationBulletin($bulletin);

        return $bulletin->fresh();
    }

    /**
     * Publie tous les bulletins d'une classe pour une période donnée.
     *
     * @return Collection<int, Bulletin>
     */
    public function publierClasse(Classe $classe, Periode $periode): Collection
    {
        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->get();

        foreach ($bulletins as $bulletin) {
            $this->publier($bulletin);
        }

        return $bulletins->fresh();
    }

    /**
     * Notifie les parents de la publication d'un bulletin (avec contrôle anti-doublon).
     */
    public function notifierPublicationBulletin(Bulletin $bulletin): void
    {
        // Anti-doublon : vérifier si une notification a déjà été envoyée avec succès pour ce bulletin
        $dejaNotifie = NotificationEnvoi::withoutGlobalScopes()
            ->where('etablissement_id', $bulletin->etablissement_id)
            ->where('type', 'bulletin_publie')
            ->where('reference_type', 'bulletin')
            ->where('reference_id', $bulletin->id)
            ->where('statut', 'envoye')
            ->exists();

        if ($dejaNotifie) {
            return;
        }

        $eleve = Eleve::withoutGlobalScopes()->find($bulletin->eleve_id);
        if (! $eleve) {
            return;
        }

        $periode = $bulletin->periode_id ? Periode::withoutGlobalScopes()->find($bulletin->periode_id) : null;
        $periodeNom = $periode ? $periode->libelle : 'Annuel';

        $snapshot = $bulletin->snapshot ?? [];
        $moyenneGenerale = $snapshot['moyenne_generale'] ?? ($snapshot['moyenne_annuelle'] ?? '-');
        $rang = $snapshot['rang'] ?? ($snapshot['rang_annuel'] ?? '-');
        $lien = "/api/bulletins/{$bulletin->id}/pdf";

        $notification = new BulletinPublieNotification(
            $bulletin,
            $eleve,
            $periode,
            $periodeNom,
            $moyenneGenerale,
            $rang,
            $lien
        );

        $this->notificationDispatcher->notifierParents(
            $eleve,
            $notification,
            'bulletin_publie',
            'bulletin',
            (int) $bulletin->id
        );
    }

    /**
     * Rouvre un bulletin validé ou publié en le repassant au statut BROUILLON avec traçabilité obligatoire.
     * Permet ensuite la régénération ou la correction des notes.
     */
    public function rouvrir(Bulletin $bulletin, string $motif, User $user): Bulletin
    {
        $ancienStatut = $bulletin->statut instanceof StatutBulletin ? $bulletin->statut->value : (string) $bulletin->statut;

        $bulletin->update([
            'statut' => StatutBulletin::BROUILLON,
        ]);

        BulletinHistorique::create([
            'bulletin_id' => $bulletin->id,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => StatutBulletin::BROUILLON->value,
            'motif' => $motif,
            'modifie_par' => $user->id,
        ]);

        return $bulletin->fresh();
    }

    /**
     * Génère le flux PDF d'un bulletin individuel.
     */
    public function genererPdf(Bulletin $bulletin): Response
    {
        $pdf = Pdf::loadView('bulletins.bulletin', [
            'bulletin' => $bulletin,
        ])->setPaper('a4', 'portrait');

        $nomFichier = 'bulletin_' . ($bulletin->snapshot['eleve']['matricule'] ?? $bulletin->id) . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nomFichier}\"",
        ]);
    }

    /**
     * Génère un fichier PDF regroupant tous les bulletins d'une classe pour une période ou pour l'année.
     */
    public function genererPdfClasse(Classe $classe, Collection $bulletins): Response
    {
        $pdf = Pdf::loadView('bulletins.classe', [
            'classe' => $classe,
            'bulletins' => $bulletins,
        ])->setPaper('a4', 'portrait');

        $nomFichier = 'bulletins_' . str_replace(' ', '_', $classe->libelle) . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nomFichier}\"",
        ]);
    }

    /**
     * Vérifie que toutes les évaluations régulières (interrogations et devoirs) de la classe pour la période sont PUBLIEES.
     *
     * @throws ValidationException
     */
    private function verifierEvaluationsPubliees(Classe $classe, Periode $periode): void
    {
        $evaluationsNonPubliees = Evaluation::withoutGlobalScopes()
            ->with(['matiere', 'enseignant'])
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
            ->where('statut', '!=', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->get();

        if ($evaluationsNonPubliees->isNotEmpty()) {
            $liste = $evaluationsNonPubliees->map(function (Evaluation $eval): array {
                return [
                    'id' => $eval->id,
                    'type' => $eval->type?->value ?? $eval->type,
                    'titre' => $eval->titre,
                    'date_evaluation' => $eval->date_evaluation?->format('Y-m-d'),
                    'statut' => $eval->statut?->value ?? $eval->statut,
                    'matiere' => $eval->matiere?->libelle,
                ];
            })->all();

            throw ValidationException::withMessages([
                'evaluations' => [
                    'Impossible de générer les bulletins : des évaluations de la période ne sont pas encore publiées.',
                ],
                'evaluations_non_publiees' => $liste,
            ]);
        }
    }

    /**
     * Calcule le rang de chaque matière pour un élève donné en comparant les moyennes des élèves de la classe.
     *
     * @param  list<array<string, mixed>>  $elevesClasse
     * @return list<array<string, mixed>>
     */
    private function calculerRangsParMatiere(array $elevesClasse, int $eleveCibleId): array
    {
        // 1. Regrouper les moyennes par matiere_id : [matiere_id => [eleve_id => moyenne]]
        $moyennesParMatiere = [];
        $matieresEleveCible = [];

        foreach ($elevesClasse as $ligne) {
            $eleveId = (int) $ligne['eleve']['id'];
            foreach ($ligne['matieres'] as $matiere) {
                $matId = (int) $matiere['matiere_id'];
                $moy = $matiere['moyenne_matiere'] ?? $matiere['moyenne'] ?? null;
                if ($moy !== null) {
                    $moyennesParMatiere[$matId][$eleveId] = (float) $moy;
                }
                if ($eleveId === $eleveCibleId) {
                    $matieresEleveCible[$matId] = $matiere;
                    $matieresEleveCible[$matId]['moyenne'] = $moy;
                }
            }
        }

        // 2. Pour chaque matière de l'élève, calculer son rang dans la classe
        $resultats = [];
        foreach ($matieresEleveCible as $matId => $m) {
            $rang = null;
            $moy = $m['moyenne'] ?? null;
            if ($moy !== null && isset($moyennesParMatiere[$matId])) {
                $scores = $moyennesParMatiere[$matId];
                arsort($scores);

                $rangCourant = 1;
                $precedent = null;
                $index = 0;

                foreach ($scores as $id => $valeur) {
                    $index++;
                    if ($precedent !== null && $valeur < $precedent) {
                        $rangCourant = $index;
                    }
                    if ($id === $eleveCibleId) {
                        $rang = $rangCourant;
                        break;
                    }
                    $precedent = $valeur;
                }
            }

            $m['rang'] = $rang;
            $m['appreciation'] = $this->determinerAppreciationMatiere($moy);
            $resultats[] = $m;
        }

        return $resultats;
    }

    /**
     * Calcule le rang annuel d'un élève dans sa classe en ordonnant les moyennes annuelles de tous les élèves.
     */
    private function calculerRangAnnuelClasse(Classe $classe, AnneeScolaire $anneeScolaire, int $eleveCibleId): ?int
    {
        $inscriptions = Inscription::withoutGlobalScopes()
            ->with('eleve')
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->get();

        $moyennesParEleve = [];

        foreach ($inscriptions as $ins) {
            if ($ins->eleve) {
                $details = $this->moyenneService->calculerDetailsMoyenneAnnuelle($ins->eleve, $anneeScolaire);
                if ($details['moyenne_annuelle'] !== null) {
                    $moyennesParEleve[(int) $ins->eleve->id] = (float) $details['moyenne_annuelle'];
                }
            }
        }

        if (! isset($moyennesParEleve[$eleveCibleId])) {
            return null;
        }

        arsort($moyennesParEleve);

        $rangCourant = 1;
        $precedent = null;
        $index = 0;

        foreach ($moyennesParEleve as $id => $valeur) {
            $index++;
            if ($precedent !== null && $valeur < $precedent) {
                $rangCourant = $index;
            }
            if ($id === $eleveCibleId) {
                return $rangCourant;
            }
            $precedent = $valeur;
        }

        return null;
    }

    /**
     * Détermine la mention selon la moyenne générale.
     */
    private function determinerMention(?float $moyenne): ?string
    {
        if ($moyenne === null) {
            return null;
        }

        return match (true) {
            $moyenne >= 16.0 => 'Très Bien',
            $moyenne >= 14.0 => 'Bien',
            $moyenne >= 12.0 => 'Assez Bien',
            $moyenne >= 10.0 => 'Passable',
            $moyenne >= 8.0 => 'Insuffisant',
            default => 'Médiocre',
        };
    }

    /**
     * Détermine l'appréciation textuelle d'une matière.
     */
    private function determinerAppreciationMatiere(?float $moyenne): string
    {
        if ($moyenne === null) {
            return 'Non noté';
        }

        return match (true) {
            $moyenne >= 16.0 => 'Excellent travail',
            $moyenne >= 14.0 => 'Bon travail',
            $moyenne >= 12.0 => 'Assez bon travail',
            $moyenne >= 10.0 => 'Travail passable',
            $moyenne >= 8.0 => 'Résultats insuffisants',
            default => 'Travail très insuffisant',
        };
    }

    /**
     * Détermine la décision de fin d'année selon le seuil de passage configurable de l'établissement (défaut 10.00).
     */
    private function determinerDecisionAnnuelle(?float $moyenne, ?Etablissement $etablissement = null): ?string
    {
        if ($moyenne === null) {
            return null;
        }

        $seuil = (float) ($etablissement?->seuil_passage ?? 10.00);

        return $moyenne >= $seuil ? 'Passe en classe supérieure' : 'Redouble la classe';
    }
}
