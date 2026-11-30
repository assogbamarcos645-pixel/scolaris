<?php

namespace Tests\Feature;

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
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\NotificationEnvoi;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use App\Services\AbsenceService;
use App\Services\BulletinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationEvenementsTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private Periode $trimestre1;
    private Classe $classe6A;
    private Eleve $eleve1;
    private Eleve $eleveSansParent;
    private User $directeurA;
    private User $directeurB;
    private User $enseignantA;
    private User $parentUser1;
    private ParentEleve $parentProfil1;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Établissement A
        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-EVT',
            'email' => 'contact@ccpa-evt.bj',
            'statut' => true,
            'seuil_absences_notification' => 3,
            'delai_relances_jours' => 7,
            'canaux_notification_actifs' => ['database', 'mail', 'sms'],
        ]);

        $this->anneeA = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => true,
        ]);

        $this->trimestre1 = Periode::withoutGlobalScopes()->create([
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

        $this->classe6A = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'niveau_id' => $this->niveau6eme->id,
            'libelle' => '6ème A',
        ]);

        // Élève 1 avec parent
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'EVT-00001',
            'nom' => 'KOUDJO',
            'prenoms' => 'Ablam',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-04-12',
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

        // Élève sans parent
        $this->eleveSansParent = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'EVT-00002',
            'nom' => 'ORPHELIN',
            'prenoms' => 'Marc',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-06-20',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleveSansParent->id,
            'date_inscription' => '2026-09-15',
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
        ]);

        // Utilisateurs
        $this->directeurA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Directeur CCPA',
            'email' => 'directeur@ccpa-evt.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);

        $this->enseignantA = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Professeur CCPA',
            'email' => 'prof@ccpa-evt.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'statut' => true,
        ]);

        $this->parentUser1 = User::create([
            'etablissement_id' => $this->etablissementA->id,
            'name' => 'Parent KOUDJO',
            'email' => 'parent.koudjo@ccpa-evt.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
            'notif_email' => true,
            'notif_sms' => true,
        ]);

        $this->parentProfil1 = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'user_id' => $this->parentUser1->id,
            'nom' => 'KOUDJO',
            'prenoms' => 'Thomas',
            'telephone' => '+229 97 11 22 33',
            'email' => 'parent.koudjo@ccpa-evt.bj',
        ]);

        DB::table('eleve_parent')->insert([
            'parent_id' => $this->parentProfil1->id,
            'eleve_id' => $this->eleve1->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Établissement B
        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => TypeEtablissement::LYCEE,
            'code' => 'LB-EVT',
            'email' => 'contact@behanzin-evt.bj',
            'statut' => true,
            'seuil_absences_notification' => 5,
        ]);

        $this->directeurB = User::create([
            'etablissement_id' => $this->etablissementB->id,
            'name' => 'Directeur LB',
            'email' => 'directeur@behanzin-evt.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'statut' => true,
        ]);
    }

    public function test_publication_bulletin_envoie_notification_une_seule_fois_sans_doublon_a_la_republication(): void
    {
        $bulletin = Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => [
                'moyenne_generale' => '14.50',
                'rang' => 1,
            ],
        ]);

        Sanctum::actingAs($this->directeurA);

        // Première publication
        $response = $this->postJson("/api/bulletins/{$bulletin->id}/publier");
        $response->assertOk();

        // Notification in-app créée
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->parentUser1->id,
        ]);

        // Traces créées dans notification_envois
        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'notifiable_id' => $this->parentUser1->id,
            'type' => 'bulletin_publie',
            'reference_type' => 'bulletin',
            'reference_id' => $bulletin->id,
            'statut' => 'envoye',
        ]);

        $envoisCountInit = NotificationEnvoi::where('reference_type', 'bulletin')
            ->where('reference_id', $bulletin->id)
            ->where('statut', 'envoye')
            ->count();
        $this->assertGreaterThan(0, $envoisCountInit);

        // Republication du même bulletin via service ou endpoint
        /** @var BulletinService $bulletinService */
        $bulletinService = app(BulletinService::class);
        $bulletinService->publier($bulletin->fresh());

        $envoisCountApres = NotificationEnvoi::where('reference_type', 'bulletin')
            ->where('reference_id', $bulletin->id)
            ->where('statut', 'envoye')
            ->count();

        // Le nombre d'envois n'a pas augmenté (anti-doublon respecté)
        $this->assertEquals($envoisCountInit, $envoisCountApres);
    }

    public function test_publication_bulletin_avec_parent_sans_compte_ignore(): void
    {
        $bulletin = Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleveSansParent->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => '12.00', 'rang' => 2],
        ]);

        Sanctum::actingAs($this->directeurA);

        $response = $this->postJson("/api/bulletins/{$bulletin->id}/publier");
        $response->assertOk();

        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'type' => 'bulletin_publie',
            'statut' => 'ignore',
            'erreur' => 'Aucun compte utilisateur parent rattaché à cet élève.',
        ]);
    }

    public function test_seuil_absences_franchi_envoie_alerte_puis_non_renvoye_au_meme_palier(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Saisie absence 1 (non justifiée)
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-01',
            'type' => 'absence',
        ])->assertCreated();

        // Saisie absence 2
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-02',
            'type' => 'absence',
        ])->assertCreated();

        // Aucune notification encore envoyée (seuil = 3)
        $this->assertDatabaseMissing('notification_envois', [
            'type' => 'absence_non_justifiee',
            'reference_id' => $this->eleve1->id,
        ]);

        // Saisie absence 3 -> Seuil franchi !
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-05',
            'type' => 'absence',
        ])->assertCreated();

        // Notification envoyée
        $this->assertDatabaseHas('notification_envois', [
            'type' => 'absence_non_justifiee',
            'reference_type' => 'eleve',
            'reference_id' => $this->eleve1->id,
            'statut' => 'envoye',
        ]);

        $nbEnvoisDbInit = NotificationEnvoi::where('type', 'absence_non_justifiee')
            ->where('reference_id', $this->eleve1->id)
            ->where('canal', 'database')
            ->where('statut', 'envoye')
            ->count();
        $this->assertEquals(1, $nbEnvoisDbInit);

        // Saisie absence 4 -> Cumul = 4, toujours palier 1. Pas de nouvelle alerte !
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-06',
            'type' => 'absence',
        ])->assertCreated();

        $nbEnvoisDbApres = NotificationEnvoi::where('type', 'absence_non_justifiee')
            ->where('reference_id', $this->eleve1->id)
            ->where('canal', 'database')
            ->where('statut', 'envoye')
            ->count();
        $this->assertEquals(1, $nbEnvoisDbApres);
    }

    public function test_seuil_absences_configurable_par_etablissement(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Mise à jour du paramétrage : seuil = 2
        $responseParam = $this->putJson('/api/etablissement/notifications', [
            'seuil_absences_notification' => 2,
            'delai_relances_jours' => 5,
            'canaux_notification_actifs' => ['database', 'mail'],
        ]);
        $responseParam->assertOk()
            ->assertJsonPath('data.seuil_absences_notification', 2);

        // Saisie 1ère absence
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-10',
            'type' => 'absence',
        ])->assertCreated();

        $this->assertDatabaseMissing('notification_envois', [
            'type' => 'absence_non_justifiee',
            'reference_id' => $this->eleve1->id,
        ]);

        // Saisie 2ème absence -> Seuil 2 atteint !
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-11',
            'type' => 'absence',
        ])->assertCreated();

        $this->assertDatabaseHas('notification_envois', [
            'type' => 'absence_non_justifiee',
            'reference_type' => 'eleve',
            'reference_id' => $this->eleve1->id,
            'statut' => 'envoye',
        ]);
    }

    public function test_justification_absence_recalcule_cumul_sans_retractation(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 3 absences créées
        for ($i = 1; $i <= 3; $i++) {
            $rep = $this->postJson('/api/absences', [
                'classe_id' => $this->classe6A->id,
                'eleve_id' => $this->eleve1->id,
                'date' => "2026-10-0{$i}",
                'type' => 'absence',
            ]);
            $rep->assertCreated();
        }

        /** @var AbsenceService $absenceService */
        $absenceService = app(AbsenceService::class);
        $statutInit = $absenceService->verifierSeuil($this->eleve1, $this->trimestre1);
        $this->assertEquals(3, $statutInit['cumul_absences_non_justifiees']);

        // Justification de la 1ère absence
        $premiereAbsence = Absence::where('eleve_id', $this->eleve1->id)->orderBy('id')->first();
        $this->patchJson("/api/absences/{$premiereAbsence->id}/justifier", [
            'motif' => 'Certificat médical présenté',
        ])->assertOk();

        // Cumul recalculé à 2
        $statutApres = $absenceService->verifierSeuil($this->eleve1, $this->trimestre1);
        $this->assertEquals(2, $statutApres['cumul_absences_non_justifiees']);
        $this->assertFalse($statutApres['seuil_franchi']);

        // Aucune notification de rétractation n'existe
        $this->assertDatabaseMissing('notification_envois', [
            'type' => 'retractation',
        ]);
    }

    public function test_statistiques_des_notifications(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Publication d'un bulletin pour créer des traces
        $bulletin = Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => '15.00', 'rang' => 1],
        ]);
        $this->postJson("/api/bulletins/{$bulletin->id}/publier")->assertOk();

        $response = $this->getJson('/api/notifications/statistiques');
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_envois',
                    'par_statut',
                    'par_canal',
                    'par_type',
                ],
            ]);

        $this->assertGreaterThan(0, $response->json('data.total_envois'));
        $this->assertArrayHasKey('bulletin_publie', $response->json('data.par_type'));
    }

    public function test_enseignant_recoit_403_sur_parametrage_et_statistiques(): void
    {
        Sanctum::actingAs($this->enseignantA);

        $this->getJson('/api/etablissement/notifications')->assertForbidden();
        $this->putJson('/api/etablissement/notifications', [
            'seuil_absences_notification' => 4,
            'delai_relances_jours' => 10,
            'canaux_notification_actifs' => ['database'],
        ])->assertForbidden();

        $this->getJson('/api/notifications/statistiques')->assertForbidden();
    }

    public function test_isolation_multi_etablissement(): void
    {
        Sanctum::actingAs($this->directeurB);

        // Le directeur B ne peut pas publier le bulletin de l'établissement A
        $bulletinA = Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => '11.00', 'rang' => 4],
        ]);

        $this->postJson("/api/bulletins/{$bulletinA->id}/publier")
            ->assertNotFound();

        // Paramètres propres à l'établissement B
        $responseParam = $this->getJson('/api/etablissement/notifications');
        $responseParam->assertOk()
            ->assertJsonPath('data.seuil_absences_notification', 5);

        // Statistiques de l'établissement B sont vides
        $responseStats = $this->getJson('/api/notifications/statistiques');
        $responseStats->assertOk()
            ->assertJsonPath('data.total_envois', 0);
    }

    public function test_republication_bulletin_apres_echec_permet_le_renvoi(): void
    {
        $bulletin = Bulletin::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'periode_id' => $this->trimestre1->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => ['moyenne_generale' => '13.50', 'rang' => 2],
        ]);

        // Simuler un envoi précédent qui a échoué (statut = echec)
        NotificationEnvoi::create([
            'etablissement_id' => $this->etablissementA->id,
            'notifiable_id' => $this->parentUser1->id,
            'notifiable_type' => User::class,
            'type' => 'bulletin_publie',
            'canal' => 'mail',
            'statut' => 'echec',
            'erreur' => 'Erreur SMTP temporaire',
            'reference_type' => 'bulletin',
            'reference_id' => $bulletin->id,
            'created_at' => now()->subHour(),
        ]);

        Sanctum::actingAs($this->directeurA);

        // La republication doit être tentée car il n'existe pas d'envoi avec statut 'envoye'
        $response = $this->postJson("/api/bulletins/{$bulletin->id}/publier");
        $response->assertOk();

        $this->assertDatabaseHas('notification_envois', [
            'etablissement_id' => $this->etablissementA->id,
            'reference_type' => 'bulletin',
            'reference_id' => $bulletin->id,
            'statut' => 'envoye',
        ]);
    }

    public function test_franchissement_seuil_absences_renvoye_si_cumul_redescend_apres_justification_puis_remonte(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1. Saisie de 3 absences -> Seuil 3 franchi, première alerte
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/absences', [
                'classe_id' => $this->classe6A->id,
                'eleve_id' => $this->eleve1->id,
                'date' => "2026-10-0{$i}",
                'type' => 'absence',
            ])->assertCreated();
        }

        $nbAlertesApres3 = NotificationEnvoi::where('type', 'absence_non_justifiee')
            ->where('reference_id', $this->eleve1->id)
            ->where('canal', 'database')
            ->where('statut', 'envoye')
            ->count();
        $this->assertEquals(1, $nbAlertesApres3);

        // 2. Justification de la première absence -> le cumul d'absences non justifiées redescend à 2
        $premiereAbsence = Absence::where('eleve_id', $this->eleve1->id)->orderBy('id')->first();
        $this->patchJson("/api/absences/{$premiereAbsence->id}/justifier", [
            'motif' => 'Raison médicale certifiée',
        ])->assertOk();

        /** @var AbsenceService $absenceService */
        $absenceService = app(AbsenceService::class);
        $statutApresJustif = $absenceService->verifierSeuil($this->eleve1, $this->trimestre1);
        $this->assertEquals(2, $statutApresJustif['cumul_absences_non_justifiees']);

        // 3. Saisie d'une 4ème absence -> le cumul remonte à 3 (palier 0 -> palier 1 de nouveau franchi !)
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-08',
            'type' => 'absence',
        ])->assertCreated();

        // Une nouvelle alerte doit être émise
        $nbAlertesApresRemontee = NotificationEnvoi::where('type', 'absence_non_justifiee')
            ->where('reference_id', $this->eleve1->id)
            ->where('canal', 'database')
            ->where('statut', 'envoye')
            ->count();
        $this->assertEquals(2, $nbAlertesApresRemontee);

        // 4. Saisie d'une 5ème absence -> cumul = 4 (reste sur le même palier 1, pas de doublon)
        $this->postJson('/api/absences', [
            'classe_id' => $this->classe6A->id,
            'eleve_id' => $this->eleve1->id,
            'date' => '2026-10-09',
            'type' => 'absence',
        ])->assertCreated();

        $nbAlertesApres5 = NotificationEnvoi::where('type', 'absence_non_justifiee')
            ->where('reference_id', $this->eleve1->id)
            ->where('canal', 'database')
            ->where('statut', 'envoye')
            ->count();
        $this->assertEquals(2, $nbAlertesApres5);
    }
}
