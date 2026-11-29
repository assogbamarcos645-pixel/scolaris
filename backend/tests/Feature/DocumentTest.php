<?php

namespace Tests\Feature;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutDocument;
use App\Enums\StatutInscription;
use App\Enums\TypeDocument;
use App\Enums\TypeEtablissement;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private AnneeScolaire $anneeB;
    private Niveau $niveau6eme;
    private Classe $classe6A;
    private Eleve $eleve1;
    private Eleve $eleve2;
    private Eleve $eleveNonInscrit;
    private User $directeurA;
    private User $adminA;
    private User $enseignantA;
    private User $parentA;
    private ParentEleve $profilParentA;
    private User $directeurB;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-DOC',
            'email' => 'contact@ccpa-doc.bj',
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

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        // Élève 1 inscrit en 6ème
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00001',
            'nom' => 'HOUNGBEDJI',
            'prenoms' => 'Aurore',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2013-08-15',
            'lieu_naissance' => 'Porto-Novo',
            'adresse' => 'Quartier Avakpa',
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

        // Élève 2 inscrit en 6ème
        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00002',
            'nom' => 'SODJINOU',
            'prenoms' => 'Brice',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-03-22',
            'lieu_naissance' => 'Abomey-Calavi',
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

        // Élève non inscrit
        $this->eleveNonInscrit = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '2026-00099',
            'nom' => 'SOSSOU',
            'prenoms' => 'Gilles',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2012-05-01',
            'lieu_naissance' => 'Ouidah',
            'actif' => true,
        ]);

        // Utilisateurs
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-doc.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->adminA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Admin CCPA',
            'email' => 'admin@ccpa-doc.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-doc.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent HOUNGBEDJI',
            'email' => 'parent.houngbedji@ccpa-doc.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        $this->profilParentA = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentA->id,
            'nom' => 'HOUNGBEDJI',
            'prenoms' => 'Armand',
            'telephone' => '+229 97 11 22 33',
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
            'code' => 'LB-DOC',
            'email' => 'contact@behanzin-doc.bj',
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

        $this->directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur Béhanzin',
            'email' => 'directeur@behanzin-doc.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);
    }

    public function test_emission_certificat_scolarite_et_numerotation_atomique(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
            'annee_scolaire_id' => $this->anneeA->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'certificat_scolarite')
            ->assertJsonPath('data.numero', 'CS-2026-00001')
            ->assertJsonPath('data.statut', 'valide');

        $this->assertEquals(64, strlen($response->json('data.token_verification')));

        // Deuxième certificat pour un autre élève -> CS-2026-00002
        $res2 = $this->postJson("/api/eleves/{$this->eleve2->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
            'annee_scolaire_id' => $this->anneeA->id,
        ]);

        $res2->assertStatus(201)
            ->assertJsonPath('data.numero', 'CS-2026-00002');
    }

    public function test_emission_attestation_inscription_et_carte_scolaire(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Attestation d'inscription -> préfixe AI
        $resAI = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::ATTESTATION_INSCRIPTION->value,
        ]);
        $resAI->assertStatus(201)
            ->assertJsonPath('data.numero', 'AI-2026-00001');

        // Carte scolaire -> préfixe CT
        $resCT = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CARTE_SCOLAIRE->value,
        ]);
        $resCT->assertStatus(201)
            ->assertJsonPath('data.numero', 'CT-2026-00001');
    }

    public function test_refus_emission_sans_inscription_active(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/eleves/{$this->eleveNonInscrit->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['eleve_id']);
    }

    public function test_refus_emission_doublon_document_valide(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er certificat émis
        $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ])->assertStatus(201);

        // Tentative d'émission d'un 2ème certificat valide pour le même élève et la même année -> 422
        $resDoublon = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);

        $resDoublon->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_revocation_document(): void
    {
        Sanctum::actingAs($this->directeurA);

        $createRes = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $documentId = $createRes->json('data.id');

        $revocRes = $this->postJson("/api/documents/{$documentId}/revoquer");

        $revocRes->assertStatus(200)
            ->assertJsonPath('data.statut', 'revoque');

        $this->assertNotNull($revocRes->json('data.revoque_le'));
        $this->assertDatabaseHas('documents', [
            'id' => $documentId,
            'statut' => 'revoque',
        ]);

        // Après révocation, l'élève peut recevoir un nouveau certificat
        $resNouveau = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $resNouveau->assertStatus(201)
            ->assertJsonPath('data.numero', 'CS-2026-00002');
    }

    public function test_verification_publique_valide_revoque_et_inconnu(): void
    {
        Sanctum::actingAs($this->directeurA);

        $docRes = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $token = $docRes->json('data.token_verification');
        $docId = $docRes->json('data.id');

        // 1. Vérification publique d'un document VALIDE (sans token d'auth)
        $resPublicValide = $this->getJson("/api/verification/{$token}");
        $resPublicValide->assertStatus(200)
            ->assertJsonPath('data.statut', 'valide')
            ->assertJsonPath('data.numero', 'CS-2026-00001')
            ->assertJsonPath('data.eleve.nom', 'HOUNGBEDJI')
            ->assertJsonPath('data.eleve.prenoms', 'Aurore')
            ->assertJsonPath('data.classe', '6ème A')
            ->assertJsonPath('data.annee_scolaire', '2026-2027');

        // AUCUNE donnée sensible dans la réponse publique
        $resPublicValide->assertJsonMissing(['adresse'])
            ->assertJsonMissing(['parents'])
            ->assertJsonMissing(['notes'])
            ->assertJsonMissing(['matricule'])
            ->assertJsonMissing(['date_naissance']);

        // 2. Révocation puis nouvelle vérification publique -> statut REVOQUE
        $this->postJson("/api/documents/{$docId}/revoquer");

        $resPublicRevoque = $this->getJson("/api/verification/{$token}");
        $resPublicRevoque->assertStatus(200)
            ->assertJsonPath('data.statut', 'revoque');

        // 3. Jeton inconnu -> 404
        $resInconnu = $this->getJson('/api/verification/token_totalement_inconnu_123456789');
        $resInconnu->assertStatus(404);
    }

    public function test_generation_pdf_documents(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1. Certificat de scolarité
        $doc1 = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $pdf1 = $this->get("/api/documents/{$doc1->json('data.id')}/pdf");
        $pdf1->assertStatus(200);
        $this->assertEquals('application/pdf', $pdf1->headers->get('content-type'));
        $this->assertNotEmpty($pdf1->getContent());

        // 2. Attestation d'inscription
        $doc2 = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::ATTESTATION_INSCRIPTION->value,
        ]);
        $pdf2 = $this->get("/api/documents/{$doc2->json('data.id')}/pdf");
        $pdf2->assertStatus(200);
        $this->assertEquals('application/pdf', $pdf2->headers->get('content-type'));

        // 3. Carte scolaire
        $doc3 = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CARTE_SCOLAIRE->value,
        ]);
        $pdf3 = $this->get("/api/documents/{$doc3->json('data.id')}/pdf");
        $pdf3->assertStatus(200);
        $this->assertEquals('application/pdf', $pdf3->headers->get('content-type'));
    }

    public function test_parent_limite_a_ses_enfants_et_refus_carte_scolaire(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Document pour élève 1 (enfant de Parent A)
        $docEleve1 = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $idCS1 = $docEleve1->json('data.id');

        // Carte scolaire pour élève 1
        $carteEleve1 = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CARTE_SCOLAIRE->value,
        ]);
        $idCT1 = $carteEleve1->json('data.id');

        // Document pour élève 2 (NON enfant de Parent A)
        $docEleve2 = $this->postJson("/api/eleves/{$this->eleve2->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $idCS2 = $docEleve2->json('data.id');

        // Connexion en tant que Parent A
        Sanctum::actingAs($this->parentA);

        // Certificat de son enfant : 200 OK
        $this->get("/api/documents/{$idCS1}/pdf")->assertStatus(200);

        // Carte scolaire de son enfant : 403 Forbidden (règle explicite : sauf carte scolaire)
        $this->get("/api/documents/{$idCT1}/pdf")->assertStatus(403);

        // Certificat d'un enfant tiers : 403 Forbidden
        $this->get("/api/documents/{$idCS2}/pdf")->assertStatus(403);
    }

    public function test_enseignant_recoit_403_sur_routes_documents(): void
    {
        Sanctum::actingAs($this->directeurA);
        $doc = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $docId = $doc->json('data.id');

        Sanctum::actingAs($this->enseignantA);

        // Émission -> 403
        $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::ATTESTATION_INSCRIPTION->value,
        ])->assertStatus(403);

        // Révocation -> 403
        $this->postJson("/api/documents/{$docId}/revoquer")->assertStatus(403);

        // Téléchargement PDF -> 403
        $this->get("/api/documents/{$docId}/pdf")->assertStatus(403);
    }

    public function test_isolation_multi_etablissement_documents(): void
    {
        Sanctum::actingAs($this->directeurA);
        $doc = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $docId = $doc->json('data.id');

        // Directeur établissement B
        Sanctum::actingAs($this->directeurB);

        // Tentative d'accès au PDF -> 404
        $this->get("/api/documents/{$docId}/pdf")->assertStatus(404);

        // Tentative de révocation -> 404
        $this->postJson("/api/documents/{$docId}/revoquer")->assertStatus(404);

        // Tentative d'émission pour l'élève de l'établissement A -> 404
        $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::ATTESTATION_INSCRIPTION->value,
        ])->assertStatus(404);
    }

    public function test_throttle_verification_publique(): void
    {
        Sanctum::actingAs($this->directeurA);
        $doc = $this->postJson("/api/eleves/{$this->eleve1->id}/documents", [
            'type' => TypeDocument::CERTIFICAT_SCOLARITE->value,
        ]);
        $token = $doc->json('data.token_verification');

        // Envoi de 30 requêtes autorisées
        for ($i = 0; $i < 30; $i++) {
            $res = $this->getJson("/api/verification/{$token}");
            $this->assertEquals(200, $res->getStatusCode());
        }

        // La 31ème requête doit être bloquée par le throttle (429 Too Many Requests)
        $resBloquee = $this->getJson("/api/verification/{$token}");
        $this->assertEquals(429, $resBloquee->getStatusCode());
    }
}
