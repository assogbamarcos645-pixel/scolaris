<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaisirNotesMasseRequest;
use App\Http\Resources\NoteHistoriqueResource;
use App\Http\Resources\NoteResource;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Services\AuditService;
use App\Services\NoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoteController extends Controller
{
    public function __construct(
        private readonly NoteService $noteService
    ) {}

    /**
     * GET /api/evaluations/{evaluation}/notes
     * Liste des élèves inscrits actifs de la classe avec leur note (même ceux sans note encore).
     */
    public function indexParEvaluation(Request $request, Evaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        $this->noteService->verifierDroitLectureEvaluation($evaluation, $user);

        $grille = $this->noteService->getGrilleNotes($evaluation);

        return response()->json([
            'evaluation_id' => $evaluation->id,
            'bareme' => (float) $evaluation->bareme,
            'statut' => $evaluation->statut instanceof StatutEvaluation ? $evaluation->statut->value : $evaluation->statut,
            'data' => $grille,
        ]);
    }

    /**
     * PUT /api/evaluations/{evaluation}/notes
     * Saisie en masse des notes d'une évaluation (transactionnelle).
     */
    public function saisirEnMasse(SaisirNotesMasseRequest $request, Evaluation $evaluation): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $notes = $this->noteService->saisirEnMasse(
            $evaluation,
            $validated['notes'],
            $user,
            $validated['motif'] ?? null
        );

        AuditService::enregistrer(
            action: 'note.saisie_masse',
            entiteType: 'note',
            entiteId: $evaluation->id,
            resume: sprintf(
                'Saisie/modification de %d note(s) pour "%s"%s',
                count($validated['notes']),
                $evaluation->titre,
                ! empty($validated['motif']) ? ' — Motif : ' . $validated['motif'] : ''
            ),
            details: [
                'evaluation_id' => $evaluation->id,
                'nb_notes' => count($validated['notes']),
                'motif' => $validated['motif'] ?? null,
            ],
            user: $user,
            etablissementId: (int) $evaluation->etablissement_id
        );

        $resolved = $notes->map(
            fn (Note $note): array => (new NoteResource($note))->resolve($request)
        )->values();

        return response()->json([
            'evaluation_id' => $evaluation->id,
            'data' => $resolved,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/notes?periode_id=
     * Notes publiées d'un élève (parent : uniquement ses propres enfants via eleve_parent ; directeur et admin).
     */
    public function notesPublieesParEleve(Request $request, Eleve $eleve): JsonResponse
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
                    'message' => 'Accès refusé. Vous ne pouvez consulter que les notes de vos propres enfants.',
                ], 403);
            }
        }

        $query = Note::query()
            ->with(['evaluation.matiere', 'evaluation.periode', 'evaluation.classe', 'evaluation.enseignant'])
            ->where('eleve_id', $eleve->id)
            ->whereHas('evaluation', function ($q) use ($request, $eleve): void {
                $q->withoutGlobalScopes()
                    ->where('etablissement_id', $eleve->etablissement_id)
                    ->where('statut', StatutEvaluation::PUBLIEE->value)
                    ->whereNull('deleted_at');

                if ($request->filled('periode_id')) {
                    $q->where('periode_id', (int) $request->query('periode_id'));
                }
            })
            ->orderByDesc('id');

        $notes = $query->get()->map(
            fn (Note $note): array => (new NoteResource($note))->resolve($request)
        )->values();

        return response()->json([
            'eleve_id' => $eleve->id,
            'data' => $notes,
        ]);
    }

    /**
     * GET /api/notes/{note}/historique
     * Historique des modifications d'une note (directeur, admin).
     */
    public function historique(Request $request, int $noteId): JsonResponse
    {
        $user = $request->user();

        $note = Note::with('evaluation')->findOrFail($noteId);
        $evaluation = Evaluation::findOrFail($note->evaluation_id);

        if ($user && ! $user->hasRole(Role::ADMIN) && (int) $evaluation->etablissement_id !== (int) $user->etablissement_id) {
            abort(404);
        }

        $historiques = $note->historiques()
            ->with('auteurModification')
            ->get()
            ->map(fn ($hist): array => (new NoteHistoriqueResource($hist))->resolve($request))
            ->values();

        return response()->json([
            'note_id' => $note->id,
            'data' => $historiques,
        ]);
    }
}
