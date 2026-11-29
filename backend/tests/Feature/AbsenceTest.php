<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Enums\TypeEtablissement;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use App\Services\AbsenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsenceTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private Periode $semestre1A;
    private Periode $semestre2A;
    private Classe $classeA;
    private Matiere $mathsA;
    private Eleve $eleve1;
    private Eleve $eleve2;
    private User $directeurA;
    private User $adminA;
    private User $enseignantUserAffecte;
    private Enseignant $enseignantAffecte;
    private User $enseignantUserNonAffecte;
    private Enseignant $enseignantNonAffecte;
    private User $parentUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-ABS',
            'email' => 'contact@ccpa-abs.bj',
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
        $this->anneeA->genererPeriodesParDefaut();

        $this->semestre1A = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $this->anneeA->id)
            ->where('numero', 1)
            ->firstOrFail();

        $this->semestre2A = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $this->anneeA->id)
            ->where('numero', 2)
            ->firstOrFail();

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Troisième',
            'ordre' => 4,
        ]);

        $this->classeA = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $niveau->id,
            'libelle' => '3ème A',
            'est_classe_examen' => true,
        ]);

        $this->mathsA = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        // Élèves inscrits
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00001',
            'nom' => 'ADJIBO',
            'prenoms' => 'Ariel',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-03-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00002',
            'nom' => 'BOSSOU',
            'prenoms' => 'Béatrice',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2011-05-15',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classeA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        // Utilisateurs et rôles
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

        $this->enseignantUserAffecte = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ENSEIGNANT->value,
            'actif' => true,
        ]);
        $this->enseignantAffecte = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->enseignantUserAffecte->id,
            'nom' => 'KPADONOU',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classeA->id,
            'matiere_id' => $this->mathsA->id,
            'enseignant_id' => $this->enseignantAffecte->id,
        ]);

        $this->enseignantUserNonAffecte = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ENSEIGNANT->value,
            'actif' => true,
        ]);
        $this->enseignantNonAffecte = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->enseignantUserNonAffecte->id,
            'nom' => 'TOSSOU',
            'prenoms' => 'Paul',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Français',
            'actif' => true,
        ]);

        // Parent lié à eleve1
        $this->parentUser = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::PARENT->value,
            'actif' => true,
        ]);
        $parentModel = ParentEleve::create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentUser->id,
            'nom' => 'ADJIBO',
            'prenoms' => 'Corneille',
            'telephone' => '22997112233',
            'actif' => true,
        ]);
        DB::table('eleve_parent')->insert([
            'eleve_id' => $this->eleve1->id,
            'parent_id' => $parentModel->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Établissement B pour tester l'isolation
        $this->etablissementB = Etablissement::create([
            'nom' => 'Collège Mgr Steinmetz',
            'type' => TypeEtablissement::CEG,
            'code' => 'CMS-ABS',
            'email' => 'contact@cms-abs.bj',
            'statut' => true,
        ]);
    }

    public function test_saisie_valide_unitaire_par_enseignant_affecte(): void
    {
        Sanctum::actingAs($this->enseignantUserAffecte);

        $response = $this->postJson('/api/absences', [
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
            'matiere_id' => $this->mathsA->id,
            'motif' => 'Maladie',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.eleve_id', $this->eleve1->id)
            ->assertJsonPath('data.classe_id', $this->classeA->id)
            ->assertJsonPath('data.periode_id', $this->semestre1A->id)
            ->assertJsonPath('data.type', TypeAbsence::ABSENCE->value)
            ->assertJsonPath('data.justifiee', false);

        $this->assertDatabaseHas('absences', [
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'justifiee' => false,
        ]);
    }

    public function test_saisie_retard_avec_duree_minutes(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson('/api/absences', [
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'date' => '2026-10-16',
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 25,
            'motif' => 'Panne de transport',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', TypeAbsence::RETARD->value)
            ->assertJsonPath('data.duree_minutes', 25);

        $this->assertDatabaseHas('absences', [
            'eleve_id' => $this->eleve1->id,
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 25,
        ]);
    }

    public function test_saisie_en_masse_appel_classe(): void
    {
        Sanctum::actingAs($this->enseignantUserAffecte);

        $response = $this->postJson("/api/classes/{$this->classeA->id}/absences/appel", [
            'date' => '2026-11-03',
            'matiere_id' => $this->mathsA->id,
            'absences' => [
                [
                    'eleve_id' => $this->eleve1->id,
                    'type' => TypeAbsence::ABSENCE->value,
                    'motif' => 'Absent au cours',
                ],
                [
                    'eleve_id' => $this->eleve2->id,
                    'type' => TypeAbsence::RETARD->value,
                    'duree_minutes' => 15,
                    'motif' => 'Arrivée tardive',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('count', 2);

        $this->assertDatabaseHas('absences', [
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-11-03',
            'type' => TypeAbsence::ABSENCE->value,
        ]);
        $this->assertDatabaseHas('absences', [
            'eleve_id' => $this->eleve2->id,
            'date' => '2026-11-03',
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 15,
        ]);
    }

    public function test_date_hors_periode_refusee(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Date en juillet 2026 (avant le début de l'année scolaire)
        $response = $this->postJson('/api/absences', [
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'date' => '2026-07-20',
            'type' => TypeAbsence::ABSENCE->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_eleve_non_inscrit_dans_la_classe_refuse(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Élève non inscrit dans cette classe
        $eleveNonInscrit = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00099',
            'nom' => 'ZANNOU',
            'prenoms' => 'Gilles',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-07-10',
            'lieu_naissance' => 'Abomey',
            'actif' => true,
        ]);

        $response = $this->postJson('/api/absences', [
            'eleve_id' => $eleveNonInscrit->id,
            'classe_id' => $this->classeA->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['eleve_id']);
    }

    public function test_enseignant_non_affecte_acces_refuse(): void
    {
        Sanctum::actingAs($this->enseignantUserNonAffecte);

        $this->postJson('/api/absences', [
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
        ])->assertForbidden();

        $this->postJson("/api/classes/{$this->classeA->id}/absences/appel", [
            'date' => '2026-10-15',
            'absences' => [
                ['eleve_id' => $this->eleve1->id, 'type' => TypeAbsence::ABSENCE->value],
            ],
        ])->assertForbidden();

        $this->getJson("/api/classes/{$this->classeA->id}/absences")->assertForbidden();
    }

    public function test_justification_reservee_au_directeur_et_admin(): void
    {
        $absence = Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => false,
            'saisi_par_user_id' => $this->enseignantUserAffecte->id,
        ]);

        // 1. Enseignant tente de justifier -> Refusé (403 car la route est réservée à admin,directeur)
        Sanctum::actingAs($this->enseignantUserAffecte);
        $this->patchJson("/api/absences/{$absence->id}/justifier", [
            'motif' => 'Certificat médical reçu',
        ])->assertForbidden();

        // 2. Directeur justifie -> Réussite
        Sanctum::actingAs($this->directeurA);
        $resDirecteur = $this->patchJson("/api/absences/{$absence->id}/justifier", [
            'motif' => 'Certificat médical délivré par le Dr HOUNKPONOU',
        ]);
        $resDirecteur->assertOk()
            ->assertJsonPath('data.justifiee', true)
            ->assertJsonPath('data.motif', 'Certificat médical délivré par le Dr HOUNKPONOU');

        $this->assertDatabaseHas('absences', [
            'id' => $absence->id,
            'justifiee' => true,
            'motif' => 'Certificat médical délivré par le Dr HOUNKPONOU',
        ]);
    }

    public function test_suppression_absence_reservee_au_directeur_et_admin(): void
    {
        $absence = Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => false,
            'saisi_par_user_id' => $this->enseignantUserAffecte->id,
        ]);

        // Enseignant : refusé
        Sanctum::actingAs($this->enseignantUserAffecte);
        $this->deleteJson("/api/absences/{$absence->id}")->assertForbidden();

        // Admin : succès (soft delete)
        Sanctum::actingAs($this->adminA);
        $this->deleteJson("/api/absences/{$absence->id}")->assertOk();

        $this->assertSoftDeleted('absences', ['id' => $absence->id]);
    }

    public function test_parent_consulte_exclusivement_ses_enfants(): void
    {
        Sanctum::actingAs($this->parentUser);

        // Consultation de son enfant eleve1 -> OK
        $resEnfant = $this->getJson("/api/eleves/{$this->eleve1->id}/absences");
        $resEnfant->assertOk()
            ->assertJsonPath('eleve_id', $this->eleve1->id);

        // Consultation d'un autre enfant eleve2 -> 403 Forbidden
        $resAutre = $this->getJson("/api/eleves/{$this->eleve2->id}/absences");
        $resAutre->assertForbidden();
    }

    public function test_calcul_manuel_des_totaux_eleve_et_classe(): void
    {
        // Eleve 1 :
        // 1 absence justifiée
        // 1 absence non justifiée
        // 1 retard justifié de 15 minutes
        // 1 retard non justifié de 45 minutes
        // Total retards = 2 (60 min = 1h 0min)
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-01',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => true,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-02',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-05',
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 15,
            'justifiee' => true,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-06',
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 45,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        // Eleve 2 : 1 retard non justifié de 10 min
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-08',
            'type' => TypeAbsence::RETARD->value,
            'duree_minutes' => 10,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        $service = app(AbsenceService::class);

        // Test totaux élève 1
        $totaux1 = $service->totauxEleve($this->eleve1, $this->semestre1A);
        $this->assertEquals(2, $totaux1['nb_absences']);
        $this->assertEquals(1, $totaux1['nb_absences_justifiees']);
        $this->assertEquals(1, $totaux1['nb_absences_non_justifiees']);
        $this->assertEquals(2, $totaux1['nb_retards']);
        $this->assertEquals(1, $totaux1['nb_retards_justifies']);
        $this->assertEquals(60, $totaux1['total_minutes_retard']);
        $this->assertEquals('1h 0min', $totaux1['total_heures_minutes_retard']);

        // Test totaux classe
        $totauxClasse = $service->totauxClasse($this->classeA, $this->semestre1A);
        $this->assertEquals(2, $totauxClasse['effectif']);

        // Vérification via endpoint HTTP de classe
        Sanctum::actingAs($this->directeurA);
        $res = $this->getJson("/api/classes/{$this->classeA->id}/absences?periode_id={$this->semestre1A->id}");
        $res->assertOk()
            ->assertJsonPath('totaux.effectif', 2)
            ->assertJsonPath('totaux.eleves.0.totaux.nb_absences', 2)
            ->assertJsonPath('totaux.eleves.0.totaux.total_minutes_retard', 60);
    }

    public function test_isolation_stricte_entre_etablissements(): void
    {
        // Créer un utilisateur et un élève dans l'établissement B
        $directeurB = User::factory()->create([
            'etablissement_id' => $this->etablissementB->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        $absenceA = Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classeA->id,
            'periode_id' => $this->semestre1A->id,
            'date' => '2026-10-01',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        Sanctum::actingAs($directeurB);

        // Le directeur de l'établissement B ne doit pas voir la classe ni l'absence de l'établissement A
        $this->getJson("/api/classes/{$this->classeA->id}/absences")->assertNotFound();
        $this->patchJson("/api/absences/{$absenceA->id}/justifier", ['motif' => 'Test'])->assertNotFound();
        $this->deleteJson("/api/absences/{$absenceA->id}")->assertNotFound();
    }
}
