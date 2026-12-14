<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\AnneeScolaire;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(
        private readonly CaptchaService $captchaService
    ) {}

    /**
     * Retourne la configuration publique d'authentification (CAPTCHA actif / site_key).
     */
    public function config(): JsonResponse
    {
        return response()->json([
            'captcha' => $this->captchaService->configurationPublique(),
        ]);
    }

    /**
     * Authentifie un utilisateur (CAPTCHA + mot de passe + challenge 2FA si activée).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (! $this->captchaService->verifier($request->input('captcha_token'), $request->ip())) {
            return response()->json([
                'message' => 'La vérification anti-bot (CAPTCHA) a échoué. Veuillez réessayer.',
                'errors' => [
                    'captcha_token' => ['Vérification anti-bot invalide ou expirée.'],
                ],
            ], 422);
        }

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

        // Si la 2FA TOTP est activée, ne pas encore émettre de token Sanctum
        if ($user->aDoubleAuthentificationActive()) {
            $challengeToken = Str::random(64);
            $ttl = (int) config('security.two_factor.challenge_ttl_seconds', 300);

            Cache::put("2fa_challenge:{$challengeToken}", $user->id, $ttl);

            return response()->json([
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'message' => 'Veuillez saisir votre code de double authentification à 6 chiffres.',
            ], 200);
        }

        return $this->emettreReponseConnexion($user);
    }

    /**
     * Émet le token Sanctum et la réponse utilisateur formatée.
     */
    public function emettreReponseConnexion(User $user): JsonResponse
    {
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
     * Modifie le mot de passe de l'utilisateur authentifié après vérification du mot de passe actuel.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Le mot de passe actuel est obligatoire.',
            'password.required' => 'Le nouveau mot de passe est obligatoire.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.',
                'errors' => [
                    'current_password' => ['Le mot de passe actuel est incorrect.'],
                ],
            ], 422);
        }

        $user->update(['password' => $validated['password']]);

        return response()->json([
            'message' => 'Mot de passe mis à jour avec succès.',
        ]);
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
     * Formate les informations utilisateur avec établissement, année courante, permissions RBAC et statut 2FA.
     *
     * @return array<string, mixed>
     */
    public function formaterUtilisateur(User $user): array
    {
        $roleEnum = $user->role instanceof Role
            ? $user->role
            : Role::tryFrom((string) $user->role);

        $roleValue = $roleEnum?->value ?? (string) $user->role;
        $requiredRoles = (array) config('security.two_factor.required_roles', []);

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
            'role' => $roleValue,
            'role_label' => $roleEnum?->label() ?? $roleValue,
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
            'two_factor_enabled' => $user->aDoubleAuthentificationActive(),
            'two_factor_required' => in_array($roleValue, $requiredRoles, true),
        ];
    }
}
