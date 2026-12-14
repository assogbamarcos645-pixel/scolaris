<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAffectationRequest;
use App\Http\Resources\AffectationResource;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AffectationController extends Controller
{
    /**
     * Liste des affectations filtrable par annee_scolaire_id, classe_id, enseignant_id, matiere_id.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Affectation::query()->with(['enseignant', 'classe', 'matiere', 'anneeScolaire']);

        foreach (['annee_scolaire_id', 'classe_id', 'enseignant_id', 'matiere_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, (int) $request->query($filter));
            }
        }

        $affectations = $query->orderBy('classe_id')
            ->orderBy('matiere_id')
            ->paginate($perPage);

        $affectations->setCollection(
            $affectations->getCollection()->map(
                fn (Affectation $affectation): array => (new AffectationResource($affectation))->resolve($request)
            )
        );

        return response()->json($affectations);
    }

    /**
     * Crée une affectation enseignant / classe / matière / année scolaire.
     */
    public function store(StoreAffectationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if ($request->boolean('ajouter_au_programme')) {
            $classe = Classe::withoutGlobalScopes()->find((int) $validated['classe_id']);
            if ($classe) {
                $serieVal = ! empty($classe->serie) ? $classe->serie : null;
                $existsQuery = DB::table('matiere_niveau')
                    ->where('niveau_id', $classe->niveau_id)
                    ->where('matiere_id', (int) $validated['matiere_id']);

                if ($serieVal === null) {
                    $existsQuery->whereNull('serie');
                } else {
                    $existsQuery->where('serie', $serieVal);
                }

                if (! $existsQuery->exists()) {
                    $now = now();
                    DB::table('matiere_niveau')->insert([
                        'niveau_id' => $classe->niveau_id,
                        'matiere_id' => (int) $validated['matiere_id'],
                        'serie' => $serieVal,
                        'coefficient' => (float) ($validated['coefficient'] ?? 1),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        $affectation = Affectation::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'annee_scolaire_id' => $validated['annee_scolaire_id'],
            'enseignant_id' => $validated['enseignant_id'],
            'classe_id' => $validated['classe_id'],
            'matiere_id' => $validated['matiere_id'],
        ]);

        $affectation->load(['enseignant', 'classe', 'matiere', 'anneeScolaire']);

        return response()->json(
            (new AffectationResource($affectation))->resolve($request),
            201
        );
    }

    /**
     * Supprime une affectation.
     */
    public function destroy(Affectation $affectation): JsonResponse
    {
        $affectation->delete();

        return response()->json([
            'message' => 'Affectation supprimée avec succès.',
        ]);
    }

    /**
     * Retourne uniquement les affectations de l'enseignant connecté pour l'année courante,
     * avec classe, matière et l'indicateur est_professeur_principal.
     */
    public function mesAffectations(Request $request): JsonResponse
    {
        $user = $request->user();

        $enseignant = Enseignant::where('user_id', $user?->id)->first();
        if (! $enseignant) {
            return response()->json([
                'data' => [],
            ]);
        }

        $anneeCourante = AnneeScolaire::where('est_courante', true)->first();
        if (! $anneeCourante) {
            return response()->json([
                'data' => [],
            ]);
        }

        $affectations = Affectation::query()
            ->with(['classe', 'matiere', 'anneeScolaire'])
            ->where('enseignant_id', $enseignant->id)
            ->where('annee_scolaire_id', $anneeCourante->id)
            ->orderBy('classe_id')
            ->orderBy('matiere_id')
            ->get();

        $resolved = $affectations->map(
            fn (Affectation $affectation): array => (new AffectationResource($affectation))->resolve($request)
        )->values();

        return response()->json([
            'data' => $resolved,
        ]);
    }
}
