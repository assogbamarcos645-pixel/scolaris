<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChantiersFinalisationTest extends TestCase
{
    use RefreshDatabase;

    public function test_utilisateur_peut_changer_son_mot_de_passe(): void
    {
        $user = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'password' => 'AncienMotDePasse123!',
        ]);

        Sanctum::actingAs($user);

        // Mauvais mot de passe actuel -> 422
        $this->postJson('/api/password/change', [
            'current_password' => 'MauvaisPass!',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ])->assertStatus(422);

        // Bon mot de passe actuel -> 200 et hash mis à jour
        $this->postJson('/api/password/change', [
            'current_password' => 'AncienMotDePasse123!',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NouveauMotDePasse456!', (string) $user->fresh()->password));
    }

    public function test_photo_eleve_est_persistee_en_base_de_donnees(): void
    {
        Storage::fake('public');

        $etab = Etablissement::create([
            'nom' => 'CEG Akpakpa',
            'type' => 'ceg',
            'code' => 'CEG-AKP-PHOTO',
            'actif' => true,
        ]);
        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-88001',
            'nom' => 'SOGLO',
            'prenoms' => 'Benoît',
            'sexe' => 'M',
            'date_naissance' => '2013-03-10',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($directeur);

        $file = UploadedFile::fake()->image('portrait.jpg', 200, 260);
        $res = $this->post("/api/eleves/{$eleve->id}/photo", ['photo' => $file]);
        $res->assertOk();

        $eleve->refresh();
        $this->assertNotNull($eleve->photo_data);
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $eleve->photoDataUri());
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $res->json('photo_url'));

        // Suppression nettoie aussi la base
        $this->deleteJson("/api/eleves/{$eleve->id}/photo")->assertOk();
        $this->assertNull($eleve->fresh()->photo_data);
        $this->assertNull($eleve->fresh()->photoDataUri());
    }
}
