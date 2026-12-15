<?php

namespace App\Services;

use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Enums\TypeEvaluation;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\FaitEleve;
use App\Models\Note;
use Illuminate\Support\Facades\Storage;

class DashboardEleveService
{
    /**
     * Retourne toutes les données autorisées pour le tableau de bord d'un élève connecté.
     *
     * @return array<string, mixed>
     */
    public function tableauDeBord(Eleve $eleve): array
    {
        $etabId = (int) $eleve->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $inscription = $eleve->inscriptions()
            ->withoutGlobalScopes()
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['classe.niveau', 'classe.professeurPrincipal'])
            ->latest('id')
            ->first();

        $classe = $inscription?->classe;

        // 1. Bulletins publiés uniquement (les brouillons / validés sont invisibles à l'élève)
        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('statut', StatutBulletin::PUBLIE->value)
            ->whereNull('deleted_at')
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->with('periode')
            ->orderByDesc('publie_le')
            ->orderByDesc('id')
            ->get();

        $bulletinsData = $bulletins->map(function (Bulletin $b) {
            $snap = $b->snapshot ?? [];

            return [
                'id' => $b->id,
                'periode' => $b->periode?->libelle ?? 'Annuel',
                'periode_id' => $b->periode_id,
                'moyenne_generale' => isset($snap['moyenne_generale'])
                    ? (float) $snap['moyenne_generale']
                    : (isset($snap['moyenne_annuelle']) ? (float) $snap['moyenne_annuelle'] : null),
                'rang' => $snap['rang'] ?? $snap['rang_annuel'] ?? null,
                'effectif' => $snap['effectif'] ?? null,
                'decision' => $b->decision ?? ($snap['decision'] ?? null),
                'appreciation' => $b->appreciation_generale ?? null,
                'lien_pdf' => "/api/bulletins/{$b->id}/pdf",
                'publie_le' => $b->publie_le?->format('Y-m-d'),
            ];
        })->values()->all();

        $dernierBulletin = $bulletinsData[0] ?? null;

        $evolutionMoyennes = $bulletins->reverse()->values()->map(fn (Bulletin $b) => [
            'periode' => $b->periode?->libelle ?? 'Annuel',
            'moyenne' => isset($b->snapshot['moyenne_generale'])
                ? (float) $b->snapshot['moyenne_generale']
                : (isset($b->snapshot['moyenne_annuelle']) ? (float) $b->snapshot['moyenne_annuelle'] : null),
        ])->filter(fn ($item) => $item['moyenne'] !== null)->values()->all();

        // 2. Notes publiées uniquement (interrogations & devoirs)
        $notes = $this->notesPubliees($eleve, null, 40);

        // 3. Assiduité (absences & retards)
        $absencesQuery = Absence::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->whereNull('deleted_at');

        $absencesList = (clone $absencesQuery)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $totalAbsences = $absencesList->where('type', TypeAbsence::ABSENCE)->count();
        $absencesNj = $absencesList->where('type', TypeAbsence::ABSENCE)->where('justifiee', false)->count();
        $absencesJ = $absencesList->where('type', TypeAbsence::ABSENCE)->where('justifiee', true)->count();
        $retards = $absencesList->where('type', TypeAbsence::RETARD)->count();

        // 4. Faits partagés (visible_parent = true uniquement)
        $faits = FaitEleve::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('visible_parent', true)
            ->whereNull('deleted_at')
            ->orderByDesc('date_fait')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (FaitEleve $f) => [
                'id' => $f->id,
                'date_fait' => $f->date_fait?->format('Y-m-d'),
                'type' => $f->type,
                'gravite' => $f->gravite,
                'titre' => $f->titre,
                'description' => $f->description,
            ])->values()->all();

        $photoUrl = $eleve->photoDataUri()
            ?? ($eleve->photo_path ? Storage::url($eleve->photo_path) : null);

        return [
            'eleve' => [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
                'sexe' => $eleve->sexe instanceof \BackedEnum ? $eleve->sexe->value : (string) $eleve->sexe,
                'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
                'lieu_naissance' => $eleve->lieu_naissance,
                'adresse' => $eleve->adresse,
                'photo_url' => $photoUrl,
                'classe' => $classe ? [
                    'id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'serie' => $classe->serie,
                    'niveau' => $classe->niveau?->libelle,
                    'professeur_principal' => $classe->professeurPrincipal
                        ? trim($classe->professeurPrincipal->prenoms.' '.$classe->professeurPrincipal->nom)
                        : null,
                ] : null,
            ],
            'annee_scolaire' => $annee ? [
                'id' => $annee->id,
                'libelle' => $annee->libelle,
                'regime' => $annee->regime,
            ] : null,
            'dernier_bulletin' => $dernierBulletin,
            'bulletins' => $bulletinsData,
            'evolution_moyennes' => $evolutionMoyennes,
            'notes_recentes' => array_slice($notes, 0, 12),
            'total_notes_publiees' => count($notes),
            'assiduite' => [
                'total_absences' => $totalAbsences,
                'non_justifiees' => $absencesNj,
                'justifiees' => $absencesJ,
                'retards' => $retards,
                'recentes' => $absencesList->take(10)->map(fn (Absence $a) => [
                    'id' => $a->id,
                    'date' => $a->date?->format('Y-m-d'),
                    'type' => $a->type instanceof \BackedEnum ? $a->type->value : (string) $a->type,
                    'justifiee' => (bool) $a->justifiee,
                    'duree_minutes' => $a->duree_minutes,
                    'motif' => $a->motif,
                ])->values()->all(),
            ],
            'faits' => $faits,
        ];
    }

    /**
     * Liste des notes publiées (jamais les brouillons) de l'élève, filtrables par période.
     *
     * @return list<array<string, mixed>>
     */
    public function notesPubliees(Eleve $eleve, ?int $periodeId = null, int $limit = 100): array
    {
        $query = Note::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->whereHas('evaluation', function ($q) use ($periodeId): void {
                $q->withoutGlobalScopes()
                    ->where('statut', 'publiee')
                    ->whereNull('deleted_at')
                    ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value]);
                if ($periodeId) {
                    $q->where('periode_id', $periodeId);
                }
            })
            ->with(['evaluation' => fn ($q) => $q->withoutGlobalScopes()->with(['matiere' => fn ($m) => $m->withoutGlobalScopes(), 'periode' => fn ($p) => $p->withoutGlobalScopes()])])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $query->map(function (Note $n) {
            $ev = $n->evaluation;
            $typeVal = $ev?->type instanceof \BackedEnum ? $ev->type->value : (string) ($ev?->type ?? '');

            return [
                'id' => $n->id,
                'valeur' => $n->valeur !== null ? (float) $n->valeur : null,
                'bareme' => (float) ($ev?->bareme ?? 20),
                'absent' => (bool) $n->absent,
                'appreciation' => $n->observation,
                'evaluation_titre' => $ev?->titre ?? 'Évaluation',
                'evaluation_type' => $typeVal,
                'date_evaluation' => $ev?->date_evaluation?->format('Y-m-d'),
                'matiere_id' => $ev?->matiere_id,
                'matiere' => $ev?->matiere?->libelle ?? 'Matière',
                'periode_id' => $ev?->periode_id,
                'periode' => $ev?->periode?->libelle ?? '-',
            ];
        })->values()->all();
    }
}
