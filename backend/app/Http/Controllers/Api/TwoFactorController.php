<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TotpService $totpService,
        private readonly AuthController $authController
    ) {}

    /**
     * Retourne le statut 2FA de l'utilisateur connecté.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $recoveryCount = 0;

        if ($user->two_factor_recovery_codes) {
            try {
                $codes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
                $recoveryCount = is_array($codes) ? count($codes) : 0;
            } catch (\Throwable) {
                $recoveryCount = 0;
            }
        }

        return response()->json([
            'enabled' => $user->aDoubleAuthentificationActive(),
            'confirmed_at' => $user->two_factor_confirmed_at?->toISOString(),
            'recovery_codes_remaining' => $recoveryCount,
        ]);
    }

    /**
     * Initie l'activation de la 2FA : génère un secret chiffré et un QR code SVG à scanner.
     */
    public function setup(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->aDoubleAuthentificationActive()) {
            return response()->json([
                'message' => 'La double authentification est déjà activée sur votre compte.',
            ], 422);
        }

        $secret = $this->totpService->genererSecret();
        $otpAuthUri = $this->totpService->genererOtpAuthUri($user->email, $secret);
        $qrCodeSvg = $this->totpService->genererQrCodeDataUri($otpAuthUri);

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'secret' => $secret,
            'otpauth_uri' => $otpAuthUri,
            'qr_code_svg' => $qrCodeSvg,
            'message' => 'Scannez ce QR code avec Google Authenticator ou Authy puis saisissez le code à 6 chiffres.',
        ]);
    }

    /**
     * Confirme l'activation de la 2FA en vérifiant un premier code TOTP, et génère 8 codes de secours.
     */
    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Veuillez saisir le code à 6 chiffres affiché par votre application.',
        ]);

        $user = $request->user();

        if (empty($user->two_factor_secret)) {
            return response()->json([
                'message' => 'Aucune configuration 2FA en attente. Veuillez d\'abord lancer l\'activation.',
            ], 422);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);

        if (! $this->totpService->verifierCode($secret, $validated['code'])) {
            return response()->json([
                'message' => 'Code de vérification invalide ou expiré.',
                'errors' => [
                    'code' => ['Le code à 6 chiffres est incorrect.'],
                ],
            ], 422);
        }

        $codes = $this->totpService->genererCodesSecours(8);

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($codes['hashed'])),
        ])->save();

        return response()->json([
            'message' => 'Double authentification activée avec succès. Conservez précieusement vos codes de secours.',
            'recovery_codes' => $codes['plain'],
        ]);
    }

    /**
     * Vérifie le challenge 2FA (code TOTP à 6 chiffres ou code de secours) et émet le token Sanctum.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string'],
        ], [
            'challenge_token.required' => 'Jeton de session temporaire manquant.',
            'code.required' => 'Veuillez saisir votre code à 6 chiffres ou un code de secours.',
        ]);

        $cacheKey = "2fa_challenge:{$validated['challenge_token']}";
        $userId = Cache::get($cacheKey);

        if (! $userId) {
            return response()->json([
                'message' => 'La session de vérification 2FA a expiré. Veuillez vous reconnecter.',
            ], 422);
        }

        $user = User::with('etablissement')->find($userId);

        if (! $user || ! $user->actif || ! $user->aDoubleAuthentificationActive()) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Compte introuvable ou inactif.',
            ], 403);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        $codeInput = trim($validated['code']);
        $valide = $this->totpService->verifierCode($secret, $codeInput);

        // Si le code TOTP n'est pas valide, tenter un code de secours à usage unique
        if (! $valide && $user->two_factor_recovery_codes) {
            $hashedCodes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
            if (is_array($hashedCodes)) {
                $resultat = $this->totpService->consommerCodeSecours($codeInput, $hashedCodes);
                if ($resultat['valid']) {
                    $valide = true;
                    $user->forceFill([
                        'two_factor_recovery_codes' => Crypt::encryptString(json_encode($resultat['remaining'])),
                    ])->save();
                }
            }
        }

        if (! $valide) {
            return response()->json([
                'message' => 'Code de double authentification invalide.',
                'errors' => [
                    'code' => ['Code incorrect ou expiré.'],
                ],
            ], 422);
        }

        Cache::forget($cacheKey);

        return $this->authController->emettreReponseConnexion($user);
    }

    /**
     * Désactive la 2FA après vérification du mot de passe actuel.
     */
    public function disable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Veuillez saisir votre mot de passe actuel pour confirmer.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Mot de passe incorrect.',
                'errors' => [
                    'password' => ['Le mot de passe actuel est incorrect.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'message' => 'Double authentification désactivée.',
        ]);
    }

    /**
     * Régénère 8 nouveaux codes de secours après confirmation du mot de passe.
     */
    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! $user->aDoubleAuthentificationActive()) {
            return response()->json([
                'message' => 'La double authentification n\'est pas activée sur ce compte.',
            ], 422);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Mot de passe incorrect.',
            ], 422);
        }

        $codes = $this->totpService->genererCodesSecours(8);

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($codes['hashed'])),
        ])->save();

        return response()->json([
            'message' => 'Nouveaux codes de secours générés.',
            'recovery_codes' => $codes['plain'],
        ]);
    }

    /**
     * Permet à l'Admin ou au Directeur de réinitialiser la 2FA d'un membre ayant perdu son téléphone.
     */
    public function resetForUser(Request $request, User $personnel): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole(Role::ADMIN) && (int) $personnel->etablissement_id !== (int) $user->etablissement_id) {
            return response()->json(['message' => 'Utilisateur introuvable.'], 404);
        }

        $personnel->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $personnel->tokens()->delete();

        return response()->json([
            'message' => 'Double authentification réinitialisée pour ce compte.',
        ]);
    }
}
