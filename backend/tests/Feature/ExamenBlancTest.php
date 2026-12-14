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
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\SessionExamenBlanc;
use App\Models\User;
use App\Services\ExamenBlancService;
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
    private Matiere $physique;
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

        $this->physique = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Physique-Chimie',
            'code' => 'SPCT',
        ]);

        $this->niveau3eme->matieres()->sync([
            $this->maths->id => ['coefficient' => 3.0],
            $this->physique->id => ['coefficient' => 2.0],
        ]);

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

        // Affectations pour la classe examen
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
        ]);
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->physique->id,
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

        // L'enseignant peut consulter la liste des sessions (pour ses résultats d'examens blancs)
        // mais ne peut ni en créer, ni en modifier, ni en supprimer.
        $this->getJson('/api/sessions-examens-blancs')->assertOk();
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

    public function test_examen_blanc_publie_ne_modifie_pas_la_moyenne_generale_de_periode(): void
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

        // Création d'une interro publiée (14/20) et d'un devoir publié (16/20) en Maths au Semestre 1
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
        $moyenneGeneraleInitiale = $moyenneService->moyenneGenerale($eleve, $this->semestre1);
        $this->assertEquals(15.0, $moyenneInitiale);
        $this->assertEquals(15.0, $moyenneGeneraleInitiale);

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

        // Vérification stricte : le résultat avec examen blanc publié est IDENTIQUE au résultat sans examen blanc
        $moyenneApresExamenBlanc = $moyenneService->moyenneMatiere($eleve, $this->classeExamen, $this->maths, $this->semestre1);
        $moyenneGeneraleApres = $moyenneService->moyenneGenerale($eleve, $this->semestre1);

        $this->assertEquals($moyenneInitiale, $moyenneApresExamenBlanc);
        $this->assertEquals($moyenneGeneraleInitiale, $moyenneGeneraleApres);
    }

    public function test_calcul_moyenne_et_rang_examen_blanc(): void
    {
        // 2 élèves dans la classe examen
        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'AGOSSOU',
            'prenoms' => 'Béatrice',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2011-01-10',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $eleve1->id,
            'classe_id' => $this->classeExamen->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00002',
            'nom' => 'DOSSOU',
            'prenoms' => 'Christian',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-04-15',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $eleve2->id,
            'classe_id' => $this->classeExamen->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        // Évaluation Maths (coeff 3)
        $evalMaths = Evaluation::withoutGlobalScopes()->create([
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

        // Évaluation Physique (coeff 2)
        $evalPhysique = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'session_examen_blanc_id' => $session->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->physique->id,
            'enseignant_id' => $this->enseignant->id,
            'type' => TypeEvaluation::EXAMEN_BLANC,
            'date_evaluation' => '2027-02-16',
            'bareme' => 40, // Barème sur 40 ramené sur 20
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        // Notes Eleve 1 : Maths 15/20, Physique 30/40 (= 15/20)
        // Moyenne Eleve 1 = (15*3 + 15*2) / 5 = 15.00
        Note::create([
            'evaluation_id' => $evalMaths->id,
            'eleve_id' => $eleve1->id,
            'valeur' => 15,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);
        Note::create([
            'evaluation_id' => $evalPhysique->id,
            'eleve_id' => $eleve1->id,
            'valeur' => 30, // 30/40 = 15/20
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        // Notes Eleve 2 : Maths 12/20, Physique 20/40 (= 10/20)
        // Moyenne Eleve 2 = (12*3 + 10*2) / 5 = (36 + 20) / 5 = 56 / 5 = 11.20
        Note::create([
            'evaluation_id' => $evalMaths->id,
            'eleve_id' => $eleve2->id,
            'valeur' => 12,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);
        Note::create([
            'evaluation_id' => $evalPhysique->id,
            'eleve_id' => $eleve2->id,
            'valeur' => 20, // 20/40 = 10/20
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        $service = app(ExamenBlancService::class);

        $moyenne1 = $service->moyenneExamenBlanc($eleve1, $session, $this->classeExamen);
        $rang1 = $service->rangExamenBlanc($eleve1, $this->classeExamen, $session);
        $this->assertEquals(15.00, $moyenne1);
        $this->assertEquals(1, $rang1);

        $moyenne2 = $service->moyenneExamenBlanc($eleve2, $session, $this->classeExamen);
        $rang2 = $service->rangExamenBlanc($eleve2, $this->classeExamen, $session);
        $this->assertEquals(11.20, $moyenne2);
        $this->assertEquals(2, $rang2);

        // Test Endpoint résultat de classe
        Sanctum::actingAs($this->directeur);
        $resClasse = $this->getJson("/api/classes/{$this->classeExamen->id}/examens-blancs/{$session->id}/resultats");
        $resClasse->assertOk()
            ->assertJsonPath('effectif', 2)
            ->assertJsonPath('statistiques.plus_forte_moyenne', 15)
            ->assertJsonPath('statistiques.plus_faible_moyenne', 11.2)
            ->assertJsonPath('statistiques.moyenne_classe', 13.1); // (15 + 11.2) / 2 = 13.1
    }

    public function test_examen_blanc_non_publie_est_ignore(): void
    {
        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'HOUNGBO',
            'prenoms' => 'Valère',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-06-20',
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

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        // Examen blanc au statut BROUILLON (non publié)
        $evalBrouillon = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'session_examen_blanc_id' => $session->id,
            'classe_id' => $this->classeExamen->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->enseignant->id,
            'type' => TypeEvaluation::EXAMEN_BLANC,
            'date_evaluation' => '2027-02-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        Note::create([
            'evaluation_id' => $evalBrouillon->id,
            'eleve_id' => $eleve->id,
            'valeur' => 18,
            'absent' => false,
            'saisi_par' => $this->enseignantUser->id,
        ]);

        $service = app(ExamenBlancService::class);
        $this->assertNull($service->moyenneExamenBlanc($eleve, $session, $this->classeExamen));
    }

    public function test_parent_consulte_exclusivement_ses_propres_enfants(): void
    {
        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'KOUDJO',
            'prenoms' => 'Aline',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2011-02-14',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $eleve1->id,
            'classe_id' => $this->classeExamen->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00002',
            'nom' => 'MENSAH',
            'prenoms' => 'David',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-03-18',
            'lieu_naissance' => 'Ouidah',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $eleve2->id,
            'classe_id' => $this->classeExamen->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        // Créer utilisateur parent lié seulement à $eleve1
        $parentUser = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::PARENT->value,
            'actif' => true,
        ]);
        $parentModel = ParentEleve::create([
            'etablissement_id' => $this->etablissement->id,
            'user_id' => $parentUser->id,
            'nom' => 'KOUDJO',
            'prenoms' => 'Michel',
            'telephone' => '22997000011',
            'profession' => 'Ingénieur',
            'actif' => true,
        ]);

        DB::table('eleve_parent')->insert([
            'eleve_id' => $eleve1->id,
            'parent_id' => $parentModel->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeScolaire->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        Sanctum::actingAs($parentUser);

        // Consultation de son enfant : autorisé (200 OK)
        $resEnfant = $this->getJson("/api/eleves/{$eleve1->id}/examens-blancs/{$session->id}");
        $resEnfant->assertOk()
            ->assertJsonPath('eleve.id', $eleve1->id);

        // Consultation d'un autre élève : interdit (403 Forbidden)
        $resAutre = $this->getJson("/api/eleves/{$eleve2->id}/examens-blancs/{$session->id}");
        $resAutre->assertForbidden();
    }
}
