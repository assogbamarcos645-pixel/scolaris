<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\TypeEtablissement;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ElevePhotoTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private Eleve $eleveA;
    private User $directeurA;
    private User $enseignantA;
    private User $parentA;
    private User $directeurB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.default', 'public'));

        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-PHOTO',
            'email' => 'contact@ccpa-photo.bj',
            'statut' => true,
        ]);

        $this->eleveA = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00001',
            'nom' => 'ADANHODJE',
            'prenoms' => 'Romaric',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-04-12',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-photo.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-photo.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent CCPA',
            'email' => 'parent@ccpa-photo.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        // Établissement B
        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE,
            'code' => 'LB-PHOTO',
            'email' => 'contact@behanzin-photo.bj',
            'statut' => true,
        ]);

        $this->directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur Béhanzin',
            'email' => 'directeur@behanzin-photo.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);
    }

    public function test_directeur_peut_uploader_photo_valide_jpg(): void
    {
        Sanctum::actingAs($this->directeurA);

        $file = UploadedFile::fake()->image('avatar.jpg', 600, 800);

        $response = $this->postJson("/api/eleves/{$this->eleveA->id}/photo", [
            'photo' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('id', $this->eleveA->id);

        $this->assertNotNull($response->json('photo_path'));
        $this->assertNotNull($response->json('photo_url'));

        $this->eleveA->refresh();
        $this->assertNotNull($this->eleveA->photo_path);
        Storage::disk(config('filesystems.default', 'public'))->assertExists($this->eleveA->photo_path);
    }

    public function test_directeur_peut_uploader_photo_valide_png(): void
    {
        Sanctum::actingAs($this->directeurA);

        $file = UploadedFile::fake()->image('avatar.png', 400, 500);

        $response = $this->postJson("/api/eleves/{$this->eleveA->id}/photo", [
            'photo' => $file,
        ]);

        $response->assertStatus(200);

        $this->eleveA->refresh();
        $this->assertNotNull($this->eleveA->photo_path);
        $this->assertStringEndsWith('.png', $this->eleveA->photo_path);
        Storage::disk(config('filesystems.default', 'public'))->assertExists($this->eleveA->photo_path);
    }

    public function test_refus_fichier_non_image(): void
    {
        Sanctum::actingAs($this->directeurA);

        $file = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');

        $response = $this->postJson("/api/eleves/{$this->eleveA->id}/photo", [
            'photo' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_refus_fichier_trop_volumineux(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 3 Mo > 2 Mo
        $file = UploadedFile::fake()->image('heavy.jpg')->size(3000);

        $response = $this->postJson("/api/eleves/{$this->eleveA->id}/photo", [
            'photo' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_remplacement_photo_supprime_ancienne(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Première photo
        $file1 = UploadedFile::fake()->image('photo1.jpg', 300, 300);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file1])->assertStatus(200);
        $this->eleveA->refresh();
        $path1 = $this->eleveA->photo_path;
        Storage::disk(config('filesystems.default', 'public'))->assertExists($path1);

        // Deuxième photo
        $file2 = UploadedFile::fake()->image('photo2.png', 300, 300);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file2])->assertStatus(200);
        $this->eleveA->refresh();
        $path2 = $this->eleveA->photo_path;

        $this->assertNotEquals($path1, $path2);
        Storage::disk(config('filesystems.default', 'public'))->assertMissing($path1);
        Storage::disk(config('filesystems.default', 'public'))->assertExists($path2);
    }

    public function test_suppression_photo(): void
    {
        Sanctum::actingAs($this->directeurA);

        $file = UploadedFile::fake()->image('photo.jpg', 300, 300);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file])->assertStatus(200);
        $this->eleveA->refresh();
        $path = $this->eleveA->photo_path;
        Storage::disk(config('filesystems.default', 'public'))->assertExists($path);

        // Suppression
        $resDelete = $this->deleteJson("/api/eleves/{$this->eleveA->id}/photo");
        $resDelete->assertStatus(200);

        $this->eleveA->refresh();
        $this->assertNull($this->eleveA->photo_path);
        Storage::disk(config('filesystems.default', 'public'))->assertMissing($path);
    }

    public function test_enseignant_et_parent_ont_403_sur_upload_photo(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 300, 300);

        Sanctum::actingAs($this->enseignantA);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file])->assertStatus(403);
        $this->deleteJson("/api/eleves/{$this->eleveA->id}/photo")->assertStatus(403);

        Sanctum::actingAs($this->parentA);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file])->assertStatus(403);
        $this->deleteJson("/api/eleves/{$this->eleveA->id}/photo")->assertStatus(403);
    }

    public function test_isolation_multi_etablissement_photo(): void
    {
        Sanctum::actingAs($this->directeurB);

        $file = UploadedFile::fake()->image('photo.jpg', 300, 300);
        $this->postJson("/api/eleves/{$this->eleveA->id}/photo", ['photo' => $file])->assertStatus(404);
        $this->deleteJson("/api/eleves/{$this->eleveA->id}/photo")->assertStatus(404);
    }
}
