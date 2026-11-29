<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\TypeEtablissement;
use App\Enums\TypeInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un contexte standard d'établissement avec directeur, année 2026-2027, niveau 6e et classe 6e A.
     *
     * @return array{etablissement: Etablissement, directeur: User, annee: AnneeScolaire, niveau: Niveau, classe: Classe}
     */
    private function creerContexteEtablissement(string $code = 'CEG-INS', string $anneeLibelle = '2026-2027'): array
    {
        $etablissement = Etablissement::create([
            'nom' => 'Établissement '.$code,
            'type' => TypeEtablissement::CEG,
            'code' => $code,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => $anneeLibelle,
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
            'effectif_max' => 50,
        ]);

        return compact('etablissement', 'directeur', 'annee', 'niveau', 'classe');
    }

    public function test_inscription_dun_nouvel_eleve_genere_un_matricule_au_format_attendu(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-MAT-1');

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'AGOSSOU',
            'prenoms' => 'Koffi',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-03-10',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $response = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
            'type' => TypeInscription::NOUVELLE->value,
        ])->assertStatus(201);

        $response->assertJsonPath('statut', 'active')
            ->assertJsonPath('type', 'nouvelle')
            ->assertJsonPath('eleve.matricule', '2026-00001');

        $this->assertDatabaseHas('eleves', [
            'id' => $eleve->id,
            'matricule' => '2026-00001',
        ]);

        // Vérification dans EleveResource (show) : matricule + inscription_courante (classe, niveau)
        $this->getJson("/api/eleves/{$eleve->id}")
            ->assertOk()
            ->assertJsonPath('matricule', '2026-00001')
            ->assertJsonPath('inscription_courante.classe.libelle', '6e A')
            ->assertJsonPath('inscription_courante.classe.niveau.libelle', '6e');
    }

    public function test_deux_eleves_inscrits_a_la_suite_obtiennent_des_sequences_consecutives_et_uniques(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-MAT-2');

        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'ELEVE',
            'prenoms' => 'Un',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'ELEVE',
            'prenoms' => 'Deux',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-02-02',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $r1 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve1->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $r2 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve2->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $this->assertSame('2026-00001', $r1->json('eleve.matricule'));
        $this->assertSame('2026-00002', $r2->json('eleve.matricule'));
    }

    public function test_matricule_inchange_a_la_reinscription_sur_lannee_suivante(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Reinscription',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-REINSC',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $annee2025 = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => false,
        ]);

        $annee2026 = AnneeScolaire::withoutGlobalScopes()->create([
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

        $niveau5e = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '5e',
            'ordre' => 2,
        ]);

        $classe6e2025 = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee2025->id,
            'niveau_id' => $niveau6e->id,
            'libelle' => '6e A',
        ]);

        $classe5e2026 = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee2026->id,
            'niveau_id' => $niveau5e->id,
            'libelle' => '5e A',
        ]);

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'DOSSOU',
            'prenoms' => 'Clarisse',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-06-15',
            'lieu_naissance' => 'Porto-Novo',
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // Première inscription en 2025-2026 -> matricule 2025-00001
        $ins1 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $classe6e2025->id,
            'annee_scolaire_id' => $annee2025->id,
            'type' => TypeInscription::NOUVELLE->value,
        ])->assertStatus(201);

        $this->assertSame('2025-00001', $ins1->json('eleve.matricule'));

        // Réinscription en 2026-2027 -> matricule conservé à vie (2025-00001)
        $ins2 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $classe5e2026->id,
            'annee_scolaire_id' => $annee2026->id,
            'type' => TypeInscription::REINSCRIPTION->value,
        ])->assertStatus(201);

        $this->assertSame('2025-00001', $ins2->json('eleve.matricule'));
    }

    public function test_sequences_matricules_independantes_entre_deux_etablissements(): void
    {
        $ctxA = $this->creerContexteEtablissement('CEG-SEQ-A');
        $ctxB = $this->creerContexteEtablissement('CEG-SEQ-B');

        $eleveA = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxA['etablissement']->id,
            'nom' => 'ELEVE A',
            'prenoms' => 'Premier',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleveB = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxB['etablissement']->id,
            'nom' => 'ELEVE B',
            'prenoms' => 'Premier',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Parakou',
        ]);

        Sanctum::actingAs($ctxA['directeur'], [Role::DIRECTEUR->value]);
        $rA = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleveA->id,
            'classe_id' => $ctxA['classe']->id,
        ])->assertStatus(201);

        Sanctum::actingAs($ctxB['directeur'], [Role::DIRECTEUR->value]);
        $rB = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleveB->id,
            'classe_id' => $ctxB['classe']->id,
        ])->assertStatus(201);

        $this->assertSame('2026-00001', $rA->json('eleve.matricule'));
        $this->assertSame('2026-00001', $rB->json('eleve.matricule'));
    }

    public function test_double_inscription_active_dans_la_meme_annee_renvoie_422(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-DBL-INS');

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'ZINSOU',
            'prenoms' => 'Marc',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-05-05',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['eleve_id']);
    }

    public function test_isolation_impossible_dinscrire_un_eleve_ou_dutiliser_une_classe_dun_autre_etablissement(): void
    {
        $ctxA = $this->creerContexteEtablissement('CEG-ISO-A');
        $ctxB = $this->creerContexteEtablissement('CEG-ISO-B');

        $eleveA = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxA['etablissement']->id,
            'nom' => 'ELEVE A',
            'prenoms' => 'Iso',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleveB = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxB['etablissement']->id,
            'nom' => 'ELEVE B',
            'prenoms' => 'Iso',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Parakou',
        ]);

        Sanctum::actingAs($ctxA['directeur'], [Role::DIRECTEUR->value]);

        // Élève de B avec classe de A -> 404
        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleveB->id,
            'classe_id' => $ctxA['classe']->id,
        ])->assertStatus(404);

        // Élève de A avec classe de B -> 404
        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleveA->id,
            'classe_id' => $ctxB['classe']->id,
        ])->assertStatus(404);
    }

    public function test_reinscription_de_masse_retourne_le_resume_avec_eleves_ignores_deja_inscrits(): void
    {
        $etablissement = Etablissement::create([
            'nom' => 'CEG Masse',
            'type' => TypeEtablissement::CEG,
            'code' => 'CEG-MASSE',
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $annee2025 = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => false,
        ]);

        $annee2026 = AnneeScolaire::withoutGlobalScopes()->create([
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

        $niveau5e = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '5e',
            'ordre' => 2,
        ]);

        $classeSource = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee2025->id,
            'niveau_id' => $niveau6e->id,
            'libelle' => '6e A',
        ]);

        $classeCible = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee2026->id,
            'niveau_id' => $niveau5e->id,
            'libelle' => '5e A',
        ]);

        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ELEVE 1',
            'prenoms' => 'Masse',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'ELEVE 2',
            'prenoms' => 'DejaInscrit',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-02-02',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($directeur, [Role::DIRECTEUR->value]);

        // Inscrire les 2 élèves en 2025-2026
        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve1->id,
            'classe_id' => $classeSource->id,
            'annee_scolaire_id' => $annee2025->id,
        ])->assertStatus(201);

        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve2->id,
            'classe_id' => $classeSource->id,
            'annee_scolaire_id' => $annee2025->id,
        ])->assertStatus(201);

        // Pré-inscrire eleve2 en 2026-2027
        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve2->id,
            'classe_id' => $classeCible->id,
            'annee_scolaire_id' => $annee2026->id,
            'type' => TypeInscription::REINSCRIPTION->value,
        ])->assertStatus(201);

        // Réinscription de masse de toute la classe source vers la classe cible
        $masseResp = $this->postJson('/api/inscriptions/reinscription-masse', [
            'classe_source_id' => $classeSource->id,
            'classe_cible_id' => $classeCible->id,
            'type' => TypeInscription::REINSCRIPTION->value,
        ])->assertOk();

        $masseResp->assertJsonPath('inscrits', 1)
            ->assertJsonCount(1, 'ignorees')
            ->assertJsonPath('ignorees.0.eleve_id', $eleve2->id);
    }

    public function test_changement_de_classe_dans_la_meme_annee(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-CHG-CL');

        $niveau5e = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'libelle' => '5e',
            'ordre' => 2,
        ]);

        $nouvelleClasse = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'niveau_id' => $niveau5e->id,
            'libelle' => '5e A',
        ]);

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'David',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-07-07',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $ins = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201)->json();

        $this->putJson("/api/inscriptions/{$ins['id']}/classe", [
            'classe_id' => $nouvelleClasse->id,
        ])->assertOk()
            ->assertJsonPath('classe_id', $nouvelleClasse->id)
            ->assertJsonPath('classe.libelle', '5e A')
            ->assertJsonPath('classe.niveau.libelle', '5e');
    }

    public function test_annulation_dune_inscription_permet_une_nouvelle_inscription_sur_la_meme_annee(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-ANNUL');

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'SOGLO',
            'prenoms' => 'Rita',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-09-09',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $ins1 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201)->json();

        // Annulation (statut annulee + soft delete)
        $this->deleteJson("/api/inscriptions/{$ins1['id']}")
            ->assertOk();

        $this->assertDatabaseHas('inscriptions', [
            'id' => $ins1['id'],
            'statut' => 'annulee',
        ]);

        // Nouvelle inscription autorisée sur la même année et conserve le même matricule
        $ins2 = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $this->assertSame('2026-00001', $ins2->json('eleve.matricule'));
    }

    public function test_liste_des_eleves_dune_classe_pour_lannee_courante(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-LISTE-CL');

        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'ABALO',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'BELLO',
            'prenoms' => 'Amina',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-02-02',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve1->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve2->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201);

        $this->getJson("/api/classes/{$ctx['classe']->id}/eleves")
            ->assertOk()
            ->assertJsonPath('effectif', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'ABALO')
            ->assertJsonPath('data.1.nom', 'BELLO');
    }

    public function test_droits_enseignant_en_lecture_seule_sur_ses_classes_et_parent_recoit_403(): void
    {
        $ctx = $this->creerContexteEtablissement('CEG-DROITS-INS');

        $autreClasse = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'niveau_id' => $ctx['niveau']->id,
            'libelle' => '6e B',
        ]);

        $matiere = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $userEns = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $ctx['etablissement']->id,
            'actif' => true,
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'user_id' => $userEns->id,
            'nom' => 'PROF',
            'prenoms' => 'Maths',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $matiere->id,
        ]);

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'ELEVE',
            'prenoms' => 'Classe6eA',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);
        $ins = $this->postJson('/api/inscriptions', [
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
        ])->assertStatus(201)->json();

        // Enseignant : lecture autorisée sur ses classes, 403 sur une autre classe et 403 en écriture
        Sanctum::actingAs($userEns, [Role::ENSEIGNANT->value]);

        $this->getJson('/api/inscriptions')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson("/api/classes/{$ctx['classe']->id}/eleves")
            ->assertOk()
            ->assertJsonPath('effectif', 1);

        $this->getJson("/api/classes/{$autreClasse->id}/eleves")
            ->assertStatus(403);

        $this->postJson('/api/inscriptions', [])->assertStatus(403);
        $this->postJson('/api/inscriptions/reinscription-masse', [])->assertStatus(403);
        $this->putJson("/api/inscriptions/{$ins['id']}/classe", [])->assertStatus(403);
        $this->deleteJson("/api/inscriptions/{$ins['id']}")->assertStatus(403);

        // Parent : 403 partout
        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $ctx['etablissement']->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        $this->getJson('/api/inscriptions')->assertStatus(403);
        $this->postJson('/api/inscriptions', [])->assertStatus(403);
        $this->getJson("/api/classes/{$ctx['classe']->id}/eleves")->assertStatus(403);
    }
}
