<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeFrais;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\Remise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FraisTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private Niveau $niveau6eme;
    private Niveau $niveau3eme;
    private Classe $classe6A;
    private Eleve $eleve1;
    private User $directeurA;
    private User $adminA;
    private User $enseignantA;
    private User $parentA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-FRAIS',
            'email' => 'contact@ccpa-frais.bj',
            'statut' => true,
        ]);

        $this->anneeA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        $this->niveau6eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Sixième',
            'ordre' => 1,
        ]);

        $this->niveau3eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Troisième',
            'ordre' => 4,
        ]);

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00001',
            'nom' => 'AGOSSOU',
            'prenoms' => 'Ariel',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-05-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $this->directeurA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        $this->adminA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ADMIN->value,
            'actif' => true,
        ]);

        $this->enseignantA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ENSEIGNANT->value,
            'actif' => true,
        ]);

        $this->parentA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::PARENT->value,
            'actif' => true,
        ]);

        // 2. Établissement B pour tester l'isolation
        $this->etablissementB = Etablissement::create([
            'nom' => 'Autre CEG',
            'type' => TypeEtablissement::CEG,
            'code' => 'AUTRE-FRAIS',
            'email' => 'contact@autre-frais.bj',
            'statut' => true,
        ]);
    }

    public function test_creation_frais_global_et_frais_par_niveau(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1. Frais global (niveau_id = null)
        $resGlobal = $this->postJson('/api/frais', [
            'libelle' => 'Frais d\'inscription générale',
            'type' => TypeFrais::INSCRIPTION->value,
            'montant' => 25000,
            'obligatoire' => true,
        ]);

        $resGlobal->assertCreated()
            ->assertJsonPath('data.libelle', 'Frais d\'inscription générale')
            ->assertJsonPath('data.montant', 25000)
            ->assertJsonPath('data.niveau_id', null);

        $this->assertDatabaseHas('frais', [
            'libelle' => 'Frais d\'inscription générale',
            'montant' => 25000,
            'niveau_id' => null,
        ]);

        // 2. Frais par niveau (6ème)
        $resNiveau = $this->postJson('/api/frais', [
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE->value,
            'montant' => 180000,
            'obligatoire' => true,
        ]);

        $resNiveau->assertCreated()
            ->assertJsonPath('data.libelle', 'Scolarité 6ème')
            ->assertJsonPath('data.montant', 180000)
            ->assertJsonPath('data.niveau_id', $this->niveau6eme->id);
    }

    public function test_echeancier_valide_et_invalide(): void
    {
        Sanctum::actingAs($this->directeurA);

        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Scolarité annuelle',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 150000,
            'obligatoire' => true,
        ]);

        // 1. Échéancier invalide : somme = 140000 != 150000 -> 422
        $resInvalide = $this->putJson("/api/frais/{$frais->id}/echeances", [
            'echeances' => [
                ['libelle' => 'Tranche 1', 'montant' => 70000, 'date_limite' => '2026-10-01', 'ordre' => 1],
                ['libelle' => 'Tranche 2', 'montant' => 70000, 'date_limite' => '2027-01-15', 'ordre' => 2],
            ],
        ]);

        $resInvalide->assertStatus(422)
            ->assertJsonValidationErrors(['echeances']);

        // 2. Échéancier valide : 75000 + 75000 = 150000 -> 200 OK
        $resValide = $this->putJson("/api/frais/{$frais->id}/echeances", [
            'echeances' => [
                ['libelle' => 'Tranche 1', 'montant' => 75000, 'date_limite' => '2026-10-01', 'ordre' => 1],
                ['libelle' => 'Tranche 2', 'montant' => 75000, 'date_limite' => '2027-01-15', 'ordre' => 2],
            ],
        ]);

        $resValide->assertOk()
            ->assertJsonCount(2, 'data.echeances');

        $this->assertDatabaseHas('echeances', [
            'frais_id' => $frais->id,
            'libelle' => 'Tranche 1',
            'montant' => 75000,
        ]);
        $this->assertDatabaseHas('echeances', [
            'frais_id' => $frais->id,
            'libelle' => 'Tranche 2',
            'montant' => 75000,
        ]);
    }

    public function test_roles_enseignant_et_parent_acces_refuse(): void
    {
        // Enseignant : refus 403
        Sanctum::actingAs($this->enseignantA);
        $this->getJson('/api/frais')->assertForbidden();
        $this->postJson('/api/frais', [
            'libelle' => 'Test',
            'type' => TypeFrais::AUTRE->value,
            'montant' => 10000,
        ])->assertForbidden();
        $this->postJson("/api/eleves/{$this->eleve1->id}/remises", [
            'montant' => 5000,
            'motif' => 'Remise sociale',
        ])->assertForbidden();

        // Parent : refus 403
        Sanctum::actingAs($this->parentA);
        $this->getJson('/api/frais')->assertForbidden();
        $this->postJson('/api/frais', [
            'libelle' => 'Test',
            'type' => TypeFrais::AUTRE->value,
            'montant' => 10000,
        ])->assertForbidden();
        $this->postJson("/api/eleves/{$this->eleve1->id}/remises", [
            'montant' => 5000,
            'motif' => 'Remise parentale',
        ])->assertForbidden();
    }

    public function test_remise_valide_et_remise_superieure_au_montant_du(): void
    {
        Sanctum::actingAs($this->directeurA);

        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 180000,
            'obligatoire' => true,
        ]);

        // 1. Remise valide de 50000 FCFA sur ce frais
        $resValide = $this->postJson("/api/eleves/{$this->eleve1->id}/remises", [
            'frais_id' => $frais->id,
            'montant' => 50000,
            'motif' => 'Bourse d\'excellence académique',
        ]);

        $resValide->assertCreated()
            ->assertJsonPath('data.montant', 50000)
            ->assertJsonPath('data.motif', 'Bourse d\'excellence académique');

        $this->assertDatabaseHas('remises', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $frais->id,
            'montant' => 50000,
        ]);

        // 2. Remise excessive : reste dû = 180000 - 50000 = 130000. Tentative d'accorder 150000 -> 422
        $resExcessive = $this->postJson("/api/eleves/{$this->eleve1->id}/remises", [
            'frais_id' => $frais->id,
            'montant' => 150000,
            'motif' => 'Deuxième remise trop élevée',
        ]);

        $resExcessive->assertStatus(422)
            ->assertJsonValidationErrors(['montant']);
    }

    public function test_suppression_remise(): void
    {
        Sanctum::actingAs($this->directeurA);

        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Frais de cantine',
            'type' => TypeFrais::AUTRE,
            'montant' => 60000,
            'obligatoire' => false,
        ]);

        $remise = Remise::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'frais_id' => $frais->id,
            'montant' => 20000,
            'motif' => 'Réduction fratrie',
            'accordee_par_user_id' => $this->directeurA->id,
        ]);

        $res = $this->deleteJson("/api/eleves/{$this->eleve1->id}/remises/{$remise->id}");
        $res->assertOk();

        $this->assertSoftDeleted('remises', ['id' => $remise->id]);
    }

    public function test_isolation_multi_etablissement(): void
    {
        $fraisA = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Scolarité A',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 200000,
            'obligatoire' => true,
        ]);

        $directeurB = User::factory()->create([
            'etablissement_id' => $this->etablissementB->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurB);

        // Le directeur B ne peut pas voir ni modifier le frais de l'établissement A
        $this->getJson("/api/frais/{$fraisA->id}")->assertNotFound();
        $this->putJson("/api/frais/{$fraisA->id}", ['libelle' => 'Piraté'])->assertNotFound();
        $this->deleteJson("/api/frais/{$fraisA->id}")->assertNotFound();
        $this->putJson("/api/frais/{$fraisA->id}/echeances", ['echeances' => []])->assertNotFound();

        // Ni accorder de remise à l'élève de l'établissement A
        $this->postJson("/api/eleves/{$this->eleve1->id}/remises", [
            'montant' => 10000,
            'motif' => 'Remise pirate',
        ])->assertNotFound();
    }

    public function test_montants_strictement_entiers_sans_float_en_base(): void
    {
        Sanctum::actingAs($this->directeurA);

        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Test Entier',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 125000,
            'obligatoire' => true,
        ]);

        $echeance = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $frais->id,
            'libelle' => 'Tranche 1',
            'montant' => 125000,
            'date_limite' => '2026-10-01',
            'ordre' => 1,
        ]);

        $remise = Remise::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'frais_id' => $frais->id,
            'montant' => 25000,
            'motif' => 'Remise test',
            'accordee_par_user_id' => $this->directeurA->id,
        ]);

        $this->assertIsInt($frais->fresh()->montant);
        $this->assertIsInt($echeance->fresh()->montant);
        $this->assertIsInt($remise->fresh()->montant);

        $this->assertEquals(125000, $frais->fresh()->montant);
        $this->assertEquals(125000, $echeance->fresh()->montant);
        $this->assertEquals(25000, $remise->fresh()->montant);
    }
}
