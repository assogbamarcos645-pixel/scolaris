<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use App\Notifications\MessageDirectNotification;
use App\Notifications\SanctionDisciplinaireNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Lot2ModulesTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etab;
    private User $directeur;
    private User $parentUser;
    private Eleve $eleve;
    private Classe $classe3e;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etab = Etablissement::create([
            'nom' => 'CEG Scolaris Lot 2',
            'code' => 'CEG-L2',
            'type' => TypeEtablissement::CEG,
            'ville' => 'Cotonou',
            'est_actif' => true,
        ]);

        $this->directeur = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Directeur Test',
            'email' => 'dir.lot2@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        $this->parentUser = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Parent Test',
            'email' => 'parent.lot2@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'actif' => true,
        ]);

        $parent = ParentEleve::create([
            'etablissement_id' => $this->etab->id,
            'user_id' => $this->parentUser->id,
            'nom' => 'HOUNGBEDJI',
            'prenoms' => 'Jean',
            'telephone' => '+2290197000000',
            'email' => 'parent.lot2@scolaris.bj',
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-07-15',
            'regime' => 'semestriel',
            'est_courante' => true,
        ]);

        $niveau3e = Niveau::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => '3ème',
            'ordre' => 4,
        ]);

        $this->classe3e = Classe::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau3e->id,
            'libelle' => '3ème A',
        ]);

        $this->eleve = Eleve::create([
            'etablissement_id' => $this->etab->id,
            'matricule' => 'MAT-L2-001',
            'nom' => 'HOUNGBEDJI',
            'prenoms' => 'Marc',
            'sexe' => 'M',
            'date_naissance' => '2011-05-12',
            'lieu_naissance' => 'Cotonou',
        ]);

        DB::table('eleve_parent')->insert([
            'eleve_id' => $this->eleve->id,
            'parent_id' => $parent->id,
            'lien' => 'pere',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('inscriptions')->insert([
            'etablissement_id' => $this->etab->id,
            'eleve_id' => $this->eleve->id,
            'classe_id' => $this->classe3e->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2025-09-16',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $periode = Periode::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'numero' => 1,
            'libelle' => '1er Semestre',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-01-31',
        ]);

        Bulletin::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'eleve_id' => $this->eleve->id,
            'classe_id' => $this->classe3e->id,
            'periode_id' => $periode->id,
            'snapshot' => [
                'moyenne_generale' => 14.5,
                'rang' => 1,
                'effectif_classe' => 1,
            ],
        ]);
    }

    public function test_messagerie_directe_envoie_notifie_et_marque_lu(): void
    {
        Notification::fake();

        Sanctum::actingAs($this->directeur);

        $contactsRes = $this->getJson('/api/messagerie/contacts');
        $contactsRes->assertOk();
        $this->assertNotEmpty($contactsRes->json('data'));

        $sendRes = $this->postJson('/api/messagerie/messages', [
            'destinataire_id' => $this->parentUser->id,
            'eleve_id' => $this->eleve->id,
            'objet' => 'Convocation réunion parents',
            'contenu' => 'Merci de vous présenter vendredi à 15h au bureau du censeur.',
        ]);

        $sendRes->assertCreated();
        $messageId = $sendRes->json('data.id');

        Notification::assertSentTo($this->parentUser, MessageDirectNotification::class);

        Sanctum::actingAs($this->parentUser);
        $inbox = $this->getJson('/api/messagerie/messages?boite=recus');
        $inbox->assertOk();
        $this->assertEquals(1, $inbox->json('non_lus'));

        $this->postJson("/api/messagerie/messages/{$messageId}/lu")->assertOk();

        $inboxAfter = $this->getJson('/api/messagerie/messages?boite=recus');
        $this->assertEquals(0, $inboxAfter->json('non_lus'));
    }

    public function test_sanction_disciplinaire_notifie_parent_et_trace_dans_audit(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->directeur);

        $res = $this->postJson("/api/eleves/{$this->eleve->id}/faits", [
            'date_fait' => '2026-02-10',
            'type' => 'discipline',
            'gravite' => 'urgent',
            'type_sanction' => 'blame',
            'decision_prise' => 'Convocation du tuteur lundi matin',
            'titre' => 'Perturbation répétée du cours de mathématiques',
            'description' => 'Refus répété de respecter les consignes en classe.',
        ]);

        $res->assertCreated()
            ->assertJsonPath('parents_notifies', 1)
            ->assertJsonPath('data.type_sanction', 'blame')
            ->assertJsonPath('data.visible_parent', true);

        Notification::assertSentTo($this->parentUser, SanctionDisciplinaireNotification::class);

        $sanctions = $this->getJson('/api/discipline/sanctions');
        $sanctions->assertOk();
        $this->assertCount(1, $sanctions->json('data'));

        $audit = $this->getJson('/api/audit?entite_type=sanction');
        $audit->assertOk();
        $this->assertGreaterThanOrEqual(1, $audit->json('stats.discipline'));
    }

    public function test_statistiques_bepc_bac_et_rapport_inspection_pdf(): void
    {
        Sanctum::actingAs($this->directeur);

        $stats = $this->getJson('/api/examens/statistiques-officielles');
        $stats->assertOk()
            ->assertJsonPath('bepc.effectif', 1)
            ->assertJsonPath('bepc.admis', 1)
            ->assertJsonPath('bepc.taux_reussite', 100)
            ->assertJsonPath('bepc.mentions.bien', 1);

        $pdf = $this->get('/api/examens/rapport-inspection/pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_push_subscription_subscribe_config_et_unsubscribe(): void
    {
        Sanctum::actingAs($this->parentUser);

        $this->postJson('/api/push/subscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-token-123',
            'keys' => [
                'p256dh' => 'BTestPublicKey',
                'auth' => 'TestAuthSecret',
            ],
        ])->assertCreated()->assertJsonPath('data.subscribed', true);

        $this->getJson('/api/push/config')
            ->assertOk()
            ->assertJsonPath('subscribed', true)
            ->assertJsonPath('subscriptions_count', 1);

        $this->postJson('/api/push/unsubscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-token-123',
        ])->assertOk()->assertJsonPath('subscribed', false);
    }
}
