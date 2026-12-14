<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Http\Controllers\Controller;
use App\Http\Requests\AppelAbsenceRequest;
use App\Http\Requests\JustifierAbsenceRequest;
use App\Http\Requests\StoreAbsenceRequest;
use App\Http\Resources\AbsenceResource;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Services\AbsenceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AbsenceController extends Controller
{
    public function __construct(
        private readonly AbsenceService $absenceService
    ) {}

    /**
     * POST /api/absences
     * Saisie unitaire d'une absence ou d'un retard.
     * Rôles : directeur, admin, enseignant affecté à la classe.
     */
    public function store(StoreAbsenceRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $classe = Classe::findOrFail((int) $validated['classe_id']);
        $this->verifierAutorisationSaisie($user, $classe);

        $eleve = Eleve::where('etablissement_id', $classe->etablissement_id)
            ->findOrFail((int) $validated['eleve_id']);

        $date = Carbon::parse($validated['date'])->format('Y-m-d');
        $periode = $this->determinerPeriodeValide($classe, $date);

        $this->verifierInscriptionActive($eleve, $classe, $date);

        if (! empty($validated['matiere_id'])) {
            Matiere::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail((int) $validated['matiere_id']);
        }

        $absence = Absence::create([
            'etablissement_id' => $classe->etablissement_id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'periode_id' => $periode->id,
            'date' => $date,
            'type' => $validated['type'],
            'duree_minutes' => $validated['type'] === TypeAbsence::RETARD->value
                ? ($validated['duree_minutes'] ?? null)
                : null,
            'matiere_id' => $validated['matiere_id'] ?? null,
            'justifiee' => false,
            'motif' => $validated['motif'] ?? null,
            'saisi_par_user_id' => $user->id,
        ]);

        $absence->load(['eleve', 'classe', 'periode', 'matiere']);

        $this->absenceService->verifierEtNotifierSeuil($eleve, $periode, $absence);

        return (new AbsenceResource($absence))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /api/classes/{classe}/absences/appel
     * Saisie en masse de l'appel d'une date pour une classe.
     * Rôles : directeur, admin, enseignant affecté à la classe.
     */
    public function appel(AppelAbsenceRequest $request, Classe $classe): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $this->verifierAutorisationSaisie($user, $classe);

        $date = Carbon::parse($validated['date'])->format('Y-m-d');
        $periode = $this->determinerPeriodeValide($classe, $date);

        $matiereId = null;
        if (! empty($validated['matiere_id'])) {
            $matiere = Matiere::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail((int) $validated['matiere_id']);
            $matiereId = $matiere->id;
        }

        $eleveIds = array_values(array_unique(array_map(fn ($item) => (int) $item['eleve_id'], $validated['absences'])));
        $elevesById = Eleve::where('etablissement_id', $classe->etablissement_id)
            ->whereIn('id', $eleveIds)
            ->get()
            ->keyBy('id');

        $inscriptionsActivesIds = Inscription::where('etablissement_id', $classe->etablissement_id)
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereIn('eleve_id', $eleveIds)
            ->pluck('eleve_id')
            ->flip();

        $enregistrees = DB::transaction(function () use ($validated, $classe, $periode, $date, $matiereId, $user, $elevesById, $inscriptionsActivesIds) {
            $liste = [];

            foreach ($validated['absences'] as $item) {
                $eleveId = (int) $item['eleve_id'];
                $eleve = $elevesById->get($eleveId);
                if (! $eleve) {
                    abort(404, "Élève #{$eleveId} introuvable dans cet établissement.");
                }

                if (! $inscriptionsActivesIds->has($eleveId)) {
                    $this->verifierInscriptionActive($eleve, $classe, $date);
                }

                $absence = Absence::create([
                    'etablissement_id' => $classe->etablissement_id,
                    'eleve_id' => $eleve->id,
                    'classe_id' => $classe->id,
                    'periode_id' => $periode->id,
                    'date' => $date,
                    'type' => $item['type'],
                    'duree_minutes' => $item['type'] === TypeAbsence::RETARD->value
                        ? ($item['duree_minutes'] ?? null)
                        : null,
                    'matiere_id' => $matiereId,
                    'justifiee' => false,
                    'motif' => $item['motif'] ?? null,
                    'saisi_par_user_id' => $user->id,
                ]);

                $liste[] = $absence;
            }

            return $liste;
        });

        $absencesModels = Absence::whereIn('id', array_column($enregistrees, 'id'))
            ->with(['eleve', 'classe', 'periode', 'matiere'])
            ->get();

        foreach ($absencesModels as $abs) {
            if ($abs->eleve && $abs->periode) {
                $this->absenceService->verifierEtNotifierSeuil($abs->eleve, $abs->periode, $abs);
            }
        }

        return response()->json([
            'message' => count($enregistrees) . ' absence(s) / retard(s) enregistré(s) avec succès pour l\'appel.',
            'count' => count($enregistrees),
            'data' => AbsenceResource::collection($absencesModels),
        ], 201);
    }

    /**
     * GET /api/classes/{classe}/absences?periode_id=&date=
     * Liste des absences d'une classe avec filtres et totaux.
     * Rôles : directeur, admin, enseignant affecté.
     */
    public function parClasse(Request $request, Classe $classe): JsonResponse
    {
        $user = $request->user();
        $this->verifierAutorisationSaisie($user, $classe);

        $query = Absence::where('classe_id', $classe->id)
            ->with(['eleve', 'classe', 'periode', 'matiere']);

        if ($request->filled('periode_id')) {
            $query->where('periode_id', (int) $request->query('periode_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->query('date'));
        }

        $absences = $query->orderByDesc('date')->orderByDesc('id')->get();

        $totaux = null;
        if ($request->filled('periode_id')) {
            $periode = Periode::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail((int) $request->query('periode_id'));
            $totaux = $this->absenceService->totauxClasse($classe, $periode);
        }

        return response()->json([
            'classe_id' => $classe->id,
            'absences' => AbsenceResource::collection($absences),
            'totaux' => $totaux,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/absences?periode_id=
     * Liste des absences d'un élève.
     * Rôles : directeur, admin, parent (limité à ses enfants).
     */
    public function parEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez consulter que les absences de vos propres enfants.',
                ], 403);
            }
        }

        $query = Absence::where('eleve_id', $eleve->id)
            ->with(['classe', 'periode', 'matiere']);

        if ($request->filled('periode_id')) {
            $query->where('periode_id', (int) $request->query('periode_id'));
        }

        $absences = $query->orderByDesc('date')->orderByDesc('id')->get();

        $totaux = null;
        if ($request->filled('periode_id')) {
            $periode = Periode::where('etablissement_id', $eleve->etablissement_id)
                ->findOrFail((int) $request->query('periode_id'));
            $totaux = $this->absenceService->totauxEleve($eleve, $periode);
        }

        return response()->json([
            'eleve_id' => $eleve->id,
            'absences' => AbsenceResource::collection($absences),
            'totaux' => $totaux,
        ]);
    }

    /**
     * PATCH /api/absences/{id}/justifier
     * Justifie une absence ou un retard avec un motif obligatoire.
     * Rôles : directeur et admin uniquement.
     */
    public function justifier(JustifierAbsenceRequest $request, Absence $absence): JsonResponse
    {
        $validated = $request->validated();

        $absence->update([
            'justifiee' => true,
            'motif' => $validated['motif'],
        ]);

        return response()->json([
            'message' => 'Absence / retard justifié avec succès.',
            'data' => new AbsenceResource($absence->fresh(['eleve', 'classe', 'periode', 'matiere'])),
        ]);
    }

    /**
     * DELETE /api/absences/{id}
     * Supprime une absence (soft delete).
     * Rôles : directeur et admin uniquement.
     */
    public function destroy(Absence $absence): JsonResponse
    {
        $absence->delete();

        return response()->json([
            'message' => 'Absence / retard supprimé avec succès.',
        ]);
    }

    /**
     * Vérifie que l'utilisateur a le droit de saisir des absences pour cette classe.
     */
    private function verifierAutorisationSaisie($user, Classe $classe): void
    {
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $estAffecte = $enseignant && Affectation::where('enseignant_id', $enseignant->id)
                ->where('classe_id', $classe->id)
                ->exists();

            if (! $estAffecte) {
                abort(response()->json([
                    'message' => 'Accès refusé. Vous n\'êtes pas affecté à cette classe.',
                ], 403));
            }
        }
    }

    /**
     * Détermine la période valide couvrant la date spécifiée pour la classe.
     */
    private function determinerPeriodeValide(Classe $classe, string $date): Periode
    {
        // 1. Année scolaire de la classe
        $anneeScolaire = AnneeScolaire::where('etablissement_id', $classe->etablissement_id)
            ->find($classe->annee_scolaire_id);

        if (! $anneeScolaire || ! $anneeScolaire->est_courante) {
            abort(response()->json([
                'message' => 'L\'année scolaire associée à cette classe n\'est pas l\'année en cours ou est clôturée.',
                'errors' => [
                    'date' => ['Impossible de saisir une absence pour une année scolaire clôturée ou non active.'],
                ],
            ], 422));
        }

        // 2. Période couvrant la date
        $periode = Periode::where('etablissement_id', $classe->etablissement_id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->whereDate('date_debut', '<=', $date)
            ->whereDate('date_fin', '>=', $date)
            ->first();

        if (! $periode) {
            abort(response()->json([
                'message' => 'Aucune période scolaire ne couvre la date spécifiée pour cette classe.',
                'errors' => [
                    'date' => ['La date saisie n\'est couverte par aucune période scolaire de l\'année en cours.'],
                ],
            ], 422));
        }

        return $periode;
    }

    /**
     * Vérifie que l'élève a une inscription active dans la classe à cette date.
     */
    private function verifierInscriptionActive(Eleve $eleve, Classe $classe, string $date): void
    {
        $estInscrit = Inscription::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereDate('date_inscription', '<=', $date)
            ->whereNull('deleted_at')
            ->exists();

        if (! $estInscrit) {
            abort(response()->json([
                'message' => 'L\'élève ne possède pas d\'inscription active dans cette classe à la date indiquée.',
                'errors' => [
                    'eleve_id' => ['L\'élève n\'est pas inscrit activement dans cette classe à cette date.'],
                ],
            ], 422));
        }
    }
}
