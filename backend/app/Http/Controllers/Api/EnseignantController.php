<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnseignantRequest;
use App\Http\Requests\UpdateEnseignantRequest;
use App\Http\Resources\EnseignantResource;
use App\Models\Enseignant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnseignantController extends Controller
{
    /**
     * Liste paginée des enseignants avec recherche (nom, prénoms, téléphone, spécialité) et filtre actif.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $search = trim((string) $request->query('q', $request->query('search', '')));

        $query = Enseignant::query()->withCount('affectations');

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(telephone, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(specialite, \'\')) LIKE ?', [$like]);
            });
        }

        if ($request->filled('actif')) {
            $actif = filter_var($request->query('actif'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($actif !== null) {
                $query->where('actif', $actif);
            }
        }

        $enseignants = $query->orderBy('nom')
            ->orderBy('prenoms')
            ->paginate($perPage);

        $enseignants->setCollection(
            $enseignants->getCollection()->map(
                fn (Enseignant $enseignant): array => (new EnseignantResource($enseignant))->resolve($request)
            )
        );

        return response()->json($enseignants);
    }

    /**
     * Crée un enseignant et optionnellement son compte utilisateur (creer_compte = true)
     * en retournant le mot de passe temporaire une seule fois.
     */
    public function store(StoreEnseignantRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $creerCompte = (bool) ($validated['creer_compte'] ?? false);
        $motDePasseTemporaire = null;

        $enseignant = DB::transaction(function () use ($validated, $request, $creerCompte, &$motDePasseTemporaire): Enseignant {
            $etablissementId = $validated['etablissement_id'] ?? $request->user()?->etablissement_id;
            $userId = null;

            if ($creerCompte) {
                $motDePasseTemporaire = 'Ens-'.Str::random(10).'!';

                $user = User::create([
                    'name' => trim($validated['prenoms'].' '.$validated['nom']),
                    'email' => $validated['email'],
                    'password' => $motDePasseTemporaire,
                    'role' => Role::ENSEIGNANT,
                    'actif' => (bool) ($validated['actif'] ?? true),
                    'etablissement_id' => $etablissementId,
                ]);

                $userId = $user->id;
            }

            return Enseignant::create([
                'etablissement_id' => $etablissementId,
                'user_id' => $userId,
                'nom' => $validated['nom'],
                'prenoms' => $validated['prenoms'],
                'sexe' => $validated['sexe'],
                'telephone' => $validated['telephone'] ?? null,
                'email' => $validated['email'] ?? null,
                'specialite' => $validated['specialite'] ?? null,
                'date_embauche' => $validated['date_embauche'] ?? null,
                'actif' => (bool) ($validated['actif'] ?? true),
            ]);
        });

        $enseignant->loadCount('affectations');
        $payload = (new EnseignantResource($enseignant))->resolve($request);

        if ($motDePasseTemporaire !== null) {
            $payload['mot_de_passe_temporaire'] = $motDePasseTemporaire;
        }

        return response()->json($payload, 201);
    }

    /**
     * Affiche le détail d'un enseignant.
     */
    public function show(Request $request, Enseignant $enseignant): JsonResponse
    {
        $enseignant->load(['affectations.classe', 'affectations.matiere', 'affectations.anneeScolaire'])
            ->loadCount('affectations');

        return response()->json(
            (new EnseignantResource($enseignant))->resolve($request)
        );
    }

    /**
     * Met à jour un enseignant.
     */
    public function update(UpdateEnseignantRequest $request, Enseignant $enseignant): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($enseignant, $validated): void {
            $enseignant->update($validated);

            if (array_key_exists('actif', $validated) && $enseignant->user_id) {
                User::where('id', $enseignant->user_id)->update([
                    'actif' => (bool) $validated['actif'],
                ]);
            }
        });

        $enseignant->refresh()->loadCount('affectations');

        return response()->json(
            (new EnseignantResource($enseignant))->resolve($request)
        );
    }

    /**
     * Supprime (soft delete) un enseignant s'il n'a aucune affectation (sinon 409).
     */
    public function destroy(Enseignant $enseignant): JsonResponse
    {
        if ($enseignant->affectations()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer cet enseignant car il possède des affectations.',
            ], 409);
        }

        $enseignant->delete();

        return response()->json([
            'message' => 'Enseignant supprimé avec succès.',
        ]);
    }
}
