<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PersonnelController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    /**
     * Retourne la matrice complète des rôles et permissions.
     */
    public function rolesPermissions(): JsonResponse
    {
        return response()->json([
            'data' => $this->permissionService->matriceComplete(),
        ]);
    }

    /**
     * Liste le personnel d'encadrement de l'établissement (ou filtré par etablissement_id pour l'admin).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $rolesEncadrement = array_map(static fn (Role $r): string => $r->value, Role::rolesEncadrement());

        $query = User::with('etablissement')
            ->whereIn('role', $rolesEncadrement)
            ->orderBy('role')
            ->orderBy('name');

        if ($user->hasRole(Role::ADMIN)) {
            if ($request->filled('etablissement_id')) {
                $query->where('etablissement_id', (int) $request->input('etablissement_id'));
            }
        } else {
            $query->where('etablissement_id', $user->etablissement_id);
        }

        if ($request->filled('role')) {
            $query->where('role', (string) $request->input('role'));
        }

        $membres = $query->paginate((int) $request->input('per_page', 25));

        $membres->getCollection()->transform(fn (User $m): array => $this->formaterMembre($m));

        return response()->json($membres);
    }

    /**
     * Crée un membre de l'équipe de direction / encadrement (Directeur, Directeur adjoint,
     * Censeur, Censeur adjoint, Surveillant, Surveillant adjoint, Préfet de discipline).
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $rolesAutorises = array_map(static fn (Role $r): string => $r->value, Role::rolesEncadrement());

        // Seul l'admin peut créer un compte Directeur titulaire ou choisir un autre établissement
        if (! $user->hasRole(Role::ADMIN)) {
            $rolesAutorises = array_values(array_diff($rolesAutorises, [Role::DIRECTEUR->value]));
        }

        $permissionsValides = array_map(static fn (Permission $p): string => $p->value, Permission::cases());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'string', Rule::in($rolesAutorises)],
            'etablissement_id' => [$user->hasRole(Role::ADMIN) ? 'required' : 'nullable', 'integer', 'exists:etablissements,id'],
            'actif' => ['sometimes', 'boolean'],
            'permissions_custom' => ['nullable', 'array'],
            'permissions_custom.*' => ['string', Rule::in($permissionsValides)],
        ], [
            'name.required' => 'Le nom complet est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'role.in' => 'Ce rôle n\'est pas autorisé pour votre niveau d\'accès.',
            'etablissement_id.required' => 'L\'établissement est obligatoire.',
        ]);

        $etablissementId = $user->hasRole(Role::ADMIN)
            ? (int) $validated['etablissement_id']
            : (int) $user->etablissement_id;

        if (! Etablissement::where('id', $etablissementId)->exists()) {
            return response()->json(['message' => 'Établissement introuvable.'], 404);
        }

        $membre = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'etablissement_id' => $etablissementId,
            'actif' => $validated['actif'] ?? true,
            'permissions_custom' => $validated['permissions_custom'] ?? null,
        ]);

        $membre->load('etablissement');

        return response()->json([
            'message' => 'Membre de l\'équipe créé avec succès.',
            'data' => $this->formaterMembre($membre),
        ], 201);
    }

    /**
     * Met à jour un membre de l'équipe de direction / encadrement (rôle, statut actif, mot de passe, permissions).
     */
    public function update(Request $request, User $personnel): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole(Role::ADMIN) && (int) $personnel->etablissement_id !== (int) $user->etablissement_id) {
            return response()->json(['message' => 'Membre introuvable.'], 404);
        }

        if (! $user->hasRole(Role::ADMIN) && $personnel->hasRole(Role::DIRECTEUR)) {
            return response()->json([
                'message' => 'Seul un administrateur peut modifier le compte d\'un directeur.',
            ], 403);
        }

        $rolesAutorises = array_map(static fn (Role $r): string => $r->value, Role::rolesEncadrement());
        if (! $user->hasRole(Role::ADMIN)) {
            $rolesAutorises = array_values(array_diff($rolesAutorises, [Role::DIRECTEUR->value]));
        }

        $permissionsValides = array_map(static fn (Permission $p): string => $p->value, Permission::cases());

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($personnel->id)],
            'password' => ['sometimes', 'nullable', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['sometimes', 'string', Rule::in($rolesAutorises)],
            'actif' => ['sometimes', 'boolean'],
            'permissions_custom' => ['sometimes', 'nullable', 'array'],
            'permissions_custom.*' => ['string', Rule::in($permissionsValides)],
        ]);

        if (array_key_exists('password', $validated) && empty($validated['password'])) {
            unset($validated['password']);
        }

        $personnel->update($validated);
        $personnel->load('etablissement');

        return response()->json([
            'message' => 'Membre mis à jour avec succès.',
            'data' => $this->formaterMembre($personnel),
        ]);
    }

    /**
     * Désactive un compte du personnel d'encadrement (évite la suppression destructive).
     */
    public function destroy(Request $request, User $personnel): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole(Role::ADMIN) && (int) $personnel->etablissement_id !== (int) $user->etablissement_id) {
            return response()->json(['message' => 'Membre introuvable.'], 404);
        }

        if (! $user->hasRole(Role::ADMIN) && $personnel->hasRole(Role::DIRECTEUR)) {
            return response()->json([
                'message' => 'Seul un administrateur peut désactiver le compte d\'un directeur.',
            ], 403);
        }

        if ($personnel->id === $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas désactiver votre propre compte.'], 422);
        }

        $personnel->update(['actif' => false]);
        $personnel->tokens()->delete();

        return response()->json([
            'message' => 'Compte désactivé avec succès.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formaterMembre(User $membre): array
    {
        $roleEnum = $membre->role instanceof Role
            ? $membre->role
            : Role::tryFrom((string) $membre->role);

        return [
            'id' => $membre->id,
            'name' => $membre->name,
            'email' => $membre->email,
            'role' => $roleEnum?->value ?? (string) $membre->role,
            'role_label' => $roleEnum?->label() ?? (string) $membre->role,
            'actif' => (bool) $membre->actif,
            'etablissement_id' => $membre->etablissement_id,
            'etablissement_nom' => $membre->etablissement?->nom,
            'permissions_custom' => $membre->permissions_custom,
            'permissions' => $membre->effectivePermissions(),
            'created_at' => $membre->created_at?->toISOString(),
        ];
    }
}
