<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutInscription;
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
use App\Models\NotificationEnvoi;
use App\Models\ParentEleve;
use App\Models\User;
use App\Notifications\RelancePaiementNotification;
use App\Services\Sms\SmsGatewayInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RelanceTest extends TestCase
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
    private Frais $fraisScolarite;
    private Echeance $echeance1;
    private Echeance $echeance2;
    private User $directeurA;
    private User $directeurB;
    private User $enseignantA;
    private User $parentUserA;
    private ParentEleve $parentProfilA;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-REL',
            'email' => 'contact@ccpa-rel.bj',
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

        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'REL-00001',
            'nom' => 'SOSSOU',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-02-15',
            'lieu_naissance' => 'Cotonou',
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

        // Frais avec 2 échéances échues (date limite passée)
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
            'date_limite' => '2026-10-15',
            'ordre' => 1,
        ]);

        $this->echeance2 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'frais_id' => $this->fraisScolarite->id,
            'libelle' => 'Tranche 2',
            'montant' => 30000,
            'date_limite' => '2026-11-15',
            'ordre' => 2,
        ]);

        // Parents et Utilisateurs
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-rel.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-rel.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentUserA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent SOSSOU',
            'email' => 'parent.sossou@ccpa-rel.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
            'notif_email' => true,
            'notif_sms' => true,
        ]);

        $this->parentProfilA = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentUserA->id,
            'nom' => 'SOSSOU',
            'prenoms' => 'Paul',
            'telephone' => '+229 97 12 34 56',
            'email' => 'parent.sossou@ccpa-rel.bj',
        ]);

        DB::table('eleve_parent')->insert([
            'parent_id' => $this->parentProfilA->id,
            'eleve_id' => $this->eleve1->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Établissement B pour tests d'isolation
        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE,
            'code' => 'LB-REL',
            'email' => 'contact@behanzin-rel.bj',
            'statut' => true,
        ]);

        $this->directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur LB',
            'email' => 'directeur@behanzin-rel.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);
    }

    public function test_relance_individuelle_envoie_notifications_et_trace_envois(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/eleves/{$this->eleve1->id}/relance");

        $response->assertOk()
            ->assertJsonPath('data.statut', 'envoye')
            ->assertJsonPath('data.montant_retard', 60000)
            ->assertJsonPath('data.echeances_relancees', 2);

        // Vérification de la notification in-app dans la table notifications
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $this->parentUserA->id,
        ]);

        // Vérification de la traçabilité dans notification_envois
        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'notifiable_id' => $this->parentUserA->id,
            'canal' => 'database',
            'statut' => 'envoye',
            'reference_id' => $this->echeance1->id,
        ]);

        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'notifiable_id' => $this->parentUserA->id,
            'canal' => 'mail',
            'statut' => 'envoye',
        ]);

        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'notifiable_id' => $this->parentUserA->id,
            'canal' => 'sms',
            'statut' => 'envoye',
        ]);
    }

    public function test_respect_des_preferences_et_absence_de_coordonnees(): void
    {
        // Désactivation des préférences email et suppression du téléphone
        $this->parentUserA->update([
            'notif_email' => false,
            'notif_sms' => true,
        ]);
        $this->parentProfilA->update([
            'telephone' => '',
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/eleves/{$this->eleve1->id}/relance");

        $response->assertOk()
            ->assertJsonPath('data.statut', 'envoye');

        // Canal Mail ignoré car préférence désactivée
        $this->assertDatabaseHas('notification_envois', [
            'notifiable_id' => $this->parentUserA->id,
            'canal' => 'mail',
            'statut' => 'ignore',
            'erreur' => 'Notifications email désactivées',
        ]);

        // Canal SMS ignoré car numéro manquant
        $this->assertDatabaseHas('notification_envois', [
            'notifiable_id' => $this->parentUserA->id,
            'canal' => 'sms',
            'statut' => 'ignore',
            'erreur' => 'Numéro de téléphone manquant',
        ]);
    }

    public function test_anti_doublon_empeche_deux_relances_en_moins_de_7_jours(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Premier envoi réussi
        $rep1 = $this->postJson("/api/eleves/{$this->eleve1->id}/relance");
        $rep1->assertOk()->assertJsonPath('data.statut', 'envoye');

        // Deuxième envoi immédiat -> Doit être ignoré car déjà relancé il y a moins de 7 jours
        $rep2 = $this->postJson("/api/eleves/{$this->eleve1->id}/relance");
        $rep2->assertOk()
            ->assertJsonPath('data.statut', 'ignore')
            ->assertJsonPath('data.envoyes', 0);
    }

    public function test_mode_dry_run_ne_cree_aucune_notification(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/eleves/{$this->eleve1->id}/relance", [
            'dry_run' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.statut', 'simule')
            ->assertJsonPath('data.montant_retard', 60000);

        // Aucune ligne dans notifications ni notification_envois
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('notification_envois', 0);
    }

    public function test_relances_en_masse_avec_filtres(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson('/api/finances/relances', [
            'classe_id' => $this->classe6A->id,
            'dry_run' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.total_impayes_detectes', 1)
            ->assertJsonPath('data.total_envoyes', 1)
            ->assertJsonPath('data.total_ignores', 0);
    }

    public function test_historique_des_relances_filtre_par_etablissement_et_canal(): void
    {
        // Envoi d'une relance
        Sanctum::actingAs($this->directeurA);
        $this->postJson("/api/eleves/{$this->eleve1->id}/relance");

        // Historique filtré sur canal sms
        $response = $this->getJson('/api/finances/relances/historique?canal=sms');

        $response->assertOk()
            ->assertJsonPath('total', 2); // 2 échéances relancées par SMS

        $firstItem = $response->json('data.0');
        $this->assertEquals('sms', $firstItem['canal']);
        $this->assertEquals('envoye', $firstItem['statut']);
    }

    public function test_commande_artisan_finances_relancer(): void
    {
        // 1. Dry run (par défaut)
        $this->artisan('finances:relancer', ['--etablissement' => $this->etablissementA->id])
            ->expectsOutputToContain('Mode DRY-RUN actif')
            ->assertSuccessful();

        $this->assertDatabaseCount('notification_envois', 0);

        // 2. Envoi réel
        $this->artisan('finances:relancer', ['--envoyer' => true, '--etablissement' => $this->etablissementA->id])
            ->expectsOutputToContain('Mode ENVOI RÉEL')
            ->assertSuccessful();

        $this->assertGreaterThan(0, NotificationEnvoi::count());
    }

    public function test_enseignant_et_parent_ne_peuvent_pas_relancer(): void
    {
        Sanctum::actingAs($this->enseignantA);
        $this->postJson('/api/finances/relances')->assertForbidden();
        $this->postJson("/api/eleves/{$this->eleve1->id}/relance")->assertForbidden();
        $this->getJson('/api/finances/relances/historique')->assertForbidden();

        Sanctum::actingAs($this->parentUserA);
        $this->postJson('/api/finances/relances')->assertForbidden();
        $this->postJson("/api/eleves/{$this->eleve1->id}/relance")->assertForbidden();
        $this->getJson('/api/finances/relances/historique')->assertForbidden();
    }

    public function test_isolation_multi_etablissement(): void
    {
        Sanctum::actingAs($this->directeurB);

        // Le directeur B ne peut pas relancer un élève de l'établissement A
        $this->postJson("/api/eleves/{$this->eleve1->id}/relance")
            ->assertNotFound();

        // L'historique du directeur B est vide
        $response = $this->getJson('/api/finances/relances/historique');
        $response->assertOk()
            ->assertJsonPath('total', 0);
    }
}
