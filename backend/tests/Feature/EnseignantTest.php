<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\TypeEtablissement;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnseignantTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_dun_enseignant_par_le_directeur_avec_recherche_et_filtre_actif(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Enseignants',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-ENS-CRUD',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $createResp = $this->postJson('/api/enseignants', [
            'nom' => 'AKPLOGAN',
            'prenoms' => 'Serge Comlan',
            'sexe' => Sexe::MASCULIN->value,
            'telephone' => '+2290195001122',
            'email' => 'serge.akplogan@scolaris.test',
            'specialite' => 'Mathématiques',
            'date_embauche' => '2022-09-15',
            'actif' => true,
        ])->assertStatus(201)
            ->assertJsonPath('nom', 'AKPLOGAN')
            ->assertJsonPath('specialite', 'Mathématiques')
            ->assertJsonPath('affectations_count', 0);

        $enseignantId = $createResp->json('id');

        $this->getJson('/api/enseignants?q=Mathématiques&actif=1')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $enseignantId);

        $this->getJson("/api/enseignants/{$enseignantId}")
            ->assertOk()
            ->assertJsonPath('id', $enseignantId);

        $this->putJson("/api/enseignants/{$enseignantId}", [
            'specialite' => 'Mathématiques & Informatique',
            'actif' => false,
        ])->assertOk()
            ->assertJsonPath('specialite', 'Mathématiques & Informatique')
            ->assertJsonPath('actif', false);

        $this->getJson('/api/enseignants?actif=0')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->deleteJson("/api/enseignants/{$enseignantId}")
            ->assertOk();

        $this->assertSoftDeleted('enseignants', ['id' => $enseignantId]);
    }

    public function test_creation_avec_creer_compte_cree_un_user_enseignant_et_refuse_un_email_deja_utilise(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Compte Ens',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-CPT-ENS',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $resp = $this->postJson('/api/enseignants', [
            'nom' => 'SOGLO',
            'prenoms' => 'Nadine',
            'sexe' => Sexe::FEMININ->value,
            'email' => 'nadine.soglo@scolaris.test',
            'specialite' => 'Français',
            'creer_compte' => true,
        ])->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'user_id',
                'mot_de_passe_temporaire',
            ]);

        $userId = $resp->json('user_id');
        $this->assertNotNull($userId);

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'email' => 'nadine.soglo@scolaris.test',
            'role' => Role::ENSEIGNANT->value,
            'etablissement_id' => $etablissement->id,
        ]);

        // Deuxième création avec le même email -> 422
        $this->postJson('/api/enseignants', [
            'nom' => 'AUTRE',
            'prenoms' => 'Enseignant',
            'sexe' => Sexe::MASCULIN->value,
            'email' => 'nadine.soglo@scolaris.test',
            'creer_compte' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_isolation_le_directeur_de_a_ne_voit_ni_ne_modifie_les_enseignants_de_b(): void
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

        $enseignantB = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'nom' => 'ENSEIGNANT B',
            'prenoms' => 'Test',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        $this->getJson('/api/enseignants')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/api/enseignants/{$enseignantB->id}")->assertStatus(404);
        $this->putJson("/api/enseignants/{$enseignantB->id}", ['nom' => 'HACK'])->assertStatus(404);
        $this->deleteJson("/api/enseignants/{$enseignantB->id}")->assertStatus(404);
    }

    public function test_isolation_des_affectations_impossible_daffecter_des_entites_dun_autre_etablissement(): void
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

        $anneeA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etabA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        $niveauA = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etabA->id,
            'libelle' => '6e',
            'ordre' => 1,
        ]);

        $classeA = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etabA->id,
            'annee_scolaire_id' => $anneeA->id,
            'niveau_id' => $niveauA->id,
            'libelle' => '6e A',
        ]);

        $matiereA = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etabA->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $niveauA->matieres()->sync([$matiereA->id => ['coefficient' => 3]]);

        $enseignantB = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etabB->id,
            'nom' => 'ENSEIGNANT B',
            'prenoms' => 'Test',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $directeurA = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etabA->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurA, [Role::DIRECTEUR->value]);

        $this->postJson('/api/affectations', [
            'annee_scolaire_id' => $anneeA->id,
            'enseignant_id' => $enseignantB->id,
            'classe_id' => $classeA->id,
            'matiere_id' => $matiereA->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['enseignant_id']);
    }

    public function test_affectation_refusee_si_la_matiere_nest_pas_au_programme_du_niveau(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Programme',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-PROG',
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);

        $niveau6e = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '6e',
            'ordre' => 1,
        ]);

        $classe6eA = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau6e->id,
            'libelle' => '6e A',
        ]);

        $matiereHorsProgramme = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'Philosophie',
            'code' => 'PHILO',
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Luc',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $this->postJson('/api/affectations', [
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe6eA->id,
            'matiere_id' => $matiereHorsProgramme->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['matiere_id']);
    }

    public function test_doublon_annee_classe_matiere_refuse_et_enseignant_inactif_refuse(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Doublon Aff',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-DBL-AFF',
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
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $niveau->matieres()->sync([$matiere->id => ['coefficient' => 3]]);

        $enseignant1 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ENS 1',
            'prenoms' => 'Actif',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $enseignant2 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ENS 2',
            'prenoms' => 'Actif',
            'sexe' => Sexe::FEMININ,
            'actif' => true,
        ]);

        $enseignantInactif = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ENS 3',
            'prenoms' => 'Inactif',
            'sexe' => Sexe::MASCULIN,
            'actif' => false,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // Enseignant inactif refusé
        $this->postJson('/api/affectations', [
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignantInactif->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['enseignant_id']);

        // Première affectation valide
        $this->postJson('/api/affectations', [
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant1->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ])->assertStatus(201);

        // Doublon (même année, même classe, même matière) refusé 422
        $this->postJson('/api/affectations', [
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant2->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['matiere_id']);
    }

    public function test_suppression_dun_enseignant_refusee_409_sil_a_des_affectations(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Sup Ens',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-SUP-ENS',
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
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'TITULAIRE',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $affectation = Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        $this->deleteJson("/api/enseignants/{$enseignant->id}")
            ->assertStatus(409)
            ->assertJson([
                'message' => 'Impossible de supprimer cet enseignant car il possède des affectations.',
            ]);

        // Après suppression de l'affectation, la suppression de l'enseignant est autorisée
        $this->deleteJson("/api/affectations/{$affectation->id}")->assertOk();
        $this->deleteJson("/api/enseignants/{$enseignant->id}")->assertOk();
    }

    public function test_professeur_principal_refuse_si_lenseignant_nenseigne_pas_dans_la_classe_et_autorise_sinon(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Prof Principal',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-PP',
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
            'libelle' => 'Français',
            'code' => 'FR',
        ]);

        $enseignantAffecte = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'AFFECTE',
            'prenoms' => 'Paul',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $enseignantNonAffecte = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'NON AFFECTE',
            'prenoms' => 'Pierre',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignantAffecte->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // Enseignant non affecté -> 422
        $this->putJson("/api/classes/{$classe->id}/professeur-principal", [
            'professeur_principal_id' => $enseignantNonAffecte->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['professeur_principal_id']);

        // Enseignant affecté -> 200
        $this->putJson("/api/classes/{$classe->id}/professeur-principal", [
            'professeur_principal_id' => $enseignantAffecte->id,
        ])->assertOk()
            ->assertJsonPath('professeur_principal_id', $enseignantAffecte->id);

        // Retirer le titulaire en envoyant null -> 200
        $this->putJson("/api/classes/{$classe->id}/professeur-principal", [
            'professeur_principal_id' => null,
        ])->assertOk()
            ->assertJsonPath('professeur_principal_id', null);
    }

    public function test_un_enseignant_ne_peut_ni_creer_ni_modifier_ni_supprimer_et_ne_voit_que_mes_affectations(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Mes Affectations',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-MES-AFF',
        ]);

        $anneeCourante = AnneeScolaire::withoutGlobalScopes()->create([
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
            'annee_scolaire_id' => $anneeCourante->id,
            'niveau_id' => $niveau->id,
            'libelle' => '6e A',
        ]);

        $matiere1 = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $matiere2 = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'SVT',
            'code' => 'SVT',
        ]);

        $userEns1 = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $ens1 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'user_id' => $userEns1->id,
            'nom' => 'ENS 1',
            'prenoms' => 'Connecte',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $ens2 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ENS 2',
            'prenoms' => 'Autre',
            'sexe' => Sexe::FEMININ,
            'actif' => true,
        ]);

        $classe->update(['professeur_principal_id' => $ens1->id]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $anneeCourante->id,
            'enseignant_id' => $ens1->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere1->id,
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $anneeCourante->id,
            'enseignant_id' => $ens2->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere2->id,
        ]);

        Sanctum::actingAs($userEns1, [Role::ENSEIGNANT->value]);

        // 403 sur la gestion des enseignants, affectations et professeur principal
        $this->getJson('/api/enseignants')->assertStatus(403);
        $this->postJson('/api/enseignants', [])->assertStatus(403);
        $this->putJson("/api/enseignants/{$ens1->id}", [])->assertStatus(403);
        $this->deleteJson("/api/enseignants/{$ens1->id}")->assertStatus(403);
        $this->getJson('/api/affectations')->assertStatus(403);
        $this->postJson('/api/affectations', [])->assertStatus(403);
        $this->putJson("/api/classes/{$classe->id}/professeur-principal", [])->assertStatus(403);

        // Accès autorisé à /api/mes-affectations (uniquement ses propres affectations de l'année courante)
        $this->getJson('/api/mes-affectations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.enseignant_id', $ens1->id)
            ->assertJsonPath('data.0.classe.libelle', '6e A')
            ->assertJsonPath('data.0.matiere.code', 'MATH')
            ->assertJsonPath('data.0.est_professeur_principal', true);
    }

    public function test_un_parent_na_acces_a_rien_de_ces_routes(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Parent Forbidden',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-PAR-403',
        ]);

        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        $this->getJson('/api/enseignants')->assertStatus(403);
        $this->postJson('/api/enseignants', [])->assertStatus(403);
        $this->getJson('/api/affectations')->assertStatus(403);
        $this->postJson('/api/affectations', [])->assertStatus(403);
        $this->getJson('/api/mes-affectations')->assertStatus(403);
    }
}
