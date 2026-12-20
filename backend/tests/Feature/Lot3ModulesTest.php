<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Lot3ModulesTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etab;
    private User $admin;
    private User $directeur;
    private User $eleveUser;
    private Eleve $eleve;
    private Classe $classe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etab = Etablissement::create([
            'nom' => 'Collège Scolaris Lot 3',
            'code' => 'CS-L3',
            'type' => TypeEtablissement::CPEG,
            'ville' => 'Cotonou',
            'est_actif' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Plateforme',
            'email' => 'admin.l3@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'actif' => true,
        ]);

        $this->directeur = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Directeur L3',
            'email' => 'dir.l3@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        $this->eleveUser = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Eleve L3',
            'email' => 'eleve.l3@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::ELEVE,
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-07-15',
            'regime' => 'semestriel',
            'est_courante' => true,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => '3ème',
            'ordre' => 4,
        ]);

        $this->classe = Classe::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '3ème B',
        ]);

        $this->eleve = Eleve::create([
            'etablissement_id' => $this->etab->id,
            'user_id' => $this->eleveUser->id,
            'matricule' => 'MAT-L3-01',
            'nom' => 'DOSSOU',
            'prenoms' => 'Amina',
            'sexe' => 'F',
            'date_naissance' => '2011-03-20',
            'lieu_naissance' => 'Porto-Novo',
        ]);

        DB::table('inscriptions')->insert([
            'etablissement_id' => $this->etab->id,
            'eleve_id' => $this->eleve->id,
            'classe_id' => $this->classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2025-09-16',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_ressources_pdf_depot_et_telechargement_par_eleve(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->directeur);

        $file = UploadedFile::fake()->create('cours-fractions.pdf', 120, 'application/pdf');
        $res = $this->post('/api/ressources', [
            'classe_id' => $this->classe->id,
            'categorie' => 'cours',
            'titre' => 'Cours complet sur les fractions',
            'fichier' => $file,
        ]);

        $res->assertCreated();
        $id = $res->json('data.id');

        Sanctum::actingAs($this->eleveUser);
        $this->getJson('/api/ressources')->assertOk()->assertJsonCount(1, 'data');
        $this->get("/api/ressources/{$id}/telecharger")->assertOk();
    }

    public function test_dossier_sante_et_visite_infirmerie(): void
    {
        Sanctum::actingAs($this->directeur);

        $this->putJson("/api/eleves/{$this->eleve->id}/dossier-sante", [
            'groupe_sanguin' => 'O+',
            'allergies' => 'Arachides',
            'contact_urgence_nom' => 'M. DOSSOU',
            'contact_urgence_telephone' => '+2290197112233',
        ])->assertOk()->assertJsonPath('data.groupe_sanguin', 'O+');

        $this->postJson("/api/eleves/{$this->eleve->id}/visites-infirmerie", [
            'date_visite' => '2026-02-12',
            'motif' => 'Fièvre légère',
            'soins_prodigues' => 'Repos et paracétamol',
            'orientation' => 'repos',
            'parent_prevenu' => true,
        ])->assertCreated();

        $this->getJson('/api/sante/dossiers')->assertOk()
            ->assertJsonCount(1, 'dossiers')
            ->assertJsonCount(1, 'visites');

        Sanctum::actingAs($this->eleveUser);
        $this->getJson("/api/eleves/{$this->eleve->id}/dossier-sante")
            ->assertOk()
            ->assertJsonPath('dossier.groupe_sanguin', 'O+');
    }

    public function test_services_annexes_bibliotheque_cantine_transport(): void
    {
        Sanctum::actingAs($this->directeur);

        $livre = $this->postJson('/api/services-annexes/livres', [
            'titre' => 'L\'Enfant Noir',
            'auteur' => 'Camara Laye',
            'exemplaires_total' => 2,
        ])->assertCreated()->json('data');

        $pret = $this->postJson('/api/services-annexes/prets', [
            'livre_id' => $livre['id'],
            'eleve_id' => $this->eleve->id,
            'date_emprunt' => '2026-02-01',
            'date_retour_prevue' => '2026-02-15',
        ])->assertCreated()->json('data');

        $this->assertEquals(1, DB::table('livres')->where('id', $livre['id'])->value('exemplaires_disponibles'));

        $this->postJson("/api/services-annexes/prets/{$pret['id']}/retour")->assertOk();
        $this->assertEquals(2, DB::table('livres')->where('id', $livre['id'])->value('exemplaires_disponibles'));

        $this->postJson('/api/services-annexes/cantine', [
            'eleve_id' => $this->eleve->id,
            'formule' => 'mensuelle',
            'montant_fcfa' => 15000,
            'date_debut' => '2026-02-01',
            'date_fin' => '2026-02-28',
        ])->assertCreated();

        $ligne = $this->postJson('/api/services-annexes/transport/lignes', [
            'nom' => 'Ligne 1 — Calavi',
            'quartiers_desservis' => 'Calavi, Godomey, Fidjrossè',
            'tarif_mensuel_fcfa' => 20000,
            'capacite' => 35,
        ])->assertCreated()->json('data');

        $this->postJson('/api/services-annexes/transport/abonnements', [
            'ligne_transport_id' => $ligne['id'],
            'eleve_id' => $this->eleve->id,
            'point_arret' => 'Carrefour IITA',
        ])->assertCreated();

        $this->getJson('/api/services-annexes/synthese')
            ->assertOk()
            ->assertJsonCount(1, 'bibliotheque.livres')
            ->assertJsonCount(1, 'cantine.abonnements')
            ->assertJsonCount(1, 'transport.lignes');
    }

    public function test_sauvegardes_et_export_complet(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->directeur);

        $this->postJson('/api/exports/sauvegarde-maintenant')->assertCreated();
        $this->getJson('/api/exports/historique')->assertOk()->assertJsonCount(1, 'data');

        $export = $this->get('/api/exports/complet');
        $export->assertOk();
        $this->assertStringContainsString('application/json', (string) $export->headers->get('Content-Type'));
    }

    public function test_abonnements_saas_admin_et_directeur(): void
    {
        Sanctum::actingAs($this->directeur);
        $this->getJson('/api/saas/mon-abonnement')
            ->assertOk()
            ->assertJsonPath('abonnement.plan', 'essai');

        Sanctum::actingAs($this->admin);
        $aboId = $this->putJson("/api/admin/etablissements/{$this->etab->id}/abonnement", [
            'plan' => 'professionnel',
            'statut' => 'actif',
        ])->assertOk()->json('data.id');

        $factureId = $this->postJson("/api/admin/abonnements/{$aboId}/factures", [
            'periode_libelle' => 'Février 2026',
            'montant_fcfa' => 50000,
            'date_echeance' => '2026-02-28',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/admin/factures-saas/{$factureId}/marquer-payee")->assertOk();

        $this->getJson('/api/admin/abonnements')
            ->assertOk()
            ->assertJsonPath('mrr_fcfa', 50000);
    }
}
