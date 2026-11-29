<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClasseRequest;
use App\Http\Requests\UpdateClasseRequest;
use App\Http\Requests\UpdateProfesseurPrincipalRequest;
use App\Models\Classe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClasseController extends Controller
{
    /**
     * Liste paginée des classes de l'établissement (filtrable par annee_scolaire_id et niveau_id).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Classe::query()->with(['anneeScolaire', 'niveau', 'professeurPrincipal']);

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        if ($request->filled('niveau_id')) {
            $query->where('niveau_id', (int) $request->query('niveau_id'));
        }

        $classes = $query->orderBy('libelle')->paginate($perPage);

        return response()->json($classes);
    }

    /**
     * Crée une classe.
     */
    public function store(StoreClasseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $classe = Classe::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'annee_scolaire_id' => $validated['annee_scolaire_id'],
            'niveau_id' => $validated['niveau_id'],
            'libelle' => $validated['libelle'],
            'effectif_max' => $validated['effectif_max'] ?? null,
        ]);

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']), 201);
    }

    /**
     * Affiche le détail d'une classe.
     */
    public function show(Classe $classe): JsonResponse
    {
        return response()->json($classe->load(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }

    /**
     * Met à jour une classe.
     */
    public function update(UpdateClasseRequest $request, Classe $classe): JsonResponse
    {
        $classe->update($request->validated());

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }

    /**
     * Supprime (soft delete) une classe.
     */
    public function destroy(Classe $classe): JsonResponse
    {
        $classe->delete();

        return response()->json([
            'message' => 'Classe supprimée avec succès.',
        ]);
    }

    /**
     * Désigne ou retire (null) le professeur principal d'une classe.
     */
    public function updateProfesseurPrincipal(UpdateProfesseurPrincipalRequest $request, Classe $classe): JsonResponse
    {
        $validated = $request->validated();

        $classe->update([
            'professeur_principal_id' => $validated['professeur_principal_id'],
        ]);

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }
}
