<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Enums\TypeEtablissement;
use App\Enums\TypeFrais;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\Remise;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private AnneeScolaire $anneeB;
    private Niveau $niveau6eme;
    private Niveau $niveau3eme;
    private Classe $classe6A;
    private Classe $classe3A;
    private Eleve $eleve1;
    private Eleve $eleve2;
    private Eleve $eleve3;
    private Frais $fraisScolarite;
    private User $directeurA;
    private User $adminA;
    private User $enseignantA;
    private User $parentA;
    private ParentEleve $profilParentA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-FIN',
            'email' => 'contact@ccpa-fin.bj',
            'telephone' => '+229 21 30 00 00',
            'adresse' => 'Cotonou, Bénin',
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

        $this->niveau6eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Sixième',
            'ordre' => 1,
        ]);

        $this->niveau3eme = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => 'Troisième',
            'ordre' => 4,
        ]);

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        $this->classe3A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau3eme->id,
            'libelle' => '3ème A',
        ]);

        // Élève 1 en 6ème
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00001',
            'nom' => 'AGOSSOU',
            'prenoms' => 'Ariel',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-05-10',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date_inscription' => '2026-09-15',
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::NOUVELLE,
        ]);

        // Élève 2 en 6ème
        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00002',
            'nom' => 'HOUNWANOU',
            'prenoms' => 'Grace',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2013-02-14',
            'lieu_naissance' => 'Ouidah',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve2->id,
            'date_inscription' => '2026-09-15',
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::NOUVELLE,
        ]);

        // Élève 3 en 3ème
        $this->eleve3 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00003',
            'nom' => 'MENSAH',
            'prenoms' => 'Koffi',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2010-11-20',
            'lieu_naissance' => 'Grand-Popo',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe3A->id,
            'eleve_id' => $this->eleve3->id,
            'date_inscription' => '2026-09-15',
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::NOUVELLE,
        ]);

        // Frais : scolarité de 50 000 FCFA avec 2 tranches de 25 000 FCFA
        $this->fraisScolarite = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => null, // applicable à tous
            'libelle' => 'Contribution scolaire',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 50000,
            'obligatoire' => true,
        ]);

        // Échéance 1 : passée (date limite antérieure à aujourd'hui)
        Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisScolarite->id,
            'libelle' => 'Tranche 1',
            'montant' => 25000,
            'date_limite' => '2026-10-15',
            'ordre' => 1,
        ]);

        // Échéance 2 : passée aussi pour tester les retards
        Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisScolarite->id,
            'libelle' => 'Tranche 2',
            'montant' => 25000,
            'date_limite' => '2026-11-15',
            'ordre' => 2,
        ]);

        // Utilisateurs
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-fin.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->adminA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Admin CCPA',
            'email' => 'admin@ccpa-fin.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-fin.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent AGOSSOU',
            'email' => 'parent.agossou@ccpa-fin.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        $this->profilParentA = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentA->id,
            'nom' => 'AGOSSOU',
            'prenoms' => 'Jean',
            'telephone' => '+229 97 00 00 00',
        ]);

        DB::table('eleve_parent')->insert([
            'parent_id' => $this->profilParentA->id,
            'eleve_id' => $this->eleve1->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Établissement B pour tests d'isolation
        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE,
            'code' => 'LB-FIN',
            'email' => 'contact@behanzin-fin.bj',
            'statut' => true,
        ]);

        $this->anneeB = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementB->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => true,
        ]);
    }

    public function test_situation_eleve_calculee_a_la_main(): void
    {
        // Jeu de test spécifié dans la consigne :
        // Frais 50 000 en 2 tranches de 25 000, 1 paiement de 30 000, 1 remise de 5 000.
        // Remise = 5 000 FCFA
        Remise::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 5000,
            'motif' => 'Remise fratrie',
            'accordee_par_user_id' => $this->directeurA->id,
        ]);

        // Paiement = 30 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 30000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => '2026-10-20',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere");

        $response->assertStatus(200);

        // Vérifications mathématiques strictes :
        // Initial : 50 000
        // Remise : 5 000
        // Net attendu : 45 000
        // Payé : 30 000
        // Solde restant : 15 000 (45 000 - 30 000)
        // Statut : 'partiel'
        $response->assertJsonPath('data.totaux.total_du', 50000)
            ->assertJsonPath('data.totaux.total_remises', 5000)
            ->assertJsonPath('data.totaux.total_attendu', 45000)
            ->assertJsonPath('data.totaux.total_paye', 30000)
            ->assertJsonPath('data.totaux.total_solde', 15000)
            ->assertJsonPath('data.totaux.statut', 'partiel');

        // Imputation des échéances dans l'ordre croissant :
        // Total couvert (payé + remise) = 35 000 FCFA.
        // Tranche 1 (25 000 FCFA, échue le 15/10/2026) : couverte à 100% (25 000 / 25 000), 0 retard.
        // Reste disponible = 10 000 FCFA.
        // Tranche 2 (25 000 FCFA, échue le 15/11/2026) : couverte à hauteur de 10 000 FCFA. Reste non couvert = 15 000 FCFA.
        // La date limite étant échue, le montant en retard est exactement 15 000 FCFA.
        $response->assertJsonPath('data.totaux.total_retard', 15000)
            ->assertJsonCount(1, 'data.totaux.echeances_en_retard')
            ->assertJsonPath('data.totaux.echeances_en_retard.0.libelle', 'Tranche 2')
            ->assertJsonPath('data.totaux.echeances_en_retard.0.montant_restant', 15000);
    }

    public function test_eleve_a_jour(): void
    {
        // Paiement intégral du montant de 50 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 50000,
            'mode' => ModePaiement::VIREMENT,
            'date_paiement' => '2026-10-01',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere");

        $response->assertStatus(200)
            ->assertJsonPath('data.totaux.total_solde', 0)
            ->assertJsonPath('data.totaux.total_retard', 0)
            ->assertJsonPath('data.totaux.statut', 'a_jour')
            ->assertJsonCount(0, 'data.totaux.echeances_en_retard');
    }

    public function test_eleve_impaye(): void
    {
        // Aucun paiement ni remise pour l'élève 1
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere");

        $response->assertStatus(200)
            ->assertJsonPath('data.totaux.total_paye', 0)
            ->assertJsonPath('data.totaux.total_solde', 50000)
            ->assertJsonPath('data.totaux.total_retard', 50000)
            ->assertJsonPath('data.totaux.statut', 'impaye')
            ->assertJsonCount(2, 'data.totaux.echeances_en_retard');
    }

    public function test_situation_classe_et_taux_de_recouvrement(): void
    {
        // En classe 6A, il y a 2 élèves (eleve1 et eleve2).
        // Frais par élève : 50 000 FCFA.
        // Total attendu de la classe = 100 000 FCFA.

        // Eleve 1 paie 50 000 FCFA (100%)
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 50000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => '2026-10-01',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // Eleve 2 paie 25 000 FCFA (50%)
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve2->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 25000,
            'mode' => ModePaiement::MOBILE_MONEY,
            'date_paiement' => '2026-10-05',
            'numero_recu' => 'REC-2026-00002',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson("/api/classes/{$this->classe6A->id}/situation-financiere");

        // Total attendu = 100 000
        // Total encaissé = 75 000
        // Total solde = 25 000
        // Taux de recouvrement = 75 / 100 * 100 = 75.00 %
        $response->assertStatus(200)
            ->assertJsonPath('data.effectif', 2)
            ->assertJsonPath('data.total_attendu', 100000)
            ->assertJsonPath('data.total_encaisse', 75000)
            ->assertJsonPath('data.total_solde', 25000);

        $this->assertEquals(75.0, (float) $response->json('data.taux_recouvrement'));
    }

    public function test_impayes_avec_filtres(): void
    {
        // Élève 1 a payé l'intégralité (0 retard)
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 50000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => '2026-10-01',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // Élève 2 (6ème) n'a rien payé (50 000 retard)
        // Élève 3 (3ème) n'a rien payé (50 000 retard)

        Sanctum::actingAs($this->directeurA);

        // 1. Sans filtre : 2 élèves en retard (eleve2 et eleve3)
        $resTous = $this->getJson('/api/finances/impayes');
        $resTous->assertStatus(200)
            ->assertJsonPath('data.nombre_eleves_en_retard', 2)
            ->assertJsonPath('data.montant_total_retard', 100000);

        // 2. Filtre par classe_id = classe6A : 1 seul élève en retard (eleve2)
        $resClasse = $this->getJson("/api/finances/impayes?classe_id={$this->classe6A->id}");
        $resClasse->assertStatus(200)
            ->assertJsonPath('data.nombre_eleves_en_retard', 1)
            ->assertJsonPath('data.eleves.0.eleve.id', $this->eleve2->id);

        // 3. Filtre par niveau_id = niveau3eme : 1 seul élève en retard (eleve3)
        $resNiveau = $this->getJson("/api/finances/impayes?niveau_id={$this->niveau3eme->id}");
        $resNiveau->assertStatus(200)
            ->assertJsonPath('data.nombre_eleves_en_retard', 1)
            ->assertJsonPath('data.eleves.0.eleve.id', $this->eleve3->id);
    }

    public function test_journal_caisse_avec_annulation_exclue_des_totaux(): void
    {
        // 1. Paiement valide en espèces le 2026-10-10 de 20 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 20000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => '2026-10-10',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // 2. Paiement valide en Mobile Money le 2026-10-12 de 30 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve2->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 30000,
            'mode' => ModePaiement::MOBILE_MONEY,
            'date_paiement' => '2026-10-12',
            'numero_recu' => 'REC-2026-00002',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // 3. Paiement ANNULÉ le 2026-10-12 de 50 000 FCFA (doit être exclu du total encaissé)
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve3->id,
            'frais_id' => $this->fraisScolarite->id,
            'montant' => 50000,
            'mode' => ModePaiement::CHEQUE,
            'date_paiement' => '2026-10-12',
            'numero_recu' => 'REC-2026-00003',
            'statut' => StatutPaiement::ANNULE,
            'motif_annulation' => 'Chèque sans provision',
            'annule_le' => now(),
            'annule_par_user_id' => $this->directeurA->id,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/finances/journal-caisse?du=2026-10-01&au=2026-10-31');

        $response->assertStatus(200);

        // Total encaissé = 20 000 + 30 000 = 50 000 FCFA (les 50 000 annulés sont STRICTEMENT exclus)
        $response->assertJsonPath('data.total_encaisse', 50000)
            ->assertJsonPath('data.totaux_par_mode.especes', 20000)
            ->assertJsonPath('data.totaux_par_mode.mobile_money', 30000)
            ->assertJsonPath('data.nombre_paiements', 2)
            ->assertJsonPath('data.nombre_annulations', 1)
            ->assertJsonPath('data.montant_annulations', 50000);
    }

    public function test_generation_pdf_rapports(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1. PDF Situation financière de l'élève
        $pdfSituation = $this->get("/api/eleves/{$this->eleve1->id}/situation-financiere/pdf");
        $pdfSituation->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfSituation->headers->get('content-type'));
        $this->assertNotEmpty($pdfSituation->getContent());

        // 2. PDF Journal de caisse
        $pdfJournal = $this->get('/api/finances/journal-caisse/pdf?du=2026-10-01&au=2026-10-31');
        $pdfJournal->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfJournal->headers->get('content-type'));
        $this->assertNotEmpty($pdfJournal->getContent());
    }

    public function test_parent_limite_a_ses_enfants(): void
    {
        Sanctum::actingAs($this->parentA);

        // Enfant du parent (eleve1) : 200 OK
        $resEnfant = $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere");
        $resEnfant->assertStatus(200);

        $pdfEnfant = $this->get("/api/eleves/{$this->eleve1->id}/situation-financiere/pdf");
        $pdfEnfant->assertStatus(200);

        // Autre élève (eleve2) : 403 Forbidden
        $resTiers = $this->getJson("/api/eleves/{$this->eleve2->id}/situation-financiere");
        $resTiers->assertStatus(403);

        $pdfTiers = $this->get("/api/eleves/{$this->eleve2->id}/situation-financiere/pdf");
        $pdfTiers->assertStatus(403);
    }

    public function test_enseignant_recoit_403_sur_toutes_les_routes_financieres(): void
    {
        Sanctum::actingAs($this->enseignantA);

        $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere")->assertStatus(403);
        $this->get("/api/eleves/{$this->eleve1->id}/situation-financiere/pdf")->assertStatus(403);
        $this->getJson("/api/classes/{$this->classe6A->id}/situation-financiere")->assertStatus(403);
        $this->getJson('/api/finances/impayes')->assertStatus(403);
        $this->getJson('/api/finances/journal-caisse')->assertStatus(403);
        $this->get('/api/finances/journal-caisse/pdf')->assertStatus(403);
    }

    public function test_isolation_multi_etablissement(): void
    {
        $directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur Behanzin',
            'email' => 'directeur@behanzin-fin.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        Sanctum::actingAs($directeurB);

        // Directeur B tente de consulter les élèves ou classes de l'établissement A -> 404
        $this->getJson("/api/eleves/{$this->eleve1->id}/situation-financiere")->assertStatus(404);
        $this->getJson("/api/classes/{$this->classe6A->id}/situation-financiere")->assertStatus(404);
    }
}
