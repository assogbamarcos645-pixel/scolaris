<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtablissementLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_directeur_peut_televerser_et_supprimer_le_logo_de_son_etablissement(): void
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Sainte-Rita',
            'type' => 'ceg',
            'code' => 'CEG-SR-LOGO',
            'actif' => true,
        ]);
        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);

        Sanctum::actingAs($directeur);

        $svgContent = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64" fill="#0f4c3a"/></svg>';
        $file = UploadedFile::fake()->createWithContent('insigne.svg', $svgContent);

        $res = $this->post('/api/etablissement/logo', ['logo' => $file]);
        $res->assertOk()
            ->assertJsonPath('data.etablissement_id', $etab->id);

        $logoUrl = $res->json('data.logo_url');
        $this->assertNotNull($logoUrl);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $logoUrl);

        $etab->refresh();
        $this->assertSame($logoUrl, $etab->logo_url);

        // Vérifie que l'export PDF de synthèse fonctionne avec le logo incrusté
        $pdfRes = $this->get('/api/dashboard/directeur/export/pdf');
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Suppression du logo
        $del = $this->deleteJson('/api/etablissement/logo');
        $del->assertOk()->assertJsonPath('data.logo_url', null);
        $this->assertNull($etab->fresh()->logo_url);
    }

    public function test_enseignant_ne_peut_pas_modifier_le_logo(): void
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Test Logo',
            'type' => 'ceg',
            'code' => 'CEG-TEST-LOGO',
            'actif' => true,
        ]);
        $enseignant = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);

        Sanctum::actingAs($enseignant);

        $file = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $this->post('/api/etablissement/logo', ['logo' => $file])->assertForbidden();
    }

    public function test_admin_peut_televerser_un_logo_pour_un_etablissement_specifique(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => 'lycee',
            'code' => 'LYC-BEH-LOGO',
            'actif' => true,
        ]);
        $admin = User::factory()->create([
            'etablissement_id' => null,
            'role' => Role::ADMIN,
        ]);

        Sanctum::actingAs($admin);

        $file = UploadedFile::fake()->createWithContent('blason.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $res = $this->post("/api/etablissements/{$etab->id}/logo", ['logo' => $file]);

        $res->assertOk()->assertJsonPath('data.etablissement_id', $etab->id);
        $this->assertNotNull($etab->fresh()->logo_url);
    }
}
