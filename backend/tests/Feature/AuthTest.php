<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_utilisateur_actif_peut_se_connecter_et_obtenir_un_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user.test@scolaris.test',
            'password' => 'MotDePasseDeTest123!',
            'role' => Role::ADMIN,
            'actif' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user.test@scolaris.test',
            'password' => 'MotDePasseDeTest123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role'],
            ])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'user.test@scolaris.test')
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_echec_de_connexion_avec_identifiants_incorrects_renvoie_422(): void
    {
        User::factory()->create([
            'email' => 'user.test@scolaris.test',
            'password' => 'MotDePasseDeTest123!',
            'role' => Role::ADMIN,
            'actif' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user.test@scolaris.test',
            'password' => 'MauvaisMotDePasse',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Identifiants incorrects.',
            ]);
    }

    public function test_echec_de_connexion_si_compte_inactif_renvoie_403(): void
    {
        User::factory()->create([
            'email' => 'inactif@scolaris.test',
            'password' => 'Secret123!',
            'role' => Role::ENSEIGNANT,
            'actif' => false,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'inactif@scolaris.test',
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(403);
    }

    public function test_me_et_logout_fonctionnent_avec_token_sanctum(): void
    {
        $user = User::factory()->create([
            'email' => 'directeur@scolaris.test',
            'password' => 'Directeur2026!',
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        $token = $user->createToken('auth_token', [Role::DIRECTEUR->value])->plainTextToken;

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me');

        $meResponse->assertOk()
            ->assertJsonPath('email', 'directeur@scolaris.test')
            ->assertJsonPath('role', 'directeur');

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout');

        $logoutResponse->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
