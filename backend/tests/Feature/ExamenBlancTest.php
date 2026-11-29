<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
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
use App\Models\Note;
use App\Models\Periode;
use App\Models\SessionExamenBlanc;
use App\Models\User;
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamenBlancTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissement;
    private AnneeScolaire $anneeScolaire;
    private Periode $semestre1;
    private Niveau $niveau3eme;
    private Classe $classeExamen;
    private Classe $classeNonExamen;
    private Matiere $maths;
    private Enseignant $enseignant;
    private User $directeur;
    private User $admin;
    private User $enseignantUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etablissement = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-EB',
            'email' => 'contact@ccpa-eb.bj',
            'statut' => true,
        ]);

        $this->anneeScolaire = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);
        $this->anneeScolaire->genererPeriodesParDefaut();

        $this->semestre1 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $this->anneeScolaire->id)
            ->where('numero', 1)
            ->firstOrFail();

        $this->niveau3eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Troisième',
            'ordre' => 4,
        ]);

        // Classe d'examen (ex: 3ème BEPC)
        $this->classeExamen = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'niveau_id' => $this->niveau3eme->id,
            'libelle' => '3ème A (Examen)',
            'est_classe_examen' => true,
        ]);

        // Classe ordinaire (non-examen, ex: 5ème)
        $this->classeNonExamen = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'niveau_id' => $this->niveau3eme->id,
            'libelle' => '5ème B',
            'est_classe_examen' => false,
        ]);

        $this->maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $this->niveau3eme->matieres()->sync([$this->maths->id => ['coefficient' => 3.0]]);

        $this->directeur = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        $this->admin = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::ADMIN->value,
            'actif' => true,
        ]);

        $this->enseignantUser = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::ENSEIGNANT->value,
            'actif' => true,
        ]);

        $this->enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'user_id' => $this->enseignantUser->id,
            'nom' => 'BIO',
            'prenoms' => 'Gérard',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);

        // Affectation pour la classe examen
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
        ]);

        // Affectation pour la classe non examen
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'classe_id' => $this->classeNonExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
        ]);
    }

    public function test_crud_session_examen_blanc_par_directeur_et_admin(): void
    {
        Sanctum::actingAs($this->directeur);

        // Création
        $storeResponse = $this->postJson('/api/sessions-examens-blancs', [
            'nom' => 'Examen blanc national n°1',
            'date_debut' => '2027-02-10',
            'date_fin' => '2027-02-12',
        ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('data.nom', 'Examen blanc national n°1')
            ->assertJsonPath('data.date_debut', '2027-02-10')
            ->assertJsonPath('data.date_fin', '2027-02-12');

        $sessionId = $storeResponse->json('data.id');

        // Liste
        $listResponse = $this->getJson('/api/sessions-examens-blancs');
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data');

        // Show
        $showResponse = $this->getJson("/api/sessions-examens-blancs/{$sessionId}");
        $showResponse->assertOk()
            ->assertJsonPath('data.id', $sessionId);

        // Update par Admin
        Sanctum::actingAs($this->admin);
        $updateResponse = $this->putJson("/api/sessions-examens-blancs/{$sessionId}", [
            'nom' => 'Examen blanc n°1 renommé',
        ]);
        $updateResponse->assertOk()
            ->assertJsonPath('data.nom', 'Examen blanc n°1 renommé');

        // Delete
        $deleteResponse = $this->deleteJson("/api/sessions-examens-blancs/{$sessionId}");
        $deleteResponse->assertOk();

        $this->assertSoftDeleted('sessions_examens_blancs', ['id' => $sessionId]);
    }

    public function test_session_examen_blanc_acces_interdit_aux_enseignants(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $this->postJson('/api/sessions-examens-blancs', [
            'nom' => 'Session refusée',
            'date_debut' => '2027-02-10',
        ])->assertForbidden();

        $this->getJson('/api/sessions-examens-blancs')->assertForbidden();
    }

    public function test_creation_classe_avec_est_classe_examen(): void
    {
        Sanctum::actingAs($this->directeur);

        $response = $this->postJson('/api/classes', [
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'niveau_id' => $this->niveau3eme->id,
            'libelle' => 'Terminale C (Examen)',
            'est_classe_examen' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('est_classe_examen', true);

        $this->assertDatabaseHas('classes', [
            'libelle' => 'Terminale C (Examen)',
            'est_classe_examen' => true,
        ]);
    }

    public function test_creation_examen_blanc_reussie_sur_classe_examen(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $response = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'titre' => 'Épreuve de Maths EB1',
            'date_evaluation' => '2027-02-15',
            'bareme' => 20,
        ]);

        $response->assertCreated()
            ->assertJsonPath('type', TypeEvaluation::EXAMEN_BLANC->value)
            ->assertJsonPath('session_examen_blanc_id', $session->id)
            ->assertJsonPath('periode_id', null);

        $this->assertDatabaseHas('evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
        ]);
    }

    public function test_examen_blanc_refuse_sur_classe_non_examen(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $response = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeNonExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'date_evaluation' => '2027-02-15',
            'bareme' => 20,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['classe_id']);
    }

    public function test_examen_blanc_refuse_avec_periode_id(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $response = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'periode_id' => $this->semestre1->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'date_evaluation' => '2027-02-15',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['periode_id']);
    }

    public function test_examen_blanc_refuse_sans_session(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $response = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'date_evaluation' => '2027-02-15',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['session_examen_blanc_id']);
    }

    public function test_devoir_refuse_avec_session_examen_blanc(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $response = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'periode_id' => $this->semestre1->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'date_evaluation' => '2027-02-15',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['session_examen_blanc_id']);
    }

    public function test_unicite_examen_blanc_par_classe_matiere_session(): void
    {
        Sanctum::actingAs($this->enseignantUser);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        // Première évaluation examen blanc : OK
        $res1 = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'date_evaluation' => '2027-02-15',
        ]);
        $res1->assertCreated();

        // Deuxième évaluation examen blanc identique : refus 422
        $res2 = $this->postJson('/api/evaluations', [
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'session_examen_blanc_id' => $session->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'date_evaluation' => '2027-02-16',
        ]);
        $res2->assertStatus(422)
            ->assertJsonValidationErrors(['session_examen_blanc_id']);
    }

    public function test_examen_blanc_est_exclu_des_moyennes_periodiques(): void
    {
        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'SOSSOU',
            'prenoms' => 'Aïcha',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2011-05-12',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $this->classeExamen->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        // Création d'une interro publiée (14/20) et d'un devoir publié (16/20) au Semestre 1
        $interro = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'periode_id' => $this->semestre1->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
            'type' => TypeEvaluation::INTERROGATION,
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $interro->id,
            'eleve_id' => $eleve->id,
            'valeur' => 14,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        $devoir = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'periode_id' => $this->semestre1->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2026-11-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $devoir->id,
            'eleve_id' => $eleve->id,
            'valeur' => 16,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        // Moyenne normale : (14 + 16) / 2 = 15.00
        $moyenneService = app(MoyenneService::class);
        $moyenneInitiale = $moyenneService->moyenneMatiere($eleve, $this->classeExamen, $this->maths, $this->semestre1);
        $this->assertEquals(15.0, $moyenneInitiale);

        // Ajout d'une évaluation EXAMEN BLANC PUBLIEE avec une note de 05/20
        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $evalExamenBlanc = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'session_examen_blanc_id' => $session->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
            'type' => TypeEvaluation::EXAMEN_BLANC,
            'date_evaluation' => '2027-02-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::create([
            'evaluation_id' => $evalExamenBlanc->id,
            'eleve_id' => $eleve->id,
            'valeur' => 5,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        // La moyenne de la matière pour le Semestre 1 doit STRICTEMENT rester 15.00
        $moyenneApresExamenBlanc = $moyenneService->moyenneMatiere($eleve, $this->classeExamen, $this->maths, $this->semestre1);
        $this->assertEquals(15.0, $moyenneApresExamenBlanc);

        // La moyenne générale pour le Semestre 1 doit aussi rester 15.00
        $moyenneGenerale = $moyenneService->moyenneGenerale($eleve, $this->semestre1);
        $this->assertEquals(15.0, $moyenneGenerale);
    }
}
