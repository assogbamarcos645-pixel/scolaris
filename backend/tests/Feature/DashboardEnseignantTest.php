<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeInscription;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardEnseignantTest extends TestCase
{
    use RefreshDatabase;

    protected Etablissement $etablissementA;

    protected Etablissement $etablissementB;

    protected AnneeScolaire $anneeA;

    protected Periode $trimestre1A;

    protected Niveau $niveau6eme;

    protected Classe $classe6A;

    protected Classe $classe6B;

    protected Matiere $matiereMaths;

    protected Matiere $matiereSvt;

    protected User $userEnseignant1;

    protected User $userEnseignant2;

    protected User $userDirecteurA;

    protected User $userAdmin;

    protected User $userParent;

    protected Enseignant $enseignant1;

    protected Enseignant $enseignant2;

    protected Enseignant $enseignantB;

    protected Eleve $eleve1;

    protected Eleve $eleve2;

    protected Eleve $eleve3;

    protected Eleve $eleve4;

    protected Evaluation $evalDevoir6A;

    protected Evaluation $evalInterro6BIncomplete;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissements
        $this->etablissementA = Etablissement::withoutGlobalScopes()->create([
            'nom' => 'Collège Polyvalent Saint-Michel',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CPSM-ENS',
            'email' => 'contact@cpsm-ens.test',
            'statut' => true,
            'seuil_absences_notification' => 3,
        ]);

        $this->etablissementB = Etablissement::withoutGlobalScopes()->create([
            'nom' => 'Lycée Privé Béthesda',
            'type' => TypeEtablissement::CPEG,
            'code' => 'LPB-ENS',
            'email' => 'contact@lpb-ens.test',
            'statut' => true,
            'seuil_absences_notification' => 3,
        ]);

        // 2. Année scolaire & période
        $this->anneeA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2026-2027',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'est_courante' => true,
        ]);

        $this->trimestre1A = Periode::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'numero' => 1,
            'libelle' => 'Trimestre 1',
            'date_debut' => '2026-09-14',
            'date_fin' => '2026-12-18',
        ]);

        // 3. Niveaux et Matières
        $this->niveau6eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Sixième',
            'ordre' => 1,
        ]);

        $this->matiereMaths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'code' => 'MATH',
            'libelle' => 'Mathématiques',
        ]);

        $this->matiereSvt = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'code' => 'SVT',
            'libelle' => 'Sciences de la Vie et de la Terre',
        ]);

        DB::table('matiere_niveau')->insert([
            ['matiere_id' => $this->matiereMaths->id, 'niveau_id' => $this->niveau6eme->id, 'coefficient' => 3],
            ['matiere_id' => $this->matiereSvt->id, 'niveau_id' => $this->niveau6eme->id, 'coefficient' => 2],
        ]);

        // 4. Utilisateurs et Profils Enseignants
        $this->userEnseignant1 = User::withoutGlobalScopes()->create([
            'name' => 'KOFFI Jean',
            'email' => 'koffi.jean@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->enseignant1 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->userEnseignant1->id,
            'nom' => 'KOFFI',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);

        $this->userEnseignant2 = User::withoutGlobalScopes()->create([
            'name' => 'AGBO Marie',
            'email' => 'agbo.marie@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->enseignant2 = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->userEnseignant2->id,
            'nom' => 'AGBO',
            'prenoms' => 'Marie',
            'sexe' => Sexe::FEMININ,
            'specialite' => 'SVT',
            'actif' => true,
        ]);

        $userEnsB = User::withoutGlobalScopes()->create([
            'name' => 'DOSSOU Paul',
            'email' => 'dossou.paul@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $this->etablissementB->id,
        ]);

        $this->enseignantB = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementB->id,
            'user_id' => $userEnsB->id,
            'nom' => 'DOSSOU',
            'prenoms' => 'Paul',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Physique',
            'actif' => true,
        ]);

        $this->userDirecteurA = User::withoutGlobalScopes()->create([
            'name' => 'Directeur A',
            'email' => 'directeur.a.ens@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->userAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Super Admin',
            'email' => 'admin.ens@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::ADMIN,
            'etablissement_id' => null,
        ]);

        $this->userParent = User::withoutGlobalScopes()->create([
            'name' => 'Parent Test',
            'email' => 'parent.ens@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::PARENT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        // 5. Classes : Enseignant 1 est PP de 6ème A, Enseignant 2 est PP de 6ème B
        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
            'professeur_principal_id' => $this->enseignant1->id,
        ]);

        $this->classe6B = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème B',
            'professeur_principal_id' => $this->enseignant2->id,
        ]);

        // 6. Affectations : Enseignant 1 a 6ème A (Maths) et 6ème B (Maths) ; Enseignant 2 a 6ème B (SVT)
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->enseignant1->id,
            'classe_id' => $this->classe6A->id,
            'matiere_id' => $this->matiereMaths->id,
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->enseignant1->id,
            'classe_id' => $this->classe6B->id,
            'matiere_id' => $this->matiereMaths->id,
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->enseignant2->id,
            'classe_id' => $this->classe6B->id,
            'matiere_id' => $this->matiereSvt->id,
        ]);

        // 7. Élèves et Inscriptions
        // 6ème A : 2 élèves (Élève 1, Élève 2)
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'ENS-0001',
            'nom' => 'ADANHO',
            'prenoms' => 'Boris',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-02-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'ENS-0002',
            'nom' => 'BIO',
            'prenoms' => 'Chantal',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2013-04-12',
            'lieu_naissance' => 'Parakou',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve2->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // 6ème B : 2 élèves (Élève 3, Élève 4)
        $this->eleve3 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'ENS-0003',
            'nom' => 'CHABI',
            'prenoms' => 'David',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-06-15',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);

        $this->eleve4 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'ENS-0004',
            'nom' => 'DOSSOU',
            'prenoms' => 'Estelle',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2013-08-20',
            'lieu_naissance' => 'Abomey',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6B->id,
            'eleve_id' => $this->eleve3->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6B->id,
            'eleve_id' => $this->eleve4->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // 8. Évaluations
        // Devoir 1 Maths 6A (publiée, notes pour les 2 élèves : 14.0 et 8.0)
        $this->evalDevoir6A = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->enseignant1->id,
            'classe_id' => $this->classe6A->id,
            'matiere_id' => $this->matiereMaths->id,
            'periode_id' => $this->trimestre1A->id,
            'libelle' => 'Devoir 1 Maths 6A',
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2026-10-10',
            'coefficient' => 1,
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $this->evalDevoir6A->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 14.0,
            'absent' => false,
            'saisi_par' => $this->userEnseignant1->id,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $this->evalDevoir6A->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 8.0,
            'absent' => false,
            'saisi_par' => $this->userEnseignant1->id,
        ]);

        // Interro 1 Maths 6B (brouillon, note saisie uniquement pour Élève 3 -> Élève 4 manquant !)
        $this->evalInterro6BIncomplete = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->enseignant1->id,
            'classe_id' => $this->classe6B->id,
            'matiere_id' => $this->matiereMaths->id,
            'periode_id' => $this->trimestre1A->id,
            'libelle' => 'Interro 1 Maths 6B',
            'type' => TypeEvaluation::INTERROGATION,
            'date_evaluation' => '2026-10-15',
            'coefficient' => 1,
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $this->evalInterro6BIncomplete->id,
            'eleve_id' => $this->eleve3->id,
            'valeur' => 12.0,
            'absent' => false,
            'saisi_par' => $this->userEnseignant1->id,
        ]);

        // 9. Absences :
        // Élève 1 en 6ème A a 3 absences non justifiées (seuil atteint !) dont 1 récente (il y a 2 jours)
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(2)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'duree_minutes' => 120,
            'motif' => 'Non justifiée',
            'saisi_par_user_id' => $this->userEnseignant1->id,
        ]);

        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(15)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'duree_minutes' => 60,
            'motif' => 'Non justifiée',
            'saisi_par_user_id' => $this->userEnseignant1->id,
        ]);

        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(20)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'duree_minutes' => 60,
            'motif' => 'Non justifiée',
            'saisi_par_user_id' => $this->userEnseignant1->id,
        ]);

        // Élève 3 en 6ème B a 1 absence non justifiée récente (il y a 3 jours)
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve3->id,
            'classe_id' => $this->classe6B->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(3)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'duree_minutes' => 60,
            'motif' => 'Absence',
            'saisi_par_user_id' => $this->userEnseignant1->id,
        ]);

        // 10. Bulletins en 6ème A (Enseignant 1 est PP de 6ème A) : 1 valide, 1 brouillon
        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::VALIDE,
            'snapshot' => ['moyenne_generale' => 14.0],
        ]);

        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => 8.0],
        ]);
    }

    public function test_enseignant_consulte_son_dashboard_avec_donnees_exactes(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk()
            ->assertJsonPath('data.enseignant.id', $this->enseignant1->id)
            ->assertJsonPath('data.enseignant.nom', 'KOFFI')
            ->assertJsonPath('data.enseignant.prenoms', 'Jean');

        // 2 classes affectées : 6ème A et 6ème B
        $classes = $response->json('data.mes_classes');
        $this->assertCount(2, $classes);

        $classe6A = collect($classes)->firstWhere('classe_id', $this->classe6A->id);
        $this->assertNotNull($classe6A);
        $this->assertEquals(2, $classe6A['effectif']);
        $this->assertTrue($classe6A['est_professeur_principal']);
        $this->assertEquals('Mathématiques', $classe6A['matieres'][0]['libelle']);

        $classe6B = collect($classes)->firstWhere('classe_id', $this->classe6B->id);
        $this->assertNotNull($classe6B);
        $this->assertEquals(2, $classe6B['effectif']);
        $this->assertFalse($classe6B['est_professeur_principal']);
    }

    public function test_evaluations_incomplete_detectee_avec_notes_manquantes(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk()
            ->assertJsonPath('data.evaluations.total', 2)
            ->assertJsonPath('data.evaluations.par_statut.publiee', 1)
            ->assertJsonPath('data.evaluations.par_statut.brouillon', 1);

        // Évaluations avec saisie incomplète : Interro 1 Maths 6B a 1 note sur 2 -> 1 manquante
        $incompletes = $response->json('data.evaluations.saisie_incomplete');
        $this->assertCount(1, $incompletes);
        $this->assertEquals($this->evalInterro6BIncomplete->id, $incompletes[0]['evaluation_id']);
        $this->assertEquals(2, $incompletes[0]['effectif_classe']);
        $this->assertEquals(1, $incompletes[0]['notes_saisies']);
        $this->assertEquals(1, $incompletes[0]['notes_manquantes']);
    }

    public function test_moyennes_calculees_par_classe_et_matiere(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk();

        // En 6ème A, Devoir de Maths noté (14.0 et 8.0) -> moyenne classe = 11.00, taux réussite = 50.00%
        $moyennes = $response->json('data.moyennes');
        $this->assertNotEmpty($moyennes);

        $moyenne6A = collect($moyennes)->firstWhere('classe_id', $this->classe6A->id);
        $this->assertNotNull($moyenne6A);
        $this->assertEquals(11.0, (float) $moyenne6A['moyenne_classe']);
        $this->assertEquals(50.0, (float) $moyenne6A['taux_reussite']);
        $this->assertEquals(2, $moyenne6A['effectif_evalue']);
    }

    public function test_assiduite_absences_recentes_7_derniers_jours(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk();

        // Absences récentes <= 7 jours :
        // 1 pour Élève 1 en 6ème A (il y a 2 jours)
        // 1 pour Élève 3 en 6ème B (il y a 3 jours)
        // Total = 2 absences récentes
        $this->assertEquals(2, $response->json('data.assiduite.total_non_justifiees_7j'));

        $recentes = $response->json('data.assiduite.absences_recentes');
        $this->assertCount(2, $recentes);
    }

    public function test_professeur_principal_voit_bulletins_et_eleves_seuil(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk();

        // Enseignant 1 est PP de 6ème A uniquement
        $pp = $response->json('data.professeur_principal');
        $this->assertCount(1, $pp);
        $this->assertEquals($this->classe6A->id, $pp[0]['classe_id']);
        $this->assertEquals(2, $pp[0]['effectif']);

        // Bulletins de 6ème A : 2 bulletins (1 valide, 1 brouillon, 0 publié)
        $this->assertEquals(2, $pp[0]['bulletins']['total']);
        $this->assertEquals(1, $pp[0]['bulletins']['valide']);
        $this->assertEquals(1, $pp[0]['bulletins']['brouillon']);
        $this->assertEquals(0, $pp[0]['bulletins']['publie']);

        // Élève ayant franchi le seuil d'absences : ADANHO Boris a 3 absences (seuil = 3)
        $elevesSeuil = $pp[0]['eleves_seuil_franchi'];
        $this->assertCount(1, $elevesSeuil);
        $this->assertEquals($this->eleve1->id, $elevesSeuil[0]['eleve_id']);
        $this->assertEquals(3, $elevesSeuil[0]['cumul_non_justifie']);
    }

    public function test_isolation_entre_enseignants(): void
    {
        // Enseignant 2 est affecté uniquement en 6ème B (SVT) et est PP de 6ème B
        Sanctum::actingAs($this->userEnseignant2);

        $response = $this->getJson('/api/dashboard/enseignant');

        $response->assertOk();

        // Ne voit PAS 6ème A (aucune affectation)
        $classes = $response->json('data.mes_classes');
        $this->assertCount(1, $classes);
        $this->assertEquals($this->classe6B->id, $classes[0]['classe_id']);
        $this->assertEquals('Sciences de la Vie et de la Terre', $classes[0]['matieres'][0]['libelle']);

        // Est PP de 6ème B
        $pp = $response->json('data.professeur_principal');
        $this->assertCount(1, $pp);
        $this->assertEquals($this->classe6B->id, $pp[0]['classe_id']);

        // Un enseignant ne peut pas forcer le tableau de bord d'un autre enseignant
        $this->getJson('/api/dashboard/enseignant?enseignant_id='.$this->enseignant1->id)->assertForbidden();
    }

    public function test_directeur_et_admin_peuvent_consulter_via_enseignant_id(): void
    {
        // Directeur consulte Enseignant 1
        Sanctum::actingAs($this->userDirecteurA);
        $repDirecteur = $this->getJson('/api/dashboard/enseignant?enseignant_id='.$this->enseignant1->id);
        $repDirecteur->assertOk()
            ->assertJsonPath('data.enseignant.id', $this->enseignant1->id);

        // Directeur sans paramètre enseignant_id -> 422
        $this->getJson('/api/dashboard/enseignant')->assertStatus(422);

        // Admin consulte Enseignant 1
        Sanctum::actingAs($this->userAdmin);
        $repAdmin = $this->getJson('/api/dashboard/enseignant?enseignant_id='.$this->enseignant1->id);
        $repAdmin->assertOk()
            ->assertJsonPath('data.enseignant.id', $this->enseignant1->id);
    }

    public function test_directeur_ne_peut_pas_consulter_enseignant_autre_etablissement(): void
    {
        Sanctum::actingAs($this->userDirecteurA);

        // Enseignant B appartient à l'Établissement B
        $this->getJson('/api/dashboard/enseignant?enseignant_id='.$this->enseignantB->id)->assertForbidden();
    }

    public function test_controle_acces_403_parent(): void
    {
        Sanctum::actingAs($this->userParent);

        $this->getJson('/api/dashboard/enseignant')->assertForbidden();
    }

    public function test_performance_requetes_limitees(): void
    {
        Sanctum::actingAs($this->userEnseignant1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/dashboard/enseignant');
        $response->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Le tableau de bord enseignant s'exécute en requêtes optimisées sans boucle N+1
        $this->assertLessThanOrEqual(40, count($queries));
    }
}
