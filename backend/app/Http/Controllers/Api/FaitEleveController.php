<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\FaitEleve;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FaitEleveController extends Controller
{
    /**
     * GET /api/eleves/{eleve}/faits
     * Chronologie des faits actuels sur un apprenant.
     * Les parents ne voient que les faits de leurs propres enfants marqués `visible_parent = true`.
     */
    public function index(Request $request, Eleve $eleve): JsonResponse
    {
        $user = $request->user();
        $estParent = $user && $user->hasRole(Role::PARENT);

        if ($estParent) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que le suivi de vos enfants.');
            }
        }

        $query = FaitEleve::withoutGlobalScopes()
            ->where('etablissement_id', $eleve->etablissement_id)
            ->where('eleve_id', $eleve->id)
            ->whereNull('deleted_at')
            ->with('auteur:id,name,role')
            ->orderByDesc('date_fait')
            ->orderByDesc('id');

        if ($estParent) {
            $query->where('visible_parent', true);
        }

        if ($request->filled('type') && in_array($request->query('type'), FaitEleve::TYPES, true)) {
            $query->where('type', $request->query('type'));
        }

        $faits = $query->get()->map(fn (FaitEleve $f) => $this->formatFait($f))->values();

        return response()->json([
            'data' => $faits,
        ]);
    }

    /**
     * POST /api/eleves/{eleve}/faits
     * Enregistre un nouveau fait actuel sur un apprenant.
     */
    public function store(Request $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validate([
            'date_fait' => ['required', 'date'],
            'type' => ['required', 'string', Rule::in(FaitEleve::TYPES)],
            'gravite' => ['required', 'string', Rule::in(FaitEleve::GRAVITES)],
            'titre' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'visible_parent' => ['sometimes', 'boolean'],
        ], [
            'date_fait.required' => 'La date du fait est obligatoire.',
            'titre.required' => 'Le titre du fait est obligatoire.',
            'description.required' => 'La description est obligatoire.',
        ]);

        $fait = FaitEleve::create([
            'etablissement_id' => $eleve->etablissement_id,
            'eleve_id' => $eleve->id,
            'auteur_user_id' => $request->user()?->id,
            'date_fait' => $validated['date_fait'],
            'type' => $validated['type'],
            'gravite' => $validated['gravite'],
            'titre' => $validated['titre'],
            'description' => $validated['description'],
            'visible_parent' => (bool) ($validated['visible_parent'] ?? false),
        ]);

        $fait->load('auteur:id,name,role');

        return response()->json([
            'message' => 'Fait enregistré avec succès sur la fiche de l\'apprenant.',
            'data' => $this->formatFait($fait),
        ], 201);
    }

    /**
     * PUT /api/eleves/{eleve}/faits/{fait}
     * Modifie un fait existant sur la fiche de l'apprenant.
     */
    public function update(Request $request, Eleve $eleve, FaitEleve $fait): JsonResponse
    {
        if ((int) $fait->eleve_id !== (int) $eleve->id) {
            abort(404, 'Fait introuvable pour cet apprenant.');
        }

        $validated = $request->validate([
            'date_fait' => ['sometimes', 'required', 'date'],
            'type' => ['sometimes', 'required', 'string', Rule::in(FaitEleve::TYPES)],
            'gravite' => ['sometimes', 'required', 'string', Rule::in(FaitEleve::GRAVITES)],
            'titre' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'visible_parent' => ['sometimes', 'boolean'],
        ]);

        $fait->update($validated);
        $fait->load('auteur:id,name,role');

        return response()->json([
            'message' => 'Fait mis à jour avec succès.',
            'data' => $this->formatFait($fait),
        ]);
    }

    /**
     * DELETE /api/eleves/{eleve}/faits/{fait}
     * Supprime un fait de la fiche de l'apprenant.
     */
    public function destroy(Eleve $eleve, FaitEleve $fait): JsonResponse
    {
        if ((int) $fait->eleve_id !== (int) $eleve->id) {
            abort(404, 'Fait introuvable pour cet apprenant.');
        }

        $fait->delete();

        return response()->json([
            'message' => 'Fait supprimé avec succès.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFait(FaitEleve $fait): array
    {
        return [
            'id' => $fait->id,
            'eleve_id' => $fait->eleve_id,
            'date_fait' => $fait->date_fait?->format('Y-m-d'),
            'type' => $fait->type,
            'gravite' => $fait->gravite,
            'titre' => $fait->titre,
            'description' => $fait->description,
            'visible_parent' => (bool) $fait->visible_parent,
            'auteur' => $fait->auteur ? [
                'id' => $fait->auteur->id,
                'name' => $fait->auteur->name,
                'role' => $fait->auteur->role instanceof Role ? $fait->auteur->role->value : $fait->auteur->role,
            ] : null,
            'created_at' => $fait->created_at?->toISOString(),
            'updated_at' => $fait->updated_at?->toISOString(),
        ];
    }
}
