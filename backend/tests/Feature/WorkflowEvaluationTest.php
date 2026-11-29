<?php

namespace Tests\Feature;

use App\Enums\LienParente;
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
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkflowEvaluationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un contexte complet pour tester le workflow brouillon -> validee -> publiee,
     * la traçabilité note_historiques et la visibilité parent.
     *
     * @return array<string, mixed>
     */
    private function creerContexteWorkflow(string $code = 'CEG-WF'): array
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
            'type' => TypeEvaluation::DEVOIR,
            'titre' => 'Devoir 1',
            'date_evaluation' => '2026-11-15',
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

    public function test_validation_refusee_sil_manque_des_notes_et_acceptee_quand_toutes_les_notes_sont_saisies(): void
    {
        $ctx = $this->creerContexteWorkflow('CEG-WF-1');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        // Saisir uniquement pour eleve1 (eleve2 manquant)
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 14,
                    'absent' => false,
                ],
            ],
        ])->assertOk();

        // Tentative de validation -> 422 avec liste des élèves manquants
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/valider")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['notes', 'eleves_manquants']);

        // Compléter la note de eleve2 (absent = true, valeur = null)
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve2']->id,
                    'valeur' => null,
                    'absent' => true,
                ],
            ],
        ])->assertOk();

        // Validation acceptée -> statut = validee
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/valider")
            ->assertOk()
            ->assertJsonPath('statut', 'validee');
    }

    public function test_modification_apres_validation_interdite_a_lenseignant_mais_autorisee_au_directeur_avec_motif_et_historique_cree(): void
    {
        $ctx = $this->creerContexteWorkflow('CEG-WF-2');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $saisieResp = $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 11,
                    'absent' => false,
                ],
                [
                    'eleve_id' => $ctx['eleve2']->id,
                    'valeur' => 13,
                    'absent' => false,
                ],
            ],
        ])->assertOk();

        $note1Id = $saisieResp->json('data.0.id');

        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/valider")
            ->assertOk();

        // L'enseignant ne peut plus modifier les notes après validation (403)
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 18,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(403);

        // Le directeur tente de modifier sans motif -> 422
        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 16.5,
                    'absent' => false,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['motif']);

        // Le directeur modifie avec motif -> 200 et historique créé
        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'motif' => 'Erreur de report sur la copie corrigée',
            'notes' => [
                [
                    'eleve_id' => $ctx['eleve1']->id,
                    'valeur' => 16.5,
                    'absent' => false,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.0.valeur', 16.5);

        $this->getJson("/api/notes/{$note1Id}/historique")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ancienne_valeur', 11)
            ->assertJsonPath('data.0.nouvelle_valeur', 16.5)
            ->assertJsonPath('data.0.motif', 'Erreur de report sur la copie corrigée')
            ->assertJsonPath('data.0.modifie_par', $ctx['directeur']->id);
    }

    public function test_publication_et_reouverture_reservees_au_directeur(): void
    {
        $ctx = $this->creerContexteWorkflow('CEG-WF-3');

        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                ['eleve_id' => $ctx['eleve1']->id, 'valeur' => 12, 'absent' => false],
                ['eleve_id' => $ctx['eleve2']->id, 'valeur' => 15, 'absent' => false],
            ],
        ])->assertOk();

        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/valider")->assertOk();

        // L'enseignant ne peut ni publier ni rouvrir (403)
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/publier")->assertStatus(403);
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/rouvrir", [
            'motif' => 'Test enseignant',
        ])->assertStatus(403);

        // Le directeur publie -> 200
        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/publier")
            ->assertOk()
            ->assertJsonPath('statut', 'publiee');

        // Le directeur rouvre sans motif -> 422
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/rouvrir", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motif']);

        // Le directeur rouvre avec motif -> retour à brouillon
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/rouvrir", [
            'motif' => 'Réouverture pour correction d\'une erreur de barème',
        ])->assertOk()
            ->assertJsonPath('statut', 'brouillon');
    }

    public function test_un_parent_ne_voit_que_les_notes_publiees_de_ses_propres_enfants(): void
    {
        $ctx = $this->creerContexteWorkflow('CEG-WF-4');

        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $ctx['etablissement']->id,
            'actif' => true,
        ]);

        $ficheParent = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'user_id' => $parentUser->id,
            'nom' => 'ABALO',
            'prenoms' => 'Parent',
            'telephone' => '+2290197123456',
        ]);

        // Rattacher uniquement eleve1 à ce parent
        $ctx['eleve1']->parents()->attach($ficheParent->id, [
            'lien' => LienParente::PERE->value,
            'est_contact_principal' => true,
        ]);

        // Saisir et valider les notes (mais PAS encore publiées)
        Sanctum::actingAs($ctx['userEns'], [Role::ENSEIGNANT->value]);

        $this->putJson("/api/evaluations/{$ctx['evaluation']->id}/notes", [
            'notes' => [
                ['eleve_id' => $ctx['eleve1']->id, 'valeur' => 17, 'absent' => false],
                ['eleve_id' => $ctx['eleve2']->id, 'valeur' => 14, 'absent' => false],
            ],
        ])->assertOk();

        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/valider")->assertOk();

        // Tant que l'évaluation est seulement validée (non publiée), le parent ne voit aucune note
        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/notes")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Et le parent reçoit 403 s'il tente de consulter les notes d'un enfant qui n'est pas le sien (eleve2)
        $this->getJson("/api/eleves/{$ctx['eleve2']->id}/notes")
            ->assertStatus(403);

        // Publication par le directeur
        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);
        $this->postJson("/api/evaluations/{$ctx['evaluation']->id}/publier")->assertOk();

        // Maintenant le parent voit la note publiée de son enfant eleve1
        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/notes?periode_id={$ctx['periode']->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.valeur', 17);
    }
}
