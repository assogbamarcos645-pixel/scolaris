<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NiveauClasseMatiereTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_sans_token_renvoie_401(): void
    {
        $this->getJson('/api/niveaux')->assertStatus(401);
        $this->getJson('/api/classes')->assertStatus(401);
        $this->getJson('/api/matieres')->assertStatus(401);
    }

    public function test_crud_niveaux_classes_matieres_et_refus_suppression_si_utilises(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Structure',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-STRUCT',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // 1. CRUD Niveau
        $niveauResp = $this->postJson('/api/niveaux', [
            'libelle' => '6e',
            'ordre' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('libelle', '6e')
            ->assertJsonPath('ordre', 1);

        $niveauId = $niveauResp->json('id');

        $this->putJson("/api/niveaux/{$niveauId}", [
            'ordre' => 2,
        ])->assertOk()
            ->assertJsonPath('ordre', 2);

        // 2. CRUD Matière
        $matiereResp = $this->postJson('/api/matieres', [
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ])->assertStatus(201)
            ->assertJsonPath('libelle', 'Mathématiques')
            ->assertJsonPath('code', 'MATH');

        $matiereId = $matiereResp->json('id');

        $this->putJson("/api/matieres/{$matiereId}", [
            'code' => 'MATHS',
        ])->assertOk()
            ->assertJsonPath('code', 'MATHS');

        // 3. Synchronisation matières / niveau avec coefficients
        $this->putJson("/api/niveaux/{$niveauId}/matieres", [
            'matieres' => [
                ['matiere_id' => $matiereId, 'coefficient' => 3],
            ],
        ])->assertOk()
            ->assertJsonCount(1, 'matieres')
            ->assertJsonPath('matieres.0.id', $matiereId);

        // Refus de suppression d'une matière utilisée par un niveau
        $this->deleteJson("/api/matieres/{$matiereId}")
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Impossible de supprimer cette matière car elle est déjà utilisée dans un ou plusieurs niveaux.',
            ]);

        // 4. CRUD Classe
        $classeResp = $this->postJson('/api/classes', [
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveauId,
            'libelle' => '6e A',
            'effectif_max' => 50,
        ])->assertStatus(201)
            ->assertJsonPath('libelle', '6e A')
            ->assertJsonPath('effectif_max', 50);

        $classeId = $classeResp->json('id');

        $this->putJson("/api/classes/{$classeId}", [
            'effectif_max' => 55,
        ])->assertOk()
            ->assertJsonPath('effectif_max', 55);

        // Refus de suppression d'un niveau utilisé par une classe
        $this->deleteJson("/api/niveaux/{$niveauId}")
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Impossible de supprimer ce niveau car il est déjà utilisé par des classes ou des matières.',
            ]);

        // Suppression d'un niveau et d'une matière non utilisés
        $niveauLibre = $this->postJson('/api/niveaux', [
            'libelle' => '2nde',
            'ordre' => 5,
        ])->assertStatus(201)->json();

        $this->deleteJson("/api/niveaux/{$niveauLibre['id']}")->assertOk();

        $matiereLibre = $this->postJson('/api/matieres', [
            'libelle' => 'Philosophie',
            'code' => 'PHILO',
        ])->assertStatus(201)->json();

        $this->deleteJson("/api/matieres/{$matiereLibre['id']}")->assertOk();

        // Suppression de la classe (soft delete)
        $this->deleteJson("/api/classes/{$classeId}")->assertOk();
        $this->assertSoftDeleted('classes', ['id' => $classeId]);
    }

    public function test_unicites_et_validation_des_coefficients(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Unicite',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-UNIC',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $niveau = $this->postJson('/api/niveaux', [
            'libelle' => '6e',
            'ordre' => 1,
        ])->assertStatus(201)->json();

        // Doublon niveau dans le même établissement
        $this->postJson('/api/niveaux', [
            'libelle' => '6e',
            'ordre' => 2,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['libelle']);

        $this->postJson('/api/classes', [
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau['id'],
            'libelle' => '6e A',
        ])->assertStatus(201);

        // Doublon libellé de classe pour la même année
        $this->postJson('/api/classes', [
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau['id'],
            'libelle' => '6e A',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['libelle']);

        $matiere = $this->postJson('/api/matieres', [
            'libelle' => 'Français',
            'code' => 'FR',
        ])->assertStatus(201)->json();

        // Coefficient <= 0 refusé
        $this->putJson("/api/niveaux/{$niveau['id']}/matieres", [
            'matieres' => [
                ['matiere_id' => $matiere['id'], 'coefficient' => 0],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['matieres.0.coefficient']);

        $this->putJson("/api/niveaux/{$niveau['id']}/matieres", [
            'matieres' => [
                ['matiere_id' => $matiere['id'], 'coefficient' => -2],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['matieres.0.coefficient']);

        // Doublon de matière dans le même payload de synchronisation pour un niveau
        $this->putJson("/api/niveaux/{$niveau['id']}/matieres", [
            'matieres' => [
                ['matiere_id' => $matiere['id'], 'coefficient' => 2],
                ['matiere_id' => $matiere['id'], 'coefficient' => 3],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['matieres.0.matiere_id', 'matieres.1.matiere_id']);
    }

    public function test_enseignant_peut_lire_mais_recoit_403_sur_ecriture(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Enseignant',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ENS',
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '6e',
            'ordre' => 1,
        ]);

        $classe = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '6e A',
        ]);

        $matiere = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'SVT',
            'code' => 'SVT',
        ]);

        $enseignant = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($enseignant, [Role::ENSEIGNANT->value]);

        // Lecture autorisée
        $this->getJson('/api/niveaux')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/niveaux/{$niveau->id}")->assertOk();
        $this->getJson('/api/classes')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/classes/{$classe->id}")->assertOk();
        $this->getJson('/api/matieres')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/matieres/{$matiere->id}")->assertOk();

        // Écriture refusée (403)
        $this->postJson('/api/niveaux', ['libelle' => '5e', 'ordre' => 2])->assertStatus(403);
        $this->putJson("/api/niveaux/{$niveau->id}", ['ordre' => 3])->assertStatus(403);
        $this->deleteJson("/api/niveaux/{$niveau->id}")->assertStatus(403);
        $this->putJson("/api/niveaux/{$niveau->id}/matieres", [
            'matieres' => [['matiere_id' => $matiere->id, 'coefficient' => 2]],
        ])->assertStatus(403);

        $this->postJson('/api/classes', [
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '6e B',
        ])->assertStatus(403);
        $this->putJson("/api/classes/{$classe->id}", ['libelle' => '6e C'])->assertStatus(403);
        $this->deleteJson("/api/classes/{$classe->id}")->assertStatus(403);

        $this->postJson('/api/matieres', ['libelle' => 'Anglais'])->assertStatus(403);
        $this->putJson("/api/matieres/{$matiere->id}", ['code' => 'BIO'])->assertStatus(403);
        $this->deleteJson("/api/matieres/{$matiere->id}")->assertStatus(403);
    }

    public function test_isolation_stricte_entre_etablissements(): void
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

        $anneeB = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        $niveauB = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'libelle' => '6e',
            'ordre' => 1,
        ]);

        $classeB = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'annee_scolaire_id' => $anneeB->id,
            'niveau_id' => $niveauB->id,
            'libelle' => '6e A',
        ]);

        $matiereB = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        $this->getJson('/api/niveaux')->assertOk()->assertJsonPath('total', 0);
        $this->getJson('/api/classes')->assertOk()->assertJsonPath('total', 0);
        $this->getJson('/api/matieres')->assertOk()->assertJsonPath('total', 0);

        $this->getJson("/api/niveaux/{$niveauB->id}")->assertStatus(404);
        $this->getJson("/api/classes/{$classeB->id}")->assertStatus(404);
        $this->getJson("/api/matieres/{$matiereB->id}")->assertStatus(404);
        $this->putJson("/api/niveaux/{$niveauB->id}/matieres", [
            'matieres' => [['matiere_id' => $matiereB->id, 'coefficient' => 3]],
        ])->assertStatus(404);
    }
}
