<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Enums\TypeAbsence;
use App\Enums\TypeEtablissement;
use App\Enums\TypeFrais;
use App\Enums\TypeInscription;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardParentTest extends TestCase
{
    use RefreshDatabase;

    protected Etablissement $etablissementA;

    protected Etablissement $etablissementB;

    protected AnneeScolaire $anneeA;

    protected Periode $trimestre1A;

    protected Periode $trimestre2A;

    protected Niveau $niveau6eme;

    protected Classe $classe6A;

    protected User $userParent1;

    protected User $userParent2;

    protected User $userEnseignant;

    protected User $userDirecteur;

    protected ParentEleve $parent1;

    protected ParentEleve $parent2;

    protected Eleve $enfant1;

    protected Eleve $enfant2;

    protected Eleve $enfantAutreParent;

    protected Frais $fraisScolarite;

    protected Echeance $echeance1;

    protected Echeance $echeance2;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissements
        $this->etablissementA = Etablissement::withoutGlobalScopes()->create([
            'nom' => 'Collège Saint-Michel Parent',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CSMP-PAR',
            'email' => 'contact@csmp-par.test',
            'statut' => true,
            'seuil_absences_notification' => 3,
        ]);

        $this->etablissementB = Etablissement::withoutGlobalScopes()->create([
            'nom' => 'Collège Béthesda Parent',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CBP-PAR',
            'email' => 'contact@cbp-par.test',
            'statut' => true,
            'seuil_absences_notification' => 3,
        ]);

        // 2. Année scolaire & Périodes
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

        $this->trimestre2A = Periode::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'numero' => 2,
            'libelle' => 'Trimestre 2',
            'date_debut' => '2027-01-05',
            'date_fin' => '2027-03-26',
        ]);

        // 3. Niveau et Classe
        $this->niveau6eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Sixième',
            'ordre' => 1,
        ]);

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        // 4. Utilisateurs
        $this->userParent1 = User::withoutGlobalScopes()->create([
            'name' => 'Mensa TOSSOU',
            'email' => 'tossou.parent1@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::PARENT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->parent1 = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->userParent1->id,
            'nom' => 'TOSSOU',
            'prenoms' => 'Mensa',
            'telephone' => '+22997001122',
            'email' => 'tossou.parent1@scolaris.test',
        ]);

        $this->userParent2 = User::withoutGlobalScopes()->create([
            'name' => 'Sena HOUNNOU',
            'email' => 'hounnou.parent2@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::PARENT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->parent2 = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->userParent2->id,
            'nom' => 'HOUNNOU',
            'prenoms' => 'Sena',
            'telephone' => '+22997003344',
            'email' => 'hounnou.parent2@scolaris.test',
        ]);

        $this->userEnseignant = User::withoutGlobalScopes()->create([
            'name' => 'Professeur Test',
            'email' => 'prof.par@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        $this->userDirecteur = User::withoutGlobalScopes()->create([
            'name' => 'Directeur Test',
            'email' => 'directeur.par@scolaris.test',
            'password' => bcrypt('Password123!'),
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $this->etablissementA->id,
        ]);

        // 5. Élèves
        // Parent 1 a deux enfants : Enfant 1 et Enfant 2
        $this->enfant1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'PAR-0001',
            'nom' => 'TOSSOU',
            'prenoms' => 'Koffi',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-05-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        $this->enfant2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'PAR-0002',
            'nom' => 'TOSSOU',
            'prenoms' => 'Afi',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-08-15',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        // Parent 2 a Enfant Autre
        $this->enfantAutreParent = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'PAR-0003',
            'nom' => 'HOUNNOU',
            'prenoms' => 'Gilles',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-11-20',
            'lieu_naissance' => 'Abomey-Calavi',
            'actif' => true,
        ]);

        // Rattachements eleve_parent
        DB::table('eleve_parent')->insert([
            ['parent_id' => $this->parent1->id, 'eleve_id' => $this->enfant1->id, 'lien' => 'pere', 'est_contact_principal' => true],
            ['parent_id' => $this->parent1->id, 'eleve_id' => $this->enfant2->id, 'lien' => 'pere', 'est_contact_principal' => true],
            ['parent_id' => $this->parent2->id, 'eleve_id' => $this->enfantAutreParent->id, 'lien' => 'mere', 'est_contact_principal' => true],
        ]);

        // Inscriptions
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->enfant1->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->enfant2->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->enfantAutreParent->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // 6. Frais & Échéances pour la 6ème
        $this->fraisScolarite = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 60000,
            'obligatoire' => true,
        ]);

        $this->echeance1 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisScolarite->id,
            'libelle' => 'Tranche 1',
            'montant' => 30000,
            'date_limite' => now()->subDays(5)->format('Y-m-d'), // Échue
            'ordre' => 1,
        ]);

        $this->echeance2 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisScolarite->id,
            'libelle' => 'Tranche 2',
            'montant' => 30000,
            'date_limite' => now()->addDays(30)->format('Y-m-d'), // À venir
            'ordre' => 2,
        ]);

        // Paiement de 30 000 FCFA pour Enfant 1 (Tranche 1 soldée, Tranche 2 reste à payer)
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->enfant1->id,
            'frais_id' => $this->fraisScolarite->id,
            'echeance_id' => $this->echeance1->id,
            'montant' => 30000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => now()->format('Y-m-d'),
            'numero_recu' => 'REC-PAR-0001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->userDirecteur->id,
        ]);

        // 7. Bulletins
        // Enfant 1 a un bulletin PUBLIÉ pour Trimestre 1
        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->enfant1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::PUBLIE,
            'decision' => 'Tableau d\'honneur',
            'publie_le' => now()->subDays(2),
            'snapshot' => [
                'moyenne_generale' => 15.50,
                'rang' => 1,
                'effectif' => 3,
                'statistiques' => [
                    'moyenne_classe' => 12.00,
                    'plus_forte_moyenne' => 15.50,
                    'plus_faible_moyenne' => 9.00,
                ],
            ],
        ]);

        // Enfant 2 a un bulletin BROUILLON (NE DOIT PAS ÊTRE VISIBLE AU PARENT !)
        Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->enfant2->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'statut' => StatutBulletin::BROUILLON,
            'decision' => 'Avertissement',
            'snapshot' => [
                'moyenne_generale' => 7.50,
                'rang' => 3,
                'effectif' => 3,
            ],
        ]);

        // 8. Absences
        // Enfant 1 a 1 absence justifiée et 1 absence non justifiée
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->enfant1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(4)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => true,
            'duree_minutes' => 60,
            'motif' => 'Maladie',
            'saisi_par_user_id' => $this->userDirecteur->id,
        ]);

        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->enfant1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1A->id,
            'date' => now()->subDays(1)->format('Y-m-d'),
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'duree_minutes' => 120,
            'motif' => 'Non justifiée',
            'saisi_par_user_id' => $this->userDirecteur->id,
        ]);

        // 9. Notification in-app pour Parent 1 concernant Enfant 1
        DB::table('notifications')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\Notifications\BulletinPublieNotification',
            'notifiable_type' => 'App\Models\User',
            'notifiable_id' => $this->userParent1->id,
            'data' => json_encode([
                'type' => 'bulletin_publie',
                'eleve_id' => $this->enfant1->id,
                'message' => 'Le bulletin du Trimestre 1 de TOSSOU Koffi est disponible.',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_parent_consulte_son_dashboard_avec_ses_propres_enfants(): void
    {
        Sanctum::actingAs($this->userParent1);

        $response = $this->getJson('/api/dashboard/parent');

        $response->assertOk()
            ->assertJsonPath('data.parent.id', $this->parent1->id)
            ->assertJsonPath('data.parent.nom', 'TOSSOU')
            ->assertJsonPath('data.parent.prenoms', 'Mensa');

        // Parent 1 a 2 enfants rattachés
        $enfants = $response->json('data.enfants');
        $this->assertCount(2, $enfants);

        $enfant1Data = collect($enfants)->firstWhere('eleve_id', $this->enfant1->id);
        $this->assertNotNull($enfant1Data);
        $this->assertEquals('Koffi', $enfant1Data['prenoms']);
        $this->assertEquals('6ème A', $enfant1Data['classe']['libelle']);

        // Dernier bulletin publié pour Enfant 1
        $this->assertNotNull($enfant1Data['dernier_bulletin']);
        $this->assertEquals('Trimestre 1', $enfant1Data['dernier_bulletin']['periode']);
        $this->assertEquals(15.5, (float) $enfant1Data['dernier_bulletin']['moyenne_generale']);
        $this->assertEquals(1, $enfant1Data['dernier_bulletin']['rang']);
        $this->assertEquals("Tableau d'honneur", $enfant1Data['dernier_bulletin']['decision']);
        $this->assertStringContainsString('/api/bulletins/', $enfant1Data['dernier_bulletin']['lien_pdf']);

        // Absences d'Enfant 1 sur la période : 1 justifiée, 1 non justifiée -> total = 2
        $this->assertEquals(2, $enfant1Data['absences']['nb_absences']);
        $this->assertEquals(1, $enfant1Data['absences']['nb_absences_justifiees']);
        $this->assertEquals(1, $enfant1Data['absences']['nb_absences_non_justifiees']);

        // Finances d'Enfant 1 : 60 000 dû, 30 000 payé, 30 000 solde
        $this->assertEquals(60000, $enfant1Data['finances']['total_du']);
        $this->assertEquals(30000, $enfant1Data['finances']['total_paye']);
        $this->assertEquals(30000, $enfant1Data['finances']['total_solde']);
        $this->assertEquals('partiel', $enfant1Data['finances']['statut']);
        $this->assertNotNull($enfant1Data['finances']['prochaine_echeance']);
        $this->assertEquals('Tranche 2', $enfant1Data['finances']['prochaine_echeance']['libelle']);
        $this->assertEquals(30000, $enfant1Data['finances']['prochaine_echeance']['montant_restant']);

        // Notification d'Enfant 1
        $this->assertNotEmpty($enfant1Data['notifications']);
        $this->assertStringContainsString('bulletin', $enfant1Data['notifications'][0]['message']);
    }

    public function test_bulletin_non_publie_strictement_invisible_au_parent(): void
    {
        Sanctum::actingAs($this->userParent1);

        $response = $this->getJson('/api/dashboard/parent');

        $response->assertOk();

        // Enfant 2 a un bulletin au statut BROUILLON -> dernier_bulletin DOIT être null
        $enfants = $response->json('data.enfants');
        $enfant2Data = collect($enfants)->firstWhere('eleve_id', $this->enfant2->id);

        $this->assertNotNull($enfant2Data);
        $this->assertNull($enfant2Data['dernier_bulletin']);
    }

    public function test_parent_consulte_detail_enfant_avec_evolution_moyennes(): void
    {
        Sanctum::actingAs($this->userParent1);

        $response = $this->getJson('/api/dashboard/parent/enfants/'.$this->enfant1->id);

        $response->assertOk()
            ->assertJsonPath('data.eleve.id', $this->enfant1->id)
            ->assertJsonPath('data.eleve.prenoms', 'Koffi');

        // Évolution des moyennes pour graphique :
        // Trimestre 1 est publié (15.50/20, rang 1, moyenne classe 12.00)
        // Trimestre 2 n'est pas encore généré/publié -> non_disponible, moyenne null
        $evolution = $response->json('data.evolution_moyennes');
        $this->assertNotEmpty($evolution);

        $t1 = collect($evolution)->firstWhere('periode_numero', 1);
        $this->assertNotNull($t1);
        $this->assertEquals('publie', $t1['statut']);
        $this->assertEquals(15.5, (float) $t1['moyenne_generale']);
        $this->assertEquals(1, $t1['rang']);
        $this->assertEquals(12.0, (float) $t1['moyenne_classe']);

        $t2 = collect($evolution)->firstWhere('periode_numero', 2);
        $this->assertNotNull($t2);
        $this->assertEquals('non_disponible', $t2['statut']);
        $this->assertNull($t2['moyenne_generale']);
    }

    public function test_isolation_entre_parents_retourne_404_pour_enfant_autre_parent(): void
    {
        Sanctum::actingAs($this->userParent1);

        // Parent 1 tente d'accéder à l'enfant du Parent 2 -> 404
        $this->getJson('/api/dashboard/parent/enfants/'.$this->enfantAutreParent->id)->assertNotFound();
    }

    public function test_controle_acces_403_enseignant_et_directeur(): void
    {
        Sanctum::actingAs($this->userEnseignant);
        $this->getJson('/api/dashboard/parent')->assertForbidden();
        $this->getJson('/api/dashboard/parent/enfants/'.$this->enfant1->id)->assertForbidden();

        Sanctum::actingAs($this->userDirecteur);
        $this->getJson('/api/dashboard/parent')->assertForbidden();
        $this->getJson('/api/dashboard/parent/enfants/'.$this->enfant1->id)->assertForbidden();
    }

    public function test_performance_requetes_limitees(): void
    {
        Sanctum::actingAs($this->userParent1);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/dashboard/parent');
        $response->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Le tableau de bord parent pour 2 enfants s'exécute sans boucle N+1
        $this->assertLessThanOrEqual(50, count($queries));
    }
}
