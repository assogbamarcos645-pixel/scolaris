<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImportCartesScolairesTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_csv_eleves_en_masse_et_planche_cartes_scolaires_pdf(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Privé Import Test',
            'type' => 'ceg',
            'code' => 'CPIT-IMP-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2026-2027',
            'regime' => 'semestriel',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-07-15',
            'est_courante' => true,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '6ème',
            'cycle' => 'premier_cycle',
            'ordre' => 1,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '6ème A',
            'effectif_max' => 45,
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        Sanctum::actingAs($directeur);

        $csvContent = "\xEF\xBB\xBFnom;prenoms;sexe;date_naissance;lieu_naissance;classe\n"
            ."AGON;Afi;F;15/03/2014;Cotonou;6ème A\n"
            ."DOSSOU;Koffi;M;2014-07-22;Porto-Novo;6ème A\n"
            .";SansNom;M;2014-01-01;Cotonou;6ème A\n";

        $file = UploadedFile::fake()->createWithContent('eleves.csv', $csvContent);

        $this->post('/api/eleves/import-csv', ['fichier' => $file])
            ->assertCreated()
            ->assertJsonPath('data.importes_count', 2)
            ->assertJsonPath('data.erreurs_count', 1);

        // Planche PDF A4 de cartes scolaires
        $this->get("/api/classes/{$classe->id}/cartes-scolaires/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
