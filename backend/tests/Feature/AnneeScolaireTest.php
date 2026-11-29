<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnneeScolaireTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_annee_semestrielle_genere_2_periodes_avec_coefficients_1_et_2(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Semestriel',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-SEM',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $response = $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
            'est_courante' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('libelle', '2026-2027')
            ->assertJsonPath('regime', 'semestriel')
            ->assertJsonPath('est_courante', true)
            ->assertJsonCount(2, 'periodes')
            ->assertJsonPath('periodes.0.numero', 1)
            ->assertJsonPath('periodes.0.libelle', 'Semestre 1')
            ->assertJsonPath('periodes.0.coefficient', 1)
            ->assertJsonPath('periodes.1.numero', 2)
            ->assertJsonPath('periodes.1.libelle', 'Semestre 2')
            ->assertJsonPath('periodes.1.coefficient', 2);
    }

    public function test_creation_annee_trimestrielle_genere_3_periodes_avec_coefficients_1(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Trimestriel',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-TRIM',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $response = $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL->value,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('regime', 'trimestriel')
            ->assertJsonCount(3, 'periodes')
            ->assertJsonPath('periodes.0.libelle', 'Trimestre 1')
            ->assertJsonPath('periodes.0.coefficient', 1)
            ->assertJsonPath('periodes.1.libelle', 'Trimestre 2')
            ->assertJsonPath('periodes.1.coefficient', 1)
            ->assertJsonPath('periodes.2.libelle', 'Trimestre 3')
            ->assertJsonPath('periodes.2.coefficient', 1);
    }

    public function test_activation_garantit_une_seule_annee_courante_par_etablissement(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Activation',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ACT',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $annee1 = $this->postJson('/api/annees-scolaires', [
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
            'est_courante' => true,
        ])->assertStatus(201)->json();

        $annee2 = $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
            'est_courante' => false,
        ])->assertStatus(201)->json();

        $this->postJson("/api/annees-scolaires/{$annee2['id']}/activer")
            ->assertOk()
            ->assertJsonPath('est_courante', true);

        $this->assertDatabaseHas('annees_scolaires', [
            'id' => $annee1['id'],
            'est_courante' => false,
        ]);

        $this->assertDatabaseHas('annees_scolaires', [
            'id' => $annee2['id'],
            'est_courante' => true,
        ]);

        $nbCourantes = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissement->id)
            ->where('est_courante', true)
            ->count();

        $this->assertSame(1, $nbCourantes);
    }

    public function test_isolation_un_directeur_ne_voit_pas_les_annees_dun_autre_etablissement(): void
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
        $anneeB->genererPeriodesParDefaut();

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        $this->getJson('/api/annees-scolaires')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->getJson("/api/annees-scolaires/{$anneeB->id}")
            ->assertStatus(404);

        $this->postJson("/api/annees-scolaires/{$anneeB->id}/activer")
            ->assertStatus(404);
    }

    public function test_roles_un_enseignant_recoit_403_sur_lecriture(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Role',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ROLE',
        ]);

        $enseignant = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($enseignant, [Role::ENSEIGNANT->value]);

        $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
        ])->assertStatus(403);
    }

    public function test_validation_des_dates_et_non_chevauchement_des_periodes(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Dates',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-DATES',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // date_fin avant date_debut sur l'année
        $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2027-06-30',
            'date_fin' => '2026-09-14',
            'regime' => RegimePeriode::SEMESTRIEL->value,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['date_fin']);

        $annee = $this->postJson('/api/annees-scolaires', [
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL->value,
        ])->assertStatus(201)->json();

        // Chevauchement entre Semestre 1 et Semestre 2
        $this->putJson("/api/annees-scolaires/{$annee['id']}/periodes", [
            'periodes' => [
                [
                    'numero' => 1,
                    'libelle' => 'Semestre 1',
                    'date_debut' => '2026-09-14',
                    'date_fin' => '2027-02-15',
                    'coefficient' => 1,
                ],
                [
                    'numero' => 2,
                    'libelle' => 'Semestre 2',
                    'date_debut' => '2027-02-10',
                    'date_fin' => '2027-06-30',
                    'coefficient' => 2,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['periodes.1.date_debut']);

        // Mise à jour valide sans chevauchement
        $this->putJson("/api/annees-scolaires/{$annee['id']}/periodes", [
            'periodes' => [
                [
                    'numero' => 1,
                    'libelle' => 'Semestre 1',
                    'date_debut' => '2026-09-14',
                    'date_fin' => '2027-01-31',
                    'coefficient' => 1,
                ],
                [
                    'numero' => 2,
                    'libelle' => 'Semestre 2',
                    'date_debut' => '2027-02-01',
                    'date_fin' => '2027-06-30',
                    'coefficient' => 2,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('0.date_fin', '2027-01-31')
            ->assertJsonPath('1.date_debut', '2027-02-01');
    }
}
