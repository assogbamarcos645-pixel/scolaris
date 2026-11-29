<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNiveauRequest;
use App\Http\Requests\SyncNiveauMatieresRequest;
use App\Http\Requests\UpdateNiveauRequest;
use App\Models\Niveau;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NiveauController extends Controller
{
    /**
     * Liste paginée des niveaux de l'établissement.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $niveaux = Niveau::query()
            ->with('matieres')
            ->orderBy('ordre')
            ->orderBy('libelle')
            ->paginate($perPage);

        return response()->json($niveaux);
    }

    /**
     * Crée un niveau scolaire.
     */
    public function store(StoreNiveauRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $niveau = Niveau::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'libelle' => $validated['libelle'],
            'ordre' => $validated['ordre'],
        ]);

        return response()->json($niveau->fresh(['matieres']), 201);
    }

    /**
     * Affiche le détail d'un niveau avec ses matières et coefficients.
     */
    public function show(Niveau $niveau): JsonResponse
    {
        return response()->json($niveau->load('matieres'));
    }

    /**
     * Met à jour un niveau scolaire.
     */
    public function update(UpdateNiveauRequest $request, Niveau $niveau): JsonResponse
    {
        $niveau->update($request->validated());

        return response()->json($niveau->fresh(['matieres']));
    }

    /**
     * Supprime un niveau s'il n'est pas utilisé par des classes ou rattaché à des matières.
     */
    public function destroy(Niveau $niveau): JsonResponse
    {
        if ($niveau->estUtilise()) {
            return response()->json([
                'message' => 'Impossible de supprimer ce niveau car il est déjà utilisé par des classes ou des matières.',
            ], 422);
        }

        $niveau->delete();

        return response()->json([
            'message' => 'Niveau supprimé avec succès.',
        ]);
    }

    /**
     * Synchronise les matières d'un niveau avec leurs coefficients.
     */
    public function syncMatieres(SyncNiveauMatieresRequest $request, Niveau $niveau): JsonResponse
    {
        $validated = $request->validated();

        $syncPayload = [];
        foreach ($validated['matieres'] as $item) {
            $syncPayload[(int) $item['matiere_id']] = [
                'coefficient' => $item['coefficient'],
            ];
        }

        $niveau->matieres()->sync($syncPayload);

        return response()->json($niveau->fresh(['matieres']));
    }
}
