<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConseilClasseTest extends TestCase
{
    use RefreshDatabase;

    public function test_conseil_classe_affichage_suggestions_et_publication_en_lot(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Lycée Conseil Test',
            'type' => 'lycee',
            'code' => 'LCT-CC-01',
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

        $periode = Periode::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => 'Semestre 1',
            'numero' => 1,
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-01-31',
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => 'Terminale',
            'cycle' => 'second_cycle',
            'ordre' => 7,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => 'Tle D',
            'effectif_max' => 45,
        ]);

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-70001',
            'nom' => 'SOGLO',
            'prenoms' => 'Benoit',
            'sexe' => 'M',
            'date_naissance' => '2009-02-14',
            'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::create([
            'etablissement_id' => $etab->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-15',
        ]);

        $bulletin = Bulletin::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'periode_id' => $periode->id,
            'statut' => StatutBulletin::VALIDE,
            'snapshot' => ['moyenne_generale' => 16.4, 'rang' => 1, 'effectif' => 1, 'matieres' => []],
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        Sanctum::actingAs($directeur);

        $this->getJson('/api/periodes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.libelle', 'Semestre 1');

        $this->getJson("/api/conseil-classe?classe_id={$classe->id}&periode_id={$periode->id}")
            ->assertOk()
            ->assertJsonPath('data.eleves.0.mention_suggeree', 'Félicitations');

        $this->postJson('/api/conseil-classe/enregistrer', [
            'publier_tout' => true,
            'decisions' => [
                [
                    'bulletin_id' => $bulletin->id,
                    'decision' => 'Félicitations',
                    'appreciation_generale' => 'Excellent trimestre, poursuivez ainsi.',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.mis_a_jour', 1)
            ->assertJsonPath('data.publies', 1);

        $bulletin->refresh();
        $this->assertTrue($bulletin->estPublie());
        $this->assertSame('Félicitations', $bulletin->decision);
    }

    public function test_upload_cachet_et_signature_etablissement(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Cachet Test',
            'type' => 'ceg',
            'code' => 'CCT-SIG-01',
            'actif' => true,
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        Sanctum::actingAs($directeur);

        // Minimal 1x1 PNG binary
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $fileCachet = UploadedFile::fake()->createWithContent('cachet.png', $png);
        $fileSig = UploadedFile::fake()->createWithContent('signature.png', $png);

        $this->post('/api/etablissement/cachet', ['cachet' => $fileCachet])
            ->assertOk()
            ->assertJsonStructure(['data' => ['cachet_url']]);

        $this->post('/api/etablissement/signature', [
            'signature' => $fileSig,
            'signataire_nom' => 'M. Jean-Paul KOUADIO',
        ])
            ->assertOk()
            ->assertJsonPath('data.signataire_nom', 'M. Jean-Paul KOUADIO');

        $etab->refresh();
        $this->assertNotNull($etab->cachet_url);
        $this->assertNotNull($etab->signature_url);
    }
}
