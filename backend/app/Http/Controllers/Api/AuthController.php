<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\AnneeScolaire;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authentifie un utilisateur et génère un token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::with('etablissement')->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Identifiants incorrects.',
            ], 422);
        }

        if (! $user->actif) {
            return response()->json([
                'message' => 'Ce compte est désactivé.',
            ], 403);
        }

        $roleValue = $user->role instanceof Role
            ? $user->role->value
            : (string) $user->role;

        $token = $user->createToken('auth_token', [$roleValue])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->formaterUtilisateur($user),
        ]);
    }

    /**
     * Retourne les informations de l'utilisateur authentifié.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('etablissement');

        return response()->json($this->formaterUtilisateur($user));
    }

    /**
     * Révoque le token Sanctum courant de l'utilisateur.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    /**
     * Formate les informations utilisateur avec établissement, année courante et permissions RBAC.
     *
     * @return array<string, mixed>
     */
    private function formaterUtilisateur(User $user): array
    {
        $roleEnum = $user->role instanceof Role
            ? $user->role
            : Role::tryFrom((string) $user->role);

        $anneeCourante = null;
        if ($user->etablissement_id) {
            $annee = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $user->etablissement_id)
                ->where('est_courante', true)
                ->first();

            if ($annee) {
                $anneeCourante = [
                    'id' => $annee->id,
                    'libelle' => $annee->libelle,
                    'date_debut' => $annee->date_debut?->format('Y-m-d'),
                    'date_fin' => $annee->date_fin?->format('Y-m-d'),
                    'regime' => $annee->regime instanceof \BackedEnum ? $annee->regime->value : $annee->regime,
                    'est_courante' => (bool) $annee->est_courante,
                ];
            }
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $roleEnum?->value ?? (string) $user->role,
            'role_label' => $roleEnum?->label() ?? (string) $user->role,
            'actif' => (bool) $user->actif,
            'etablissement_id' => $user->etablissement_id,
            'etablissement' => $user->etablissement ? [
                'id' => $user->etablissement->id,
                'nom' => $user->etablissement->nom,
                'code' => $user->etablissement->code,
                'type' => $user->etablissement->type instanceof \BackedEnum
                    ? $user->etablissement->type->value
                    : $user->etablissement->type,
            ] : null,
            'annee_courante' => $anneeCourante,
            'permissions' => $user->effectivePermissions(),
        ];
    }
}
