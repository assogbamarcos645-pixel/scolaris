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
use App\Services\NumeroRecuGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaiementTest extends TestCase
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
    private Eleve $eleveNonInscrit;
    private Frais $fraisGlobal;
    private Frais $fraisNiveau3eme;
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
            'code' => 'CCPA-PAIE',
            'email' => 'contact@ccpa-paie.bj',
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
            'nom' => 'BIO',
            'prenoms' => 'Gani',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-05-10',
            'lieu_naissance' => 'Parakou',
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

        // Élève 2 en 3ème
        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00002',
            'nom' => 'TOSSOU',
            'prenoms' => 'Mariette',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2010-08-20',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe3A->id,
            'eleve_id' => $this->eleve2->id,
            'date_inscription' => '2026-09-15',
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::REINSCRIPTION,
        ]);

        // Élève non inscrit
        $this->eleveNonInscrit = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00099',
            'nom' => 'DOSSOU',
            'prenoms' => 'Paul',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2012-01-01',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);

        // Frais global (tous niveaux)
        $this->fraisGlobal = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => null,
            'libelle' => 'Scolarité annuelle générale',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 100000,
            'obligatoire' => true,
        ]);

        // Frais spécifique 3ème (examen BEPC)
        $this->fraisNiveau3eme = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau3eme->id,
            'libelle' => 'Frais dossier BEPC',
            'type' => TypeFrais::AUTRE,
            'montant' => 25000,
            'obligatoire' => true,
        ]);

        // Échéances sur fraisGlobal
        Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisGlobal->id,
            'libelle' => 'Tranche 1',
            'montant' => 60000,
            'date_limite' => '2026-10-31',
            'ordre' => 1,
        ]);

        Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisGlobal->id,
            'libelle' => 'Tranche 2',
            'montant' => 40000,
            'date_limite' => '2027-01-31',
            'ordre' => 2,
        ]);

        // Utilisateurs
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-paie.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->adminA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Admin CCPA',
            'email' => 'admin@ccpa-paie.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-paie.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent BIO',
            'email' => 'parent.bio@ccpa-paie.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        $this->profilParentA = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentA->id,
            'nom' => 'BIO',
            'prenoms' => 'Sabi',
            'telephone' => '+229 97 00 00 01',
        ]);

        // Rattachement de l'élève 1 au parent A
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
            'code' => 'LB-PAIE',
            'email' => 'contact@behanzin-paie.bj',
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

    public function test_paiement_valide_avec_numero_recu_sequentiel(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 45000,
            'mode' => ModePaiement::MOBILE_MONEY->value,
            'reference' => 'MM-987654321',
            'date_paiement' => '2026-10-15',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.montant', 45000)
            ->assertJsonPath('data.mode', 'mobile_money')
            ->assertJsonPath('data.statut', 'valide')
            ->assertJsonPath('data.numero_recu', 'REC-2026-00001');

        $this->assertDatabaseHas('paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 45000,
            'numero_recu' => 'REC-2026-00001',
            'statut' => 'valide',
        ]);
    }

    public function test_deux_paiements_produisent_des_numeros_consecutifs(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Premier paiement
        $res1 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 30000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $res1->assertStatus(201)
            ->assertJsonPath('data.numero_recu', 'REC-2026-00001');

        // Deuxième paiement
        $res2 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 20000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $res2->assertStatus(201)
            ->assertJsonPath('data.numero_recu', 'REC-2026-00002');
    }

    public function test_depassement_du_solde_est_refuse_422(): void
    {
        Sanctum::actingAs($this->directeurA);

        // FraisGlobal = 100 000 FCFA. Tentative de payer 120 000 FCFA -> 422
        $response = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 120000,
            'mode' => ModePaiement::VIREMENT->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['montant']);

        // Accordons une remise de 30 000 FCFA sur ce frais (Reste dû = 70 000 FCFA)
        Remise::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 30000,
            'motif' => 'Bourse mérite',
            'accordee_par_user_id' => $this->directeurA->id,
        ]);

        // Tentative de payer 80 000 FCFA (> 70 000 FCFA) -> 422
        $resRemise = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 80000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $resRemise->assertStatus(422);

        // Paiement de 70 000 FCFA -> valide
        $resValide = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 70000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $resValide->assertStatus(201);
    }

    public function test_eleve_non_inscrit_est_refuse_422(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleveNonInscrit->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 25000,
            'mode' => ModePaiement::ESPECES->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['eleve_id']);
    }

    public function test_frais_non_applicable_au_niveau_est_refuse_422(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Élève 1 est inscrit en 6ème, fraisNiveau3eme est réservé à la 3ème -> 422
        $response = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisNiveau3eme->id,
            'montant' => 25000,
            'mode' => ModePaiement::ESPECES->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['frais_id']);

        // En revanche, pour l'élève 2 (inscrit en 3ème), le paiement est accepté
        $responseEleve2 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve2->id,
            'frais_id' => $this->fraisNiveau3eme->id,
            'montant' => 25000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $responseEleve2->assertStatus(201);
    }

    public function test_annulation_par_directeur_avec_motif(): void
    {
        Sanctum::actingAs($this->directeurA);

        $createRes = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 50000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $createRes->assertStatus(201);
        $paiementId = $createRes->json('data.id');

        // Annulation avec motif
        $annuleRes = $this->postJson("/api/paiements/{$paiementId}/annuler", [
            'motif' => 'Erreur de saisie de la caissière',
        ]);

        $annuleRes->assertStatus(200)
            ->assertJsonPath('data.statut', 'annule')
            ->assertJsonPath('data.motif_annulation', 'Erreur de saisie de la caissière')
            ->assertJsonPath('data.annule_par_user_id', $this->directeurA->id);

        $this->assertDatabaseHas('paiements', [
            'id' => $paiementId,
            'statut' => 'annule',
            'motif_annulation' => 'Erreur de saisie de la caissière',
        ]);
    }

    public function test_refus_annulation_sans_motif_et_par_enseignant(): void
    {
        Sanctum::actingAs($this->directeurA);

        $createRes = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 40000,
            'mode' => ModePaiement::CHEQUE->value,
            'reference' => 'CHQ-12345',
        ]);
        $paiementId = $createRes->json('data.id');

        // Tentative d'annulation sans motif -> 422
        $resSansMotif = $this->postJson("/api/paiements/{$paiementId}/annuler", [
            'motif' => '',
        ]);
        $resSansMotif->assertStatus(422);

        // Tentative d'annulation par un enseignant -> 403
        Sanctum::actingAs($this->enseignantA);
        $resEnseignant = $this->postJson("/api/paiements/{$paiementId}/annuler", [
            'motif' => 'Annulation par prof',
        ]);
        $resEnseignant->assertStatus(403);
    }

    public function test_solde_recalcule_apres_annulation(): void
    {
        Sanctum::actingAs($this->directeurA);

        // FraisGlobal = 100 000 FCFA
        // Paiement de l'intégralité du montant
        $p1 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 100000,
            'mode' => ModePaiement::VIREMENT->value,
        ]);
        $p1->assertStatus(201);
        $paiementId = $p1->json('data.id');

        // Solde restant est 0 -> nouveau paiement refusé
        $p2 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 10000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $p2->assertStatus(422);

        // Annulation du paiement
        $this->postJson("/api/paiements/{$paiementId}/annuler", [
            'motif' => 'Rejet virement bancaire',
        ])->assertStatus(200);

        // Après annulation, le solde s'est libéré : le paiement de 100 000 FCFA est à nouveau accepté !
        $p3 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 100000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $p3->assertStatus(201);
    }

    public function test_numero_recu_non_reutilise_apres_annulation(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er paiement -> REC-2026-00001
        $p1 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 30000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $p1->assertStatus(201)->assertJsonPath('data.numero_recu', 'REC-2026-00001');
        $id1 = $p1->json('data.id');

        // Annulation du 1er paiement
        $this->postJson("/api/paiements/{$id1}/annuler", [
            'motif' => 'Erreur de montant',
        ])->assertStatus(200);

        // 2ème paiement -> doit impérativement porter le numéro REC-2026-00002 (le numéro 00001 n'est JAMAIS réutilisé)
        $p2 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 35000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $p2->assertStatus(201)->assertJsonPath('data.numero_recu', 'REC-2026-00002');
    }

    public function test_generation_recu_pdf(): void
    {
        Sanctum::actingAs($this->directeurA);

        $p = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 50000,
            'mode' => ModePaiement::MOBILE_MONEY->value,
            'reference' => 'MM-REC-TEST',
        ]);
        $paiementId = $p->json('data.id');

        $pdfResponse = $this->get("/api/paiements/{$paiementId}/recu");

        $pdfResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfResponse->headers->get('content-type'));
        $this->assertNotEmpty($pdfResponse->getContent());
    }

    public function test_parent_limite_a_ses_enfants(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Paiement pour élève 1 (enfant du parent A)
        $p1 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 20000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $id1 = $p1->json('data.id');

        // Paiement pour élève 2 (NON enfant du parent A)
        $p2 = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve2->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 25000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $id2 = $p2->json('data.id');

        // Authentification en tant que Parent A
        Sanctum::actingAs($this->parentA);

        // Consultation de son propre enfant : OK
        $resEleve1 = $this->getJson("/api/eleves/{$this->eleve1->id}/paiements");
        $resEleve1->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id1);

        $recuEleve1 = $this->get("/api/paiements/{$id1}/recu");
        $recuEleve1->assertStatus(200);

        // Consultation d'un autre élève : 403 Forbidden
        $resEleve2 = $this->getJson("/api/eleves/{$this->eleve2->id}/paiements");
        $resEleve2->assertStatus(403);

        $recuEleve2 = $this->get("/api/paiements/{$id2}/recu");
        $recuEleve2->assertStatus(403);
    }

    public function test_isolation_multi_etablissement_frais_et_paiement(): void
    {
        // Création d'un directeur pour l'établissement B
        $directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur Behanzin',
            'email' => 'directeur@behanzin-paie.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        Sanctum::actingAs($this->directeurA);
        $p = $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 15000,
            'mode' => ModePaiement::ESPECES->value,
        ]);
        $idA = $p->json('data.id');

        // Directeur B tente d'annuler ou de télécharger le reçu de l'établissement A -> 404
        Sanctum::actingAs($directeurB);

        $annulRes = $this->postJson("/api/paiements/{$idA}/annuler", [
            'motif' => 'Annulation cross-tenant illégitime',
        ]);
        $annulRes->assertStatus(404);

        $recuRes = $this->get("/api/paiements/{$idA}/recu");
        $recuRes->assertStatus(404);
    }

    public function test_concurrence_pas_de_doublon_de_numero_recu(): void
    {
        $generator = app(NumeroRecuGenerator::class);

        // Simulation de 10 générations successives dans une même session
        $numeros = [];
        for ($i = 0; $i < 10; $i++) {
            $numeros[] = $generator->generer($this->etablissementA->id, $this->anneeA);
        }

        // Vérification qu'il n'y a aucun doublon
        $this->assertCount(10, array_unique($numeros));
        $this->assertEquals('REC-2026-00001', $numeros[0]);
        $this->assertEquals('REC-2026-00010', $numeros[9]);
    }

    public function test_frais_avec_paiement_valide_ne_peut_pas_etre_modifie_ni_supprime(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Avant paiement : aDesPaiements() retourne false
        $this->assertFalse($this->fraisGlobal->aDesPaiements());

        // Effectuons un paiement
        $this->postJson('/api/paiements', [
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $this->fraisGlobal->id,
            'montant' => 20000,
            'mode' => ModePaiement::ESPECES->value,
        ])->assertStatus(201);

        // Après paiement : aDesPaiements() retourne true
        $this->fraisGlobal->refresh();
        $this->assertTrue($this->fraisGlobal->aDesPaiements());

        // Tentative de modifier le montant du frais -> 422
        $updateRes = $this->putJson("/api/frais/{$this->fraisGlobal->id}", [
            'montant' => 120000,
        ]);
        $updateRes->assertStatus(422)
            ->assertJsonPath('message', 'Impossible de modifier le montant de ce frais car des paiements y sont déjà associés.');

        // Tentative de modifier l'échéancier -> 422
        $echeancesRes = $this->putJson("/api/frais/{$this->fraisGlobal->id}/echeances", [
            'echeances' => [
                [
                    'libelle' => 'Paiement unique',
                    'montant' => 100000,
                    'date_limite' => '2026-11-30',
                    'ordre' => 1,
                ],
            ],
        ]);
        $echeancesRes->assertStatus(422);

        // Tentative de suppression du frais -> 422
        $delRes = $this->deleteJson("/api/frais/{$this->fraisGlobal->id}");
        $delRes->assertStatus(422);
    }
}
