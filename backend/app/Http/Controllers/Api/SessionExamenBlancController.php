<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSessionExamenBlancRequest;
use App\Http\Requests\UpdateSessionExamenBlancRequest;
use App\Http\Resources\SessionExamenBlancResource;
use App\Models\AnneeScolaire;
use App\Models\SessionExamenBlanc;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SessionExamenBlancController extends Controller
{
    /**
     * Liste paginée des sessions d'examens blancs.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = SessionExamenBlanc::query()
            ->with(['anneeScolaire'])
            ->withCount('evaluations');

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        $sessions = $query->orderByDesc('date_debut')->paginate($perPage);

        return SessionExamenBlancResource::collection($sessions);
    }

    /**
     * Crée une session d'examen blanc.
     */
    public function store(StoreSessionExamenBlancRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $etablissementId = $validated['etablissement_id'] ?? $user?->etablissement_id;

        $anneeScolaireId = $validated['annee_scolaire_id'] ?? null;
        if (! $anneeScolaireId) {
            $anneeCourante = AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('est_courante', true)
                ->first();
            $anneeScolaireId = $anneeCourante?->id;
        }

        if (! $anneeScolaireId) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée pour cet établissement.',
            ], 422);
        }

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $etablissementId,
            'annee_scolaire_id' => $anneeScolaireId,
            'nom' => $validated['nom'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'] ?? null,
        ]);

        return (new SessionExamenBlancResource($session->load('anneeScolaire')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Affiche une session d'examen blanc.
     */
    public function show(SessionExamenBlanc $sessions_examens_blanc): SessionExamenBlancResource
    {
        return new SessionExamenBlancResource($sessions_examens_blanc->load(['anneeScolaire', 'evaluations']));
    }

    /**
     * Met à jour une session d'examen blanc.
     */
    public function update(UpdateSessionExamenBlancRequest $request, SessionExamenBlanc $sessions_examens_blanc): SessionExamenBlancResource
    {
        $sessions_examens_blanc->update($request->validated());

        return new SessionExamenBlancResource($sessions_examens_blanc->fresh(['anneeScolaire']));
    }

    /**
     * Supprime une session d'examen blanc.
     */
    public function destroy(SessionExamenBlanc $sessions_examens_blanc): JsonResponse
    {
        $sessions_examens_blanc->delete();

        return response()->json([
            'message' => 'Session d\'examen blanc supprimée avec succès.',
        ]);
    }
}
