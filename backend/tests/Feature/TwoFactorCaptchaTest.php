<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\Etablissement;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TwoFactorCaptchaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_captcha_turnstile_bloque_si_invalide_et_autorise_si_valide(): void
    {
        config([
            'security.captcha.driver' => 'turnstile',
            'security.captcha.site_key' => 'test-site-key',
            'security.captcha.secret_key' => 'test-secret-key',
        ]);

        $user = User::factory()->create([
            'email' => 'dir.captcha@scolaris.bj',
            'password' => 'Secret1234!',
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        // 1. Config publique expose site_key mais jamais secret_key
        $this->getJson('/api/auth/config')
            ->assertOk()
            ->assertJsonPath('captcha.enabled', true)
            ->assertJsonPath('captcha.driver', 'turnstile')
            ->assertJsonPath('captcha.site_key', 'test-site-key')
            ->assertJsonMissing(['secret_key']);

        // 2. Sans token CAPTCHA -> 422
        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Secret1234!',
        ])->assertStatus(422)->assertJsonValidationErrors(['captcha_token']);

        // 3. Token CAPTCHA valide simulé auprès de Cloudflare -> 200
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Secret1234!',
            'captcha_token' => 'valid-turnstile-token',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_parcours_complet_2fa_activation_login_challenge_et_code_secours(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        config(['security.captcha.secret_key' => '']);

        $user = User::factory()->create([
            'email' => 'dir.2fa@scolaris.bj',
            'password' => 'Secret1234!',
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        Sanctum::actingAs($user);

        // 1. Setup 2FA -> génère secret et QR code SVG
        $setup = $this->postJson('/api/2fa/setup');
        $setup->assertOk()->assertJsonStructure(['secret', 'otpauth_uri', 'qr_code_svg']);
        $secret = $setup->json('secret');

        // 2. Confirmation avec mauvais code -> 422
        $this->postJson('/api/2fa/confirm', ['code' => '000000'])->assertStatus(422);

        // 3. Confirmation avec bon code TOTP -> 200 + 8 codes de secours
        $totp = app(TotpService::class);
        $validCode = $totp->calculerCode($secret);

        $confirm = $this->postJson('/api/2fa/confirm', ['code' => $validCode]);
        $confirm->assertOk()->assertJsonCount(8, 'recovery_codes');
        $recoveryCodes = $confirm->json('recovery_codes');

        // 4. Connexion avec 2FA active -> retourne requires_2fa + challenge_token (PAS de token Sanctum)
        $loginRes = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Secret1234!',
        ]);

        $loginRes->assertOk()
            ->assertJsonPath('requires_2fa', true)
            ->assertJsonStructure(['requires_2fa', 'challenge_token'])
            ->assertJsonMissing(['token']);

        $challengeToken = $loginRes->json('challenge_token');

        // 5. Vérification avec mauvais code -> 422
        $this->postJson('/api/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => '999999',
        ])->assertStatus(422);

        // 6. Vérification avec code TOTP valide -> 200 + token Sanctum
        $verifyRes = $this->postJson('/api/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => $totp->calculerCode($secret),
        ]);

        $verifyRes->assertOk()
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.two_factor_enabled', true);

        // 7. Rejouer le même challenge_token -> 422 (usage unique)
        $this->postJson('/api/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => $totp->calculerCode($secret),
        ])->assertStatus(422);

        // 8. Connexion via code de secours (usage unique)
        $login2 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Secret1234!',
        ])->assertOk();

        $this->postJson('/api/2fa/verify', [
            'challenge_token' => $login2->json('challenge_token'),
            'code' => $recoveryCodes[0],
        ])->assertOk()->assertJsonStructure(['token']);

        // Statut affiche 7 codes restants
        Sanctum::actingAs($user->fresh());
        $this->getJson('/api/2fa/status')
            ->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('recovery_codes_remaining', 7);

        // 9. Désactivation avec mot de passe
        $this->postJson('/api/2fa/disable', ['password' => 'Secret1234!'])->assertOk();
        $this->assertFalse($user->fresh()->aDoubleAuthentificationActive());
    }

    public function test_directeur_peut_reinitialiser_2fa_d_un_membre_de_son_etablissement_uniquement(): void
    {
        $etabA = Etablissement::create(['nom' => 'CEG A', 'type' => TypeEtablissement::CEG, 'code' => '2FA-A']);
        $etabB = Etablissement::create(['nom' => 'CEG B', 'type' => TypeEtablissement::CEG, 'code' => '2FA-B']);

        $dirA = User::factory()->create(['role' => Role::DIRECTEUR, 'etablissement_id' => $etabA->id]);
        $censeurA = User::factory()->create([
            'role' => Role::CENSEUR,
            'etablissement_id' => $etabA->id,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $censeurB = User::factory()->create([
            'role' => Role::CENSEUR,
            'etablissement_id' => $etabB->id,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);

        Sanctum::actingAs($dirA);

        // Réinitialisation autorisée dans son établissement
        $this->postJson("/api/personnel/{$censeurA->id}/reset-2fa")->assertOk();
        $this->assertFalse($censeurA->fresh()->aDoubleAuthentificationActive());

        // Isolation : refusée (404) sur un autre établissement
        $this->postJson("/api/personnel/{$censeurB->id}/reset-2fa")->assertStatus(404);
        $this->assertTrue($censeurB->fresh()->aDoubleAuthentificationActive());
    }
}
