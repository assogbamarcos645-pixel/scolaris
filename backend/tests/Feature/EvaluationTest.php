<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un contexte complet d'établissement avec directeur, enseignant affecté (6e A / Maths),
     * année courante 2026-2027, Semestre 1, niveau 6e, classe 6e A et matière Mathématiques.
     *
     * @return array{
     *   etablissement: Etablissement,
     *   directeur: User,
     *   userEns: User,
     *   enseignant: Enseignant,
     *   annee: AnneeScolaire,
     *   periode: Periode,
     *   niveau: Niveau,
     *   classe: Classe,
     *   matiere: Matiere
     * }
     */
    private function creerContexteEvaluation(string $code = 'CEG-EVAL'): array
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

        $userEns = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'user_id' => $userEns->id,
            'nom' => 'AKPLOGAN',
            'prenoms' => 'Serge',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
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
        $annee->genererPeriodesParDefaut();

        $periode = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->where('numero', 1)
            ->firstOrFail();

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

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
        ]);

        return compact(
            'etablissement',
            'directeur',
            'userEns',
            'enseignant',
            'annee',
            'periode',
            'niveau',
            'classe',
            'matiere'
        );
    }

    public function test_creation_par_un_enseignant_affecte(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-1');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $response = $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'titre' => 'Interrogation n°1',
            'date_evaluation' => '2026-10-15',
            'bareme' => 20,
        ])->assertStatus(201);

        $response->assertJsonPath('type', 'interrogation')
            ->assertJsonPath('statut', 'brouillon')
            ->assertJsonPath('bareme', 20)
            ->assertJsonPath('classe.libelle', '6e A')
            ->assertJsonPath('matiere.code', 'MATH')
            ->assertJsonPath('periode.numero', 1)
            ->assertJsonPath('enseignant.id', $ctx['enseignant']->id);
    }

    public function test_refus_403_pour_une_classe_ou_matiere_non_affectee_a_lenseignant(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-2');

        $autreMatiere = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'libelle' => 'Français',
            'code' => 'FR',
        ]);

        $autreClasse = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'niveau_id' => $ctx['niveau']->id,
            'libelle' => '6e B',
        ]);

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        // Matière non affectée
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $autreMatiere->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'date_evaluation' => '2026-10-15',
        ])->assertStatus(403);

        // Classe non affectée
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $autreClasse->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'date_evaluation' => '2026-10-15',
        ])->assertStatus(403);
    }

    public function test_limite_de_2_devoirs_par_classe_matiere_periode_renvoie_422_au_dela(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-3');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        // Devoir 1 -> 201
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 1',
            'date_evaluation' => '2026-11-05',
        ])->assertStatus(201);

        // Devoir 2 -> 201
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 2',
            'date_evaluation' => '2026-12-10',
        ])->assertStatus(201);

        // Devoir 3 -> 422
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 3 interdit',
            'date_evaluation' => '2027-01-10',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['type']);

        // En revanche, une interrogation supplémentaire reste autorisée -> 201
        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'titre' => 'Interrogation 1',
            'date_evaluation' => '2027-01-12',
        ])->assertStatus(201);
    }

    public function test_type_composition_est_refuse_422(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-4');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => 'composition',
            'date_evaluation' => '2026-12-15',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_modification_et_suppression_interdites_pour_lenseignant_apres_validation_mais_autorisees_pour_le_directeur(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-5');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $eval = $this->postJson('/api/evaluations', [
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir initial',
            'date_evaluation' => '2026-11-15',
        ])->assertStatus(201)->json();

        // Tant que c'est en brouillon, l'enseignant peut modifier
        $this->putJson("/api/evaluations/{$eval['id']}", [
            'titre' => 'Devoir modifié en brouillon',
        ])->assertOk()
            ->assertJsonPath('titre', 'Devoir modifié en brouillon');

        // Le directeur valide l'évaluation
        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->putJson("/api/evaluations/{$eval['id']}", [
            'statut' => StatutEvaluation::VALIDEE->value,
        ])->assertOk()
            ->assertJsonPath('statut', 'validee');

        // L'enseignant ne peut plus ni modifier ni supprimer l'évaluation validée (403)
        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->putJson("/api/evaluations/{$eval['id']}", [
            'titre' => 'Tentative modification après validation',
        ])->assertStatus(403);

        $this->deleteJson("/api/evaluations/{$eval['id']}")
            ->assertStatus(403);

        // Le directeur peut toujours la modifier et la supprimer
        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->putJson("/api/evaluations/{$eval['id']}", [
            'titre' => 'Modifié par le directeur',
        ])->assertOk()
            ->assertJsonPath('titre', 'Modifié par le directeur');

        $this->deleteJson("/api/evaluations/{$eval['id']}")
            ->assertOk();

        $this->assertSoftDeleted('evaluations', ['id' => $eval['id']]);
    }

    public function test_isolation_entre_etablissements_et_visibilite_propre_a_lenseignant(): void
    {
        $ctxA = $this->creerContexteEvaluation('CEG-EV-ISO-A');
        $ctxB = $this->creerContexteEvaluation('CEG-EV-ISO-B');

        $evalB = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxB['etablissement']->id,
            'annee_scolaire_id' => $ctxB['annee']->id,
            'periode_id' => $ctxB['periode']->id,
            'classe_id' => $ctxB['classe']->id,
            'matiere_id' => $ctxB['matiere']->id,
            'enseignant_id' => $ctxB['enseignant']->id,
            'type' => TypeEvaluation::INTERROGATION,
            'titre' => 'Éval Établissement B',
            'date_evaluation' => '2026-10-20',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        // Directeur A ne voit ni ne modifie l'évaluation de B (404)
        Sanctum::actingAs($ctxA['directeur'], [Role::DIRECTEUR->value]);

        $this->getJson('/api/evaluations')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/api/evaluations/{$evalB->id}")->assertStatus(404);
        $this->putJson("/api/evaluations/{$evalB->id}", ['titre' => 'HACK'])->assertStatus(404);
        $this->deleteJson("/api/evaluations/{$evalB->id}")->assertStatus(404);

        // Un autre enseignant du même établissement A ne voit que ses propres évaluations
        $autreEns = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxA['etablissement']->id,
            'nom' => 'AUTRE',
            'prenoms' => 'Prof',
            'sexe' => Sexe::FEMININ,
            'actif' => true,
        ]);

        $evalAutreEnsA = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctxA['etablissement']->id,
            'annee_scolaire_id' => $ctxA['annee']->id,
            'periode_id' => $ctxA['periode']->id,
            'classe_id' => $ctxA['classe']->id,
            'matiere_id' => $ctxA['matiere']->id,
            'enseignant_id' => $autreEns->id,
            'type' => TypeEvaluation::INTERROGATION,
            'titre' => 'Éval Autre Prof A',
            'date_evaluation' => '2026-10-22',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        Sanctum::actingAs($ctxA['userEns'], [Role::ENSEIGNANT->value]);

        $this->getJson('/api/evaluations')->assertOk()->assertJsonPath('total', 0);
        $this->getJson("/api/evaluations/{$evalAutreEnsA->id}")->assertStatus(403);
    }

    public function test_acces_refuse_au_role_parent(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-PARENT');

        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $ctx['etablissement']->id,
            'actif' => true,
        ]);

        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        $this->getJson('/api/evaluations')->assertStatus(403);
        $this->postJson('/api/evaluations', [])->assertStatus(403);
    }

    public function test_filtres_de_la_liste_des_evaluations(): void
    {
        $ctx = $this->creerContexteEvaluation('CEG-EV-FILTRES');

        $periode2 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $ctx['annee']->id)
            ->where('numero', 2)
            ->firstOrFail();

        Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'type' => TypeEvaluation::INTERROGATION,
            'titre' => 'Interro S1',
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'periode_id' => $periode2->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR,
            'titre' => 'Devoir S2',
            'date_evaluation' => '2027-03-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->getJson('/api/evaluations?type=interrogation')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.titre', 'Interro S1');

        $this->getJson('/api/evaluations?statut=publiee')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.titre', 'Devoir S2');

        $this->getJson("/api/evaluations?periode_id={$periode2->id}&classe_id={$ctx['classe']->id}&matiere_id={$ctx['matiere']->id}")
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.titre', 'Devoir S2');
    }
}
