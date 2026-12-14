<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RolesCollegePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etabA;
    private Etablissement $etabB;
    private User $admin;
    private User $directeurA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etabA = Etablissement::create([
            'nom' => 'CEG Pilote Cotonou',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-COT-A',
            'adresse' => 'Cotonou, Bénin',
            'telephone' => '+229 01 21 30 00 10',
        ]);

        $this->etabB = Etablissement::create([
            'nom' => 'CEG Porto-Novo',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-PN-B',
            'adresse' => 'Porto-Novo, Bénin',
            'telephone' => '+229 01 20 21 00 10',
        ]);

        AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etabA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
            'est_courante' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => Role::ADMIN,
            'etablissement_id' => null,
            'actif' => true,
        ]);

        $this->directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
        ]);
    }

    public function test_directeur_peut_creer_equipe_direction_et_encadrement_college(): void
    {
        Sanctum::actingAs($this->directeurA);

        $rolesACreer = [
            Role::DIRECTEUR_ADJOINT,
            Role::CENSEUR,
            Role::CENSEUR_ADJOINT,
            Role::SURVEILLANT,
            Role::SURVEILLANT_ADJOINT,
            Role::PREFET_DISCIPLINE,
        ];

        foreach ($rolesACreer as $idx => $role) {
            $res = $this->postJson('/api/personnel', [
                'name' => "Membre {$role->label()}",
                'email' => "membre{$idx}@ceg-cotonou.bj",
                'password' => 'Secret1234!',
                'role' => $role->value,
            ]);

            $res->assertStatus(201)
                ->assertJsonPath('data.role', $role->value)
                ->assertJsonPath('data.role_label', $role->label())
                ->assertJsonPath('data.etablissement_id', $this->etabA->id);
        }

        // Un directeur ne peut pas créer un autre Directeur titulaire (réservé à l'admin)
        $resDirecteur = $this->postJson('/api/personnel', [
            'name' => 'Autre Directeur',
            'email' => 'autre.directeur@ceg-cotonou.bj',
            'password' => 'Secret1234!',
            'role' => Role::DIRECTEUR->value,
        ]);
        $resDirecteur->assertStatus(422);

        // L'admin peut créer un Directeur pour l'établissement B
        Sanctum::actingAs($this->admin);
        $resAdminDir = $this->postJson('/api/personnel', [
            'name' => 'Directeur B',
            'email' => 'directeur.b@ceg-pn.bj',
            'password' => 'Secret1234!',
            'role' => Role::DIRECTEUR->value,
            'etablissement_id' => $this->etabB->id,
        ]);
        $resAdminDir->assertStatus(201)
            ->assertJsonPath('data.etablissement_id', $this->etabB->id);
    }

    public function test_permissions_censeur_surveillant_prefet_discipline(): void
    {
        $censeur = User::factory()->create([
            'role' => Role::CENSEUR,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
        ]);

        $surveillant = User::factory()->create([
            'role' => Role::SURVEILLANT,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
        ]);

        $prefet = User::factory()->create([
            'role' => Role::PREFET_DISCIPLINE,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
        ]);

        // Censeur : accès pédagogie/dashboard OK, finances & personnel REFUSÉ (403)
        Sanctum::actingAs($censeur);
        $this->getJson('/api/dashboard/directeur')->assertStatus(200);
        $this->getJson('/api/classes')->assertStatus(200);
        $this->getJson('/api/affectations')->assertStatus(200);
        $this->getJson('/api/finances/impayes')->assertStatus(403);
        $this->getJson('/api/personnel')->assertStatus(403);

        // Surveillant : accès élèves/dashboard OK, finances & affectations REFUSÉ (403)
        Sanctum::actingAs($surveillant);
        $this->getJson('/api/dashboard/directeur')->assertStatus(200);
        $this->getJson('/api/eleves')->assertStatus(200);
        $this->getJson('/api/finances/impayes')->assertStatus(403);
        $this->getJson('/api/affectations')->assertStatus(403);

        // Préfet de discipline : accès dashboard/classes OK, finances & élèves création REFUSÉ (403)
        Sanctum::actingAs($prefet);
        $this->getJson('/api/dashboard/directeur')->assertStatus(200);
        $this->getJson('/api/classes')->assertStatus(200);
        $this->getJson('/api/finances/impayes')->assertStatus(403);
        $this->postJson('/api/eleves', [])->assertStatus(403);
    }

    public function test_surcharge_permissions_custom_sur_un_adjoint(): void
    {
        $censeurAdjoint = User::factory()->create([
            'role' => Role::CENSEUR_ADJOINT,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
            'permissions_custom' => [
                'grant' => [Permission::FINANCES_GERER->value],
                'revoke' => [Permission::PEDAGOGIE_GERER->value],
            ],
        ]);

        Sanctum::actingAs($censeurAdjoint);

        // Permission accordée via surcharge -> 200
        $this->getJson('/api/finances/impayes')->assertStatus(200);
        // Permission révoquée via surcharge -> 403
        $this->getJson('/api/affectations')->assertStatus(403);
    }

    public function test_enseignant_peut_lire_annees_scolaires_et_sessions_examens_blancs(): void
    {
        $enseignant = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $this->etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($enseignant);

        $this->getJson('/api/annees-scolaires')->assertStatus(200);
        $this->getJson('/api/sessions-examens-blancs')->assertStatus(200);
        // Mais ne peut pas créer une année scolaire (403)
        $this->postJson('/api/annees-scolaires', [])->assertStatus(403);
        // Et reste bloqué sur finances (403)
        $this->getJson('/api/finances/impayes')->assertStatus(403);
    }

    public function test_me_retourne_etablissement_annee_courante_et_permissions(): void
    {
        Sanctum::actingAs($this->directeurA);

        $res = $this->getJson('/api/me');

        $res->assertStatus(200)
            ->assertJsonPath('role', 'directeur')
            ->assertJsonPath('role_label', 'Directeur')
            ->assertJsonPath('etablissement.code', 'CEG-COT-A')
            ->assertJsonPath('annee_courante.libelle', '2026-2027')
            ->assertJsonStructure(['permissions']);
    }

    public function test_isolation_multi_etablissement_personnel(): void
    {
        $censeurB = User::factory()->create([
            'role' => Role::CENSEUR,
            'etablissement_id' => $this->etabB->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($this->directeurA);

        // Directeur A ne peut pas modifier ni désactiver un personnel de B
        $this->putJson("/api/personnel/{$censeurB->id}", ['name' => 'Hack'])->assertStatus(404);
        $this->deleteJson("/api/personnel/{$censeurB->id}")->assertStatus(404);
    }
}
