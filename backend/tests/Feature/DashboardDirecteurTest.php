<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Enums\TypeAbsence;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeFrais;
use App\Enums\TypeInscription;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Paiement;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardDirecteurTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private Etablissement $etablissementVide;
    private AnneeScolaire $anneePrecedenteA;
    private AnneeScolaire $anneeA;
    private Periode $trimestre1A;
    private Niveau $niveau6eme;
    private Niveau $niveau5eme;
    private Classe $classe6A;
    private Classe $classe5A;
    private Matiere $matiereMaths;
    private Eleve $eleve1;
    private Eleve $eleve2;
    private Eleve $eleve3;
    private User $directeurA;
    private User $directeurB;
    private User $directeurVide;
    private User $adminA;
    private User $enseignantA;
    private Enseignant $profilEnseignantA;
    private User $parentA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-DASH',
            'email' => 'contact@ccpa-dash.bj',
            'statut' => true,
            'seuil_absences_notification' => 3,
        ]);

        // Utilisateurs établissement A créés en premier
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-dash.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->adminA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Admin CCPA',
            'email' => 'admin@ccpa-dash.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-dash.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->profilEnseignantA = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->enseignantA->id,
            'nom' => 'AKPLOGAN',
            'prenoms' => 'Serge',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);

        $this->parentA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent CCPA',
            'email' => 'parent@ccpa-dash.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        // Année précédente (2025-2026) avec 2 inscrits
        $this->anneePrecedenteA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => false,
        ]);

        // Année courante (2026-2027)
        $this->anneeA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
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

        $this->niveau6eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Sixième',
            'ordre' => 1,
        ]);

        $this->niveau5eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Cinquième',
            'ordre' => 2,
        ]);

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        $this->classe5A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau5eme->id,
            'libelle' => '5ème A',
        ]);

        $this->matiereMaths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'code' => 'MATH',
            'libelle' => 'Mathématiques',
        ]);

        DB::table('matiere_niveau')->insert([
            ['matiere_id' => $this->matiereMaths->id, 'niveau_id' => $this->niveau6eme->id, 'coefficient' => 3],
            ['matiere_id' => $this->matiereMaths->id, 'niveau_id' => $this->niveau5eme->id, 'coefficient' => 3],
        ]);

        // Élèves
        // 1 garçon en 6ème
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'DASH-00001',
            'nom' => 'ADANHO',
            'prenoms' => 'Boris',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-03-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        // 1 fille en 6ème
        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'DASH-00002',
            'nom' => 'BIO',
            'prenoms' => 'Chantal',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2013-05-15',
            'lieu_naissance' => 'Parakou',
            'actif' => true,
        ]);

        // 1 garçon en 5ème
        $this->eleve3 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'DASH-00003',
            'nom' => 'DOSSOU',
            'prenoms' => 'Eric',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2012-07-20',
            'lieu_naissance' => 'Abomey',
            'actif' => true,
        ]);

        // Inscriptions année courante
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

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe5A->id,
            'eleve_id' => $this->eleve3->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // Inscriptions année précédente (2 élèves)
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneePrecedenteA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date_inscription' => '2025-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneePrecedenteA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve2->id,
            'date_inscription' => '2025-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // Frais & Paiements pour établissement A
        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 50000,
            'obligatoire' => true,
        ]);

        // Élève 1 a payé 30 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $frais->id,
            'montant' => 30000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => now()->format('Y-m-d'),
            'numero_recu' => 'REC-DASH-0001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // Évaluations normales (devoir)
        $evalDevoir = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->profilEnseignantA->id,
            'classe_id' => $this->classe6A->id,
            'matiere_id' => $this->matiereMaths->id,
            'periode_id' => $this->trimestre1A->id,
            'libelle' => 'Devoir 1 Maths',
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2026-10-15',
            'coefficient' => 1,
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $evalDevoir->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 14.0,
            'absent' => false,
            'saisi_par' => $this->directeurA->id,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $evalDevoir->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 8.0,
            'absent' => false,
            'saisi_par' => $this->directeurA->id,
        ]);

        // Évaluation Examen Blanc (qui NE DOIT PAS affecter les moyennes académiques)
        $evalBlanc = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'enseignant_id' => $this->profilEnseignantA->id,
            'classe_id' => $this->classe6A->id,
            'matiere_id' => $this->matiereMaths->id,
            'periode_id' => $this->trimestre1A->id,
            'libelle' => 'Examen Blanc Maths',
            'type' => TypeEvaluation::EXAMEN_BLANC,
            'date_evaluation' => '2026-11-20',
            'coefficient' => 1,
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::withoutGlobalScopes()->create([
            'evaluation_id' => $evalBlanc->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 2.0, // Ne doit pas baisser la moyenne de l'élève 1
            'absent' => false,
            'saisi_par' => $this->directeurA->id,
        ]);

        // Absences
        // Élève 1 a 3 absences non justifiées (atteint le seuil 3)
        for ($i = 1; $i <= 3; $i++) {
            Absence::withoutGlobalScopes()->create([
                'etablissement_id' => $this->etablissementA->id,
                'eleve_id' => $this->eleve1->id,
                'classe_id' => $this->classe6A->id,
                'periode_id' => $this->trimestre1A->id,
                'date' => "2026-10-0{$i}",
                'type' => TypeAbsence::ABSENCE,
                'justifiee' => false,
                'saisi_par_user_id' => $this->directeurA->id,
            ]);
        }

        // Élève 2 a 1 absence justifiée
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => '2026-10-04',
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => true,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        // Bulletins
        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::PUBLIE,
            'snapshot' => ['moyenne_generale' => '14.00', 'rang' => 1],
        ]);

        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => '8.00', 'rang' => 2],
        ]);

        // 2. Établissement B pour tests d'isolation
        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE,
            'code' => 'LB-DASH',
            'email' => 'contact@behanzin-dash.bj',
            'statut' => true,
        ]);

        $this->directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur LB',
            'email' => 'directeur@behanzin-dash.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        // 3. Établissement Vide (aucune division par zéro)
        $this->etablissementVide = Etablissement::create([
            'nom' => 'Nouveau Collège Vide',
            'type' => TypeEtablissement::CPEG,
            'code' => 'NCV-DASH',
            'email' => 'contact@ncv.bj',
            'statut' => true,
        ]);

        $this->directeurVide = User::create([
            'etablissement_id' => $this->etablissementVide->id,
            'name' => 'Directeur NCV',
            'email' => 'directeur@ncv.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);
    }

    public function test_synthese_globale_retourne_tous_les_blocs(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur');

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'etablissement_id',
                    'annee_scolaire',
                    'periode',
                    'effectifs',
                    'academique',
                    'assiduite',
                    'finances',
                    'bulletins',
                    'notifications',
                ],
            ]);

        $this->assertEquals($this->etablissementA->id, $response->json('data.etablissement_id'));
    }

    public function test_effectifs_avec_valeurs_exactes_repartition_et_evolution(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/effectifs');

        $response->assertOk()
            ->assertJsonPath('data.total_actifs', 3)
            ->assertJsonPath('data.par_sexe.masculin', 2)
            ->assertJsonPath('data.par_sexe.feminin', 1)
            ->assertJsonPath('data.par_sexe.taux_feminin', 33.33)
            ->assertJsonPath('data.evolution_annee_precedente.total_precedent', 2)
            ->assertJsonPath('data.evolution_annee_precedente.difference', 1);

        $this->assertEquals(50.0, (float) $response->json('data.evolution_annee_precedente.taux_evolution'));

        // Niveaux : 6ème (2 élèves), 5ème (1 élève)
        $niveaux = $response->json('data.par_niveau');
        $this->assertCount(2, $niveaux);
        $this->assertEquals(2, $niveaux[0]['total']);
        $this->assertEquals(1, $niveaux[1]['total']);
    }

    public function test_academique_calcule_moyennes_et_exclut_strictement_examens_blancs(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/academique');

        $response->assertOk();

        // 6ème A a deux élèves évalués en Maths (14 et 8 -> moyenne classe = 11.00)
        // L'examen blanc (note 2.0) est STRICTEMENT exclu de MoyenneService
        $classes = $response->json('data.par_classe');
        $classe6AData = collect($classes)->firstWhere('classe_id', $this->classe6A->id);

        $this->assertNotNull($classe6AData);
        $this->assertEquals(11.0, (float) $classe6AData['moyenne_generale']);
        $this->assertEquals(14.0, (float) $classe6AData['plus_forte_moyenne']);
        $this->assertEquals(8.0, (float) $classe6AData['plus_faible_moyenne']);

        // Taux de réussite en 6ème A : 1 élève >= 10 sur 2 élèves -> 50.00%
        $this->assertEquals(50.0, (float) $classe6AData['taux_reussite']);

        // Moyenne par matière en Maths : (14 + 8) / 2 = 11.00 (examen blanc exclu)
        $matieres = $response->json('data.par_matiere');
        $mathData = collect($matieres)->firstWhere('matiere_id', $this->matiereMaths->id);
        $this->assertNotNull($mathData);
        $this->assertEquals(11.0, (float) $mathData['moyenne']);
        $this->assertEquals(2, $mathData['total_notes']);
    }

    public function test_assiduite_calcule_taux_et_top_eleves_et_seuil(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/assiduite');

        $response->assertOk()
            ->assertJsonPath('data.total_absences', 4)
            ->assertJsonPath('data.total_absences_non_justifiees', 3)
            // Seuil = 3 : 1 élève (ADANHO Boris) a atteint le seuil
            ->assertJsonPath('data.eleves_seuil_franchi_count', 1);

        // Taux : 3 / 4 = 75.00%
        $this->assertEquals(75.0, (float) $response->json('data.taux_absenteisme'));

        $topEleves = $response->json('data.top_10_eleves_absents');
        $this->assertCount(1, $topEleves);
        $this->assertEquals('ADANHO', $topEleves[0]['nom']);
        $this->assertEquals(3, $topEleves[0]['cumul_non_justifie']);
    }

    public function test_finances_calcule_attendu_encaisse_et_encaissements_30_derniers_jours(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/finances');

        $response->assertOk();

        // Total attendu : 2 élèves en 6ème * 50 000 = 100 000 FCFA
        // Total encaissé : 30 000 FCFA
        // Reste à recouvrer : 70 000 FCFA
        // Taux de recouvrement : 30.00%
        $this->assertEquals(100000, $response->json('data.total_attendu'));
        $this->assertEquals(30000, $response->json('data.total_encaisse'));
        $this->assertEquals(70000, $response->json('data.reste_a_recouvrer'));
        $this->assertEquals(30.0, (float) $response->json('data.taux_recouvrement'));

        // Encaissements des 30 derniers jours
        $encaissements = $response->json('data.encaissements_30_derniers_jours');
        $this->assertNotEmpty($encaissements);
        $this->assertEquals(30000, $encaissements[0]['montant']);
    }

    public function test_bulletins_calcule_statuts_par_classe(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/bulletins');

        $response->assertOk()
            ->assertJsonPath('data.total_bulletins', 2)
            ->assertJsonPath('data.total_publie', 1)
            ->assertJsonPath('data.total_brouillon', 1);

        $this->assertEquals(50.0, (float) $response->json('data.taux_publication'));

        $classes = $response->json('data.par_classe');
        $classe6A = collect($classes)->firstWhere('classe_id', $this->classe6A->id);
        $this->assertEquals(1, $classe6A['publie']);
        $this->assertEquals(1, $classe6A['brouillon']);
    }

    public function test_cas_etablissement_vide_aucune_division_par_zero(): void
    {
        Sanctum::actingAs($this->directeurVide);

        // Synthèse complète
        $repSynthese = $this->getJson('/api/dashboard/directeur');
        $repSynthese->assertOk();

        // Effectifs
        $repEffectifs = $this->getJson('/api/dashboard/directeur/effectifs');
        $repEffectifs->assertOk()
            ->assertJsonPath('data.total_actifs', 0);
        $this->assertNull($repEffectifs->json('data.par_sexe.taux_feminin'));

        // Académique
        $repAcademique = $this->getJson('/api/dashboard/directeur/academique');
        $repAcademique->assertOk();
        $this->assertNull($repAcademique->json('data.moyenne_generale_etablissement'));
        $this->assertNull($repAcademique->json('data.taux_reussite_global'));

        // Assiduité
        $repAssiduite = $this->getJson('/api/dashboard/directeur/assiduite');
        $repAssiduite->assertOk()
            ->assertJsonPath('data.total_absences', 0);
        $this->assertNull($repAssiduite->json('data.taux_absenteisme'));

        // Finances
        $repFinances = $this->getJson('/api/dashboard/directeur/finances');
        $repFinances->assertOk()
            ->assertJsonPath('data.total_attendu', 0)
            ->assertJsonPath('data.total_encaisse', 0);
        $this->assertEquals(100.0, (float) $repFinances->json('data.taux_recouvrement'));

        // Bulletins
        $repBulletins = $this->getJson('/api/dashboard/directeur/bulletins');
        $repBulletins->assertOk()
            ->assertJsonPath('data.total_bulletins', 0);
        $this->assertNull($repBulletins->json('data.taux_publication'));
    }

    public function test_controle_acces_403_enseignant_et_parent(): void
    {
        Sanctum::actingAs($this->enseignantA);
        $this->getJson('/api/dashboard/directeur')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/academique')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/assiduite')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/finances')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/bulletins')->assertForbidden();

        Sanctum::actingAs($this->parentA);
        $this->getJson('/api/dashboard/directeur')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/academique')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/assiduite')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/finances')->assertForbidden();
        $this->getJson('/api/dashboard/directeur/bulletins')->assertForbidden();
    }

    public function test_isolation_multi_etablissement(): void
    {
        Sanctum::actingAs($this->directeurB);

        $response = $this->getJson('/api/dashboard/directeur/effectifs');

        // L'établissement B n'a aucun élève inscrit, ses KPIs sont isolés
        $response->assertOk()
            ->assertJsonPath('data.total_actifs', 0);

        $repFinances = $this->getJson('/api/dashboard/directeur/finances');
        $repFinances->assertOk()
            ->assertJsonPath('data.total_attendu', 0)
            ->assertJsonPath('data.total_encaisse', 0);
    }

    public function test_performance_requetes_limitees(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Requêtes individuelles des sous-modules (pas de N+1)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertOk();
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));

        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/assiduite')->assertOk();
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));

        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/bulletins')->assertOk();
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));

        // Synthèse globale (consolidation des 6 blocs)
        DB::flushQueryLog();
        $response = $this->getJson('/api/dashboard/directeur');
        $response->assertOk();
        $this->assertLessThanOrEqual(100, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }
}
