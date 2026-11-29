<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMatiereRequest;
use App\Http\Requests\UpdateMatiereRequest;
use App\Models\Matiere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatiereController extends Controller
{
    /**
     * Liste paginée des matières de l'établissement.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $matieres = Matiere::query()
            ->with('niveaux')
            ->orderBy('libelle')
            ->paginate($perPage);

        return response()->json($matieres);
    }

    /**
     * Crée une matière.
     */
    public function store(StoreMatiereRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $matiere = Matiere::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'libelle' => $validated['libelle'],
            'code' => $validated['code'] ?? null,
        ]);

        return response()->json($matiere->fresh(['niveaux']), 201);
    }

    /**
     * Affiche le détail d'une matière.
     */
    public function show(Matiere $matiere): JsonResponse
    {
        return response()->json($matiere->load('niveaux'));
    }

    /**
     * Met à jour une matière.
     */
    public function update(UpdateMatiereRequest $request, Matiere $matiere): JsonResponse
    {
        $matiere->update($request->validated());

        return response()->json($matiere->fresh(['niveaux']));
    }

    /**
     * Supprime une matière si elle n'est pas rattachée à un niveau.
     */
    public function destroy(Matiere $matiere): JsonResponse
    {
        if ($matiere->estUtilisee()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette matière car elle est déjà utilisée dans un ou plusieurs niveaux.',
            ], 422);
        }

        $matiere->delete();

        return response()->json([
            'message' => 'Matière supprimée avec succès.',
        ]);
    }
}
