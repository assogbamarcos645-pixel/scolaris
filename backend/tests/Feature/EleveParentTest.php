<?php

namespace Tests\Feature;

use App\Enums\LienParente;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\TypeEtablissement;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EleveParentTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_sans_token_renvoie_401(): void
    {
        $this->getJson('/api/eleves')->assertStatus(401);
        $this->getJson('/api/parents')->assertStatus(401);
    }

    public function test_crud_eleves_et_parents_avec_recherche_et_inclusion_des_parents_dans_show(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Eleves',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ELV',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // 1. Création d'un élève
        $eleveResp = $this->postJson('/api/eleves', [
            'matricule' => 'ELV-2026-001',
            'nom' => 'AGOSSOU',
            'prenoms' => 'Koffi Marc',
            'sexe' => Sexe::MASCULIN->value,
            'date_naissance' => '2014-05-10',
            'lieu_naissance' => 'Cotonou',
            'adresse' => 'Akpakpa',
        ])->assertStatus(201)
            ->assertJsonPath('nom', 'AGOSSOU')
            ->assertJsonPath('sexe', 'M');

        $eleveId = $eleveResp->json('id');

        // 2. Mise à jour de l'élève
        $this->putJson("/api/eleves/{$eleveId}", [
            'adresse' => 'Fidjrossè, Cotonou',
        ])->assertOk()
            ->assertJsonPath('adresse', 'Fidjrossè, Cotonou');

        // 3. Recherche paginée d'élève par nom et par matricule
        $this->getJson('/api/eleves?q=agossou')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $eleveId);

        $this->getJson('/api/eleves?q=ELV-2026-001')
            ->assertOk()
            ->assertJsonPath('total', 1);

        // 4. Création d'un parent
        $parentResp = $this->postJson('/api/parents', [
            'nom' => 'AGOSSOU',
            'prenoms' => 'Jean-Baptiste',
            'telephone' => '+2290197000001',
            'email' => 'jb.agossou@scolaris.test',
            'profession' => 'Comptable',
            'adresse' => 'Fidjrossè, Cotonou',
        ])->assertStatus(201)
            ->assertJsonPath('nom', 'AGOSSOU')
            ->assertJsonPath('telephone', '+2290197000001');

        $parentId = $parentResp->json('id');

        // 5. Mise à jour du parent
        $this->putJson("/api/parents/{$parentId}", [
            'profession' => 'Expert-comptable',
        ])->assertOk()
            ->assertJsonPath('profession', 'Expert-comptable');

        // 6. Recherche paginée de parent par téléphone
        $this->getJson('/api/parents?q=0197000001')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $parentId);

        // 7. Rattachement et vérification dans show de l'élève
        $this->postJson("/api/eleves/{$eleveId}/parents", [
            'parent_id' => $parentId,
            'lien' => LienParente::PERE->value,
            'est_contact_principal' => true,
        ])->assertOk()
            ->assertJsonCount(1, 'parents')
            ->assertJsonPath('parents.0.id', $parentId)
            ->assertJsonPath('parents.0.lien', 'pere')
            ->assertJsonPath('parents.0.est_contact_principal', true);

        $this->getJson("/api/eleves/{$eleveId}")
            ->assertOk()
            ->assertJsonCount(1, 'parents')
            ->assertJsonPath('parents.0.id', $parentId);

        // 8. Suppression (soft delete)
        $this->deleteJson("/api/eleves/{$eleveId}")->assertOk();
        $this->assertSoftDeleted('eleves', ['id' => $eleveId]);

        $this->deleteJson("/api/parents/{$parentId}")->assertOk();
        $this->assertSoftDeleted('parents', ['id' => $parentId]);
    }

    public function test_rattachement_detachement_et_regle_du_contact_principal_unique(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Pivot',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-PIVOT',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $eleve = Eleve::create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ZINSOU',
            'prenoms' => 'Aurel',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-02-14',
            'lieu_naissance' => 'Abomey',
        ]);

        $pere = ParentEleve::create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ZINSOU',
            'prenoms' => 'Paul',
            'telephone' => '+2290190000001',
        ]);

        $mere = ParentEleve::create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ZINSOU',
            'prenoms' => 'Marie',
            'telephone' => '+2290190000002',
        ]);

        // Rattacher le père comme contact principal
        $this->postJson("/api/eleves/{$eleve->id}/parents", [
            'parent_id' => $pere->id,
            'lien' => LienParente::PERE->value,
            'est_contact_principal' => true,
        ])->assertOk();

        $this->assertDatabaseHas('eleve_parent', [
            'eleve_id' => $eleve->id,
            'parent_id' => $pere->id,
            'est_contact_principal' => true,
        ]);

        // Rattacher la mère comme nouveau contact principal -> retire le flag du père
        $this->postJson("/api/eleves/{$eleve->id}/parents", [
            'parent_id' => $mere->id,
            'lien' => LienParente::MERE->value,
            'est_contact_principal' => true,
        ])->assertOk();

        $this->assertDatabaseHas('eleve_parent', [
            'eleve_id' => $eleve->id,
            'parent_id' => $pere->id,
            'est_contact_principal' => false,
        ]);

        $this->assertDatabaseHas('eleve_parent', [
            'eleve_id' => $eleve->id,
            'parent_id' => $mere->id,
            'est_contact_principal' => true,
        ]);

        // Détacher le père
        $this->deleteJson("/api/eleves/{$eleve->id}/parents/{$pere->id}")
            ->assertOk()
            ->assertJsonCount(1, 'parents')
            ->assertJsonPath('parents.0.id', $mere->id);

        $this->assertDatabaseMissing('eleve_parent', [
            'eleve_id' => $eleve->id,
            'parent_id' => $pere->id,
        ]);
    }

    public function test_isolation_multi_etablissements_sur_eleves_parents_et_rattachement(): void
    {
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

        $eleveA = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etabA->id,
            'nom' => 'ELEVE A',
            'prenoms' => 'Test',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleveB = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'nom' => 'ELEVE B',
            'prenoms' => 'Test',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Parakou',
        ]);

        $parentB = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'nom' => 'PARENT B',
            'prenoms' => 'Test',
            'telephone' => '+2290199999999',
        ]);

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        // Ne voit que l'élève A
        $this->getJson('/api/eleves')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/parents')->assertOk()->assertJsonPath('total', 0);

        // Ne peut ni lire ni modifier l'élève B ou le parent B
        $this->getJson("/api/eleves/{$eleveB->id}")->assertStatus(404);
        $this->putJson("/api/eleves/{$eleveB->id}", ['nom' => 'HACK'])->assertStatus(404);
        $this->getJson("/api/parents/{$parentB->id}")->assertStatus(404);
        $this->putJson("/api/parents/{$parentB->id}", ['nom' => 'HACK'])->assertStatus(404);

        // Ne peut pas rattacher un parent de l'établissement B à un élève de l'établissement A
        $this->postJson("/api/eleves/{$eleveA->id}/parents", [
            'parent_id' => $parentB->id,
            'lien' => LienParente::TUTEUR->value,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_acces_refuse_aux_roles_enseignant_et_parent(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Roles',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ROLES',
        ]);

        $enseignant = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($enseignant, [Role::ENSEIGNANT->value]);
        $this->getJson('/api/eleves')->assertStatus(403);
        $this->postJson('/api/eleves', [])->assertStatus(403);
        $this->getJson('/api/parents')->assertStatus(403);
        $this->postJson('/api/parents', [])->assertStatus(403);

        Sanctum::actingAs($parentUser, [Role::PARENT->value]);
        $this->getJson('/api/eleves')->assertStatus(403);
        $this->getJson('/api/parents')->assertStatus(403);
    }

    public function test_validation_champs_requis_sexe_invalide_et_lien_invalide(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Validation',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-VAL',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // Champs requis manquants sur élève
        $this->postJson('/api/eleves', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'prenoms', 'sexe', 'date_naissance', 'lieu_naissance']);

        // Sexe invalide
        $this->postJson('/api/eleves', [
            'nom' => 'TEST',
            'prenoms' => 'Eleve',
            'sexe' => 'X',
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['sexe']);

        // Champs requis manquants sur parent
        $this->postJson('/api/parents', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'prenoms', 'telephone']);

        $eleve = Eleve::create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'TEST',
            'prenoms' => 'Eleve',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $parent = ParentEleve::create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'TEST',
            'prenoms' => 'Parent',
            'telephone' => '+2290198888888',
        ]);

        // Lien de parenté invalide
        $this->postJson("/api/eleves/{$eleve->id}/parents", [
            'parent_id' => $parent->id,
            'lien' => 'cousin_eloigne',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['lien']);
    }
}
