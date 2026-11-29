<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreParentRequest;
use App\Http\Requests\UpdateParentRequest;
use App\Http\Resources\ParentResource;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    /**
     * Liste paginée des parents avec recherche par nom, prénoms ou téléphone.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $search = trim((string) $request->query('q', $request->query('search', '')));

        $query = ParentEleve::query()->with('eleves');

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(telephone) LIKE ?', [$like]);
            });
        }

        $parents = $query->orderBy('nom')
            ->orderBy('prenoms')
            ->paginate($perPage);

        $parents->setCollection(
            $parents->getCollection()->map(
                fn (ParentEleve $parent): array => (new ParentResource($parent))->resolve($request)
            )
        );

        return response()->json($parents);
    }

    /**
     * Crée une fiche parent.
     */
    public function store(StoreParentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $parent = ParentEleve::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'user_id' => $validated['user_id'] ?? null,
            'nom' => $validated['nom'],
            'prenoms' => $validated['prenoms'],
            'telephone' => $validated['telephone'],
            'email' => $validated['email'] ?? null,
            'profession' => $validated['profession'] ?? null,
            'adresse' => $validated['adresse'] ?? null,
        ]);

        return response()->json(
            (new ParentResource($parent->fresh(['eleves'])))->resolve($request),
            201
        );
    }

    /**
     * Affiche le détail d'un parent avec ses élèves rattachés.
     */
    public function show(Request $request, ParentEleve $parent): JsonResponse
    {
        return response()->json(
            (new ParentResource($parent->load('eleves')))->resolve($request)
        );
    }

    /**
     * Met à jour un parent.
     */
    public function update(UpdateParentRequest $request, ParentEleve $parent): JsonResponse
    {
        $parent->update($request->validated());

        return response()->json(
            (new ParentResource($parent->fresh(['eleves'])))->resolve($request)
        );
    }

    /**
     * Supprime (soft delete) un parent.
     */
    public function destroy(ParentEleve $parent): JsonResponse
    {
        $parent->delete();

        return response()->json([
            'message' => 'Parent supprimé avec succès.',
        ]);
    }
}
