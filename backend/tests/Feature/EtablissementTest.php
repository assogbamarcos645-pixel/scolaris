<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\Concerns\AppartientAEtablissement;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtablissementScopedFakeModel extends Model
{
    use AppartientAEtablissement;

    protected $table = 'scoped_test_items';

    protected $fillable = [
        'libelle',
        'etablissement_id',
    ];
}

class EtablissementTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_sans_token_renvoie_401(): void
    {
        $this->getJson('/api/etablissements')->assertStatus(401);
        $this->postJson('/api/etablissements', [])->assertStatus(401);
    }

    public function test_admin_peut_creer_lister_afficher_modifier_et_supprimer_un_etablissement(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.test@scolaris.test',
            'role' => Role::ADMIN,
            'actif' => true,
            'etablissement_id' => null,
        ]);

        Sanctum::actingAs($admin, [Role::ADMIN->value]);

        $createResponse = $this->postJson('/api/etablissements', [
            'nom' => 'CEG Gbégamey',
            'type' => TypeEtablissement::CEG->value,
            'code' => 'CEG-GBEGAMEY',
            'adresse' => 'Cotonou',
            'telephone' => '+2290102030405',
            'email' => 'contact@ceg-gbegamey.bj',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('nom', 'CEG Gbégamey')
            ->assertJsonPath('type', 'ceg')
            ->assertJsonPath('code', 'CEG-GBEGAMEY')
            ->assertJsonPath('actif', true);

        $etablissementId = $createResponse->json('id');

        $listResponse = $this->getJson('/api/etablissements');
        $listResponse->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.code', 'CEG-GBEGAMEY');

        $showResponse = $this->getJson("/api/etablissements/{$etablissementId}");
        $showResponse->assertOk()
            ->assertJsonPath('id', $etablissementId);

        $updateResponse = $this->putJson("/api/etablissements/{$etablissementId}", [
            'nom' => 'CEG Gbégamey 1',
        ]);
        $updateResponse->assertOk()
            ->assertJsonPath('nom', 'CEG Gbégamey 1');

        $deleteResponse = $this->deleteJson("/api/etablissements/{$etablissementId}");
        $deleteResponse->assertOk();

        $this->assertSoftDeleted('etablissements', [
            'id' => $etablissementId,
        ]);
    }

    public function test_directeur_recoit_403_sur_la_gestion_des_etablissements(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Akpakpa',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-AKPAKPA',
            'actif' => true,
        ]);

        $directeur = User::factory()->create([
            'email' => 'directeur.test@scolaris.test',
            'role' => Role::DIRECTEUR,
            'actif' => true,
            'etablissement_id' => $etablissement->id,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $this->getJson('/api/etablissements')->assertStatus(403);
        $this->getJson("/api/etablissements/{$etablissement->id}")->assertStatus(403);
        $this->postJson('/api/etablissements', [
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE->value,
            'code' => 'LYCEE-BEHANZIN',
        ])->assertStatus(403);
        $this->putJson("/api/etablissements/{$etablissement->id}", [
            'nom' => 'Modification Interdite',
        ])->assertStatus(403);
        $this->deleteJson("/api/etablissements/{$etablissement->id}")->assertStatus(403);
    }

    public function test_un_directeur_ne_voit_que_les_donnees_de_son_etablissement_via_le_trait(): void
    {
        Schema::create('scoped_test_items', function (Blueprint $table) {
            $table->id();
            $table->string('libelle');
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->timestamps();
        });

        $etabA = Etablissement::create([
            'nom' => 'CEG A',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-A',
        ]);

        $etabB = Etablissement::create([
            'nom' => 'CEG B',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-B',
        ]);

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        $admin = User::factory()->create([
            'role' => Role::ADMIN,
            'etablissement_id' => null,
            'actif' => true,
        ]);

        EtablissementScopedFakeModel::create([
            'libelle' => 'Donnée Établissement B',
            'etablissement_id' => $etabB->id,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        $itemCreeParDirecteurA = EtablissementScopedFakeModel::create([
            'libelle' => 'Donnée Établissement A',
        ]);

        $this->assertSame($etabA->id, $itemCreeParDirecteurA->etablissement_id);

        $itemsVusParDirecteurA = EtablissementScopedFakeModel::all();
        $this->assertCount(1, $itemsVusParDirecteurA);
        $this->assertSame('Donnée Établissement A', $itemsVusParDirecteurA->first()->libelle);

        Sanctum::actingAs($admin, [Role::ADMIN->value]);

        $itemsVusParAdmin = EtablissementScopedFakeModel::all();
        $this->assertCount(2, $itemsVusParAdmin);
    }
}
