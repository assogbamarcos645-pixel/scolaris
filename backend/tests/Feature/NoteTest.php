<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un contexte complet avec 2 élèves inscrits actifs en 6e A et 1 évaluation en brouillon.
     *
     * @return array<string, mixed>
     */
    private function creerContexteNotes(string $code = 'CEG-NOTE'): array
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

        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'ABALO',
            'prenoms' => 'Koffi',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'matricule' => '2026-00002',
            'nom' => 'BELLO',
            'prenoms' => 'Amina',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-02-02',
            'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'eleve_id' => $eleve1->id,
            'classe_id' => $classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
            'date_inscription' => '2026-09-10',
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'eleve_id' => $eleve2->id,
            'classe_id' => $classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
            'date_inscription' => '2026-09-10',
        ]);

        $evaluation = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'periode_id' => $periode->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'enseignant_id' => $enseignant->id,
            'type' => TypeEvaluation::INTERROGATION,
            'titre' => 'Interrogation 1',
            'date_evaluation' => '2026-10-15',
            'bareme' => 20.00,
            'statut' => StatutEvaluation::BROUILLON,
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
            'matiere',
            'eleve1',
            'eleve2',
            'evaluation'
        );
    }

    public function test_saisie_en_masse_ok_et_lecture_de_la_grille(): void
    {
        $ctx = $this->creerContexteNotes('CEG-NOTE-1');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        // Grille initiale : les 2 élèves inscrits sont listés avec note = null
        $this->getJson("/api/evaluations/{$ctx['evaluation']->id}/notes")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.note', null)
            ->assertJsonPath('data.1.note', null);

        // Saisie en masse (1 note chiffrée + 1 élève absent avec valeur = null)
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 15.5,
                    'absent' => false,
                    'observation' => 'Très bon travail',
                ],
                [
                    'eleve_id' => $ctx['eleve2']->id,
                    'valeur' => null,
                    'absent' => true,
                    'observation' => 'Justifié',
                ],
            ],
        ])->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.valeur', 15.5)
            ->assertJsonPath('data.0.absent', false)
            ->assertJsonPath('data.1.valeur', null)
            ->assertJsonPath('data.1.absent', true);
    }

    public function test_note_superieure_au_bareme_ou_negative_est_refusee_422(): void
    {
        $ctx = $this->creerContexteNotes('CEG-NOTE-2');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        // Note > 20
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 21,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['notes.0.valeur']);

        // Note < 0
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => -1,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['notes.0.valeur']);
    }

    public function test_eleve_non_inscrit_dans_la_classe_est_refuse_422(): void
    {
        $ctx = $this->creerContexteNotes('CEG-NOTE-3');

        $eleveNonInscrit = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'nom' => 'NON INSCRIT',
            'prenoms' => 'Paul',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-04-04',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $eleveNonInscrit->id,
                    'valeur' => 12,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['notes.0.eleve_id']);
    }

    public function test_absent_avec_valeur_non_nulle_est_refuse_422(): void
    {
        $ctx = $this->creerContexteNotes('CEG-NOTE-4');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 0,
                    'absent' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['notes.0.valeur']);
    }

    public function test_isolation_entre_etablissements_sur_les_notes(): void
    {
        $ctxA = $this->creerContexteNotes('CEG-NOTE-ISO-A');
        $ctxB = $this->creerContexteNotes('CEG-NOTE-ISO-B');

        Sanctum::actingAs($ctxA['directeur'], [Role::DIRECTEUR->value]);

        $this->getJson("/api/evaluations/{$ctxB['evaluation']->id}/notes")
            ->assertStatus(404);

        $this->putJson("/api/evaluations/{$ctxB['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctxB['eleve1']->id,
                    'valeur' => 10,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(404);
    }
}
