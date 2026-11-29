<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEtablissementRequest;
use App\Http\Requests\UpdateEtablissementRequest;
use App\Models\Etablissement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtablissementController extends Controller
{
    /**
     * Liste paginée des établissements.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $etablissements = Etablissement::query()
            ->orderBy('nom')
            ->paginate($perPage);

        return response()->json($etablissements);
    }

    /**
     * Crée un nouvel établissement.
     */
    public function store(StoreEtablissementRequest $request): JsonResponse
    {
        $etablissement = Etablissement::create($request->validated());

        return response()->json($etablissement->fresh(), 201);
    }

    /**
     * Affiche le détail d'un établissement.
     */
    public function show(Etablissement $etablissement): JsonResponse
    {
        return response()->json($etablissement);
    }

    /**
     * Met à jour un établissement existant.
     */
    public function update(UpdateEtablissementRequest $request, Etablissement $etablissement): JsonResponse
    {
        $etablissement->update($request->validated());

        return response()->json($etablissement->fresh());
    }

    /**
     * Supprime (soft delete) un établissement.
     */
    public function destroy(Etablissement $etablissement): JsonResponse
    {
        $etablissement->delete();

        return response()->json([
            'message' => 'Établissement supprimé avec succès.',
        ]);
    }
}
