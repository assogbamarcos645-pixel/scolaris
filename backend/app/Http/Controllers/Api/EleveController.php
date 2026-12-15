<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttachParentToEleveRequest;
use App\Http\Requests\StoreEleveRequest;
use App\Http\Requests\UpdateEleveRequest;
use App\Http\Resources\EleveResource;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EleveController extends Controller
{
    /**
     * Liste paginée des élèves avec recherche par nom, prénoms ou matricule.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $search = trim((string) $request->query('q', $request->query('search', '')));

        $query = Eleve::query()->with(['parents', 'inscriptionCourante.classe.niveau']);

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(matricule, \'\')) LIKE ?', [$like]);
            });
        }

        $eleves = $query->orderBy('nom')
            ->orderBy('prenoms')
            ->paginate($perPage);

        $eleves->setCollection(
            $eleves->getCollection()->map(
                fn (Eleve $eleve): array => (new EleveResource($eleve))->resolve($request)
            )
        );

        return response()->json($eleves);
    }

    /**
     * Crée un élève.
     */
    public function store(StoreEleveRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $eleve = Eleve::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'matricule' => $validated['matricule'] ?? null,
            'nom' => $validated['nom'],
            'prenoms' => $validated['prenoms'],
            'sexe' => $validated['sexe'],
            'date_naissance' => $validated['date_naissance'],
            'lieu_naissance' => $validated['lieu_naissance'],
            'adresse' => $validated['adresse'] ?? null,
            'photo_path' => $validated['photo_path'] ?? null,
        ]);

        return response()->json(
            (new EleveResource($eleve->fresh(['parents', 'inscriptionCourante.classe.niveau'])))->resolve($request),
            201
        );
    }

    /**
     * Affiche le détail d'un élève avec ses parents et son inscription courante.
     */
    public function show(Request $request, Eleve $eleve): JsonResponse
    {
        return response()->json(
            (new EleveResource($eleve->load(['parents', 'inscriptionCourante.classe.niveau'])))->resolve($request)
        );
    }

    /**
     * Met à jour un élève.
     */
    public function update(UpdateEleveRequest $request, Eleve $eleve): JsonResponse
    {
        $eleve->update($request->validated());

        return response()->json(
            (new EleveResource($eleve->fresh(['parents', 'inscriptionCourante.classe.niveau'])))->resolve($request)
        );
    }

    /**
     * Supprime (soft delete) un élève.
     */
    public function destroy(Eleve $eleve): JsonResponse
    {
        $eleve->delete();

        return response()->json([
            'message' => 'Élève supprimé avec succès.',
        ]);
    }

    /**
     * Rattache un parent à un élève (ou met à jour le lien/contact principal).
     * Garantit un seul contact principal par élève.
     */
    public function attachParent(AttachParentToEleveRequest $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validated();
        $parentId = (int) $validated['parent_id'];
        $estContactPrincipal = (bool) ($validated['est_contact_principal'] ?? false);

        DB::transaction(function () use ($eleve, $parentId, $validated, $estContactPrincipal): void {
            if ($estContactPrincipal) {
                DB::table('eleve_parent')
                    ->where('eleve_id', $eleve->id)
                    ->where('parent_id', '!=', $parentId)
                    ->update(['est_contact_principal' => false]);
            }

            $eleve->parents()->syncWithoutDetaching([
                $parentId => [
                    'lien' => $validated['lien'],
                    'est_contact_principal' => $estContactPrincipal,
                ],
            ]);
        });

        return response()->json(
            (new EleveResource($eleve->fresh(['parents', 'inscriptionCourante.classe.niveau'])))->resolve($request)
        );
    }

    /**
     * Détache un parent d'un élève.
     */
    public function detachParent(Request $request, Eleve $eleve, ParentEleve $parent): JsonResponse
    {
        if ($parent->etablissement_id !== $eleve->etablissement_id) {
            return response()->json([
                'message' => 'Ce parent n\'appartient pas au même établissement que l\'élève.',
            ], 404);
        }

        $eleve->parents()->detach($parent->id);

        return response()->json(
            (new EleveResource($eleve->fresh(['parents', 'inscriptionCourante.classe.niveau'])))->resolve($request)
        );
    }

    /**
     * POST /api/eleves/{eleve}/compte-utilisateur
     * Crée et associe un compte de connexion (rôle eleve) pour cet apprenant.
     */
    public function creerCompteUtilisateur(Request $request, Eleve $eleve): JsonResponse
    {
        if ($eleve->user_id) {
            return response()->json([
                'message' => 'Cet élève dispose déjà d\'un compte d\'accès.',
            ], 422);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        ]);

        $user = DB::transaction(function () use ($eleve, $validated): User {
            $u = User::create([
                'name' => trim($eleve->prenoms.' '.$eleve->nom),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'role' => Role::ELEVE,
                'etablissement_id' => $eleve->etablissement_id,
                'actif' => true,
            ]);

            $eleve->update(['user_id' => $u->id]);

            return $u;
        });

        return response()->json([
            'message' => 'Compte élève créé avec succès.',
            'compte' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => Role::ELEVE->value,
            ],
            'eleve' => (new EleveResource($eleve->fresh(['parents', 'inscriptionCourante.classe.niveau', 'user'])))->resolve($request),
        ], 201);
    }
}
