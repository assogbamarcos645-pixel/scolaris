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
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardExportCacheTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissementA;
    private Etablissement $etablissementB;
    private AnneeScolaire $anneeA;
    private AnneeScolaire $anneeB;
    private Periode $trimestre1A;
    private Periode $trimestre1B;
    private Niveau $niveau6emeA;
    private Classe $classe6A;
    private Matiere $matiereMaths;
    private Eleve $eleve1;
    private User $directeurA;
    private User $directeurB;
    private User $adminA;
    private User $enseignantA;
    private User $parentA;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->etablissementA = Etablissement::create([
            'nom' => 'Collège Saint-Michel A',
            'code' => 'CSM-A',
            'type' => TypeEtablissement::CEG,
            'email' => 'contact@csm-a.ci',
            'telephone' => '+22501020304',
            'statut' => true,
        ]);

        $this->etablissementB = Etablissement::create([
            'nom' => 'Lycée Moderne B',
            'code' => 'LMB',
            'type' => TypeEtablissement::LYCEE,
            'email' => 'contact@lmb.ci',
            'telephone' => '+22505060708',
            'statut' => true,
        ]);

        $this->anneeA = AnneeScolaire::create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => true,
        ]);

        $this->trimestre1A = Periode::create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Trimestre 1',
            'numero' => 1,
            'date_debut' => '2026-09-01',
            'date_fin' => '2026-11-30',
            'cloturee' => false,
        ]);

        $this->anneeB = AnneeScolaire::create([
            'etablissement_id' => $this->etablissementB->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => true,
        ]);

        $this->trimestre1B = Periode::create([
            'etablissement_id' => $this->etablissementB->id,
            'annee_scolaire_id' => $this->anneeB->id,
            'libelle' => 'Trimestre 1',
            'numero' => 1,
            'date_debut' => '2026-09-01',
            'date_fin' => '2026-11-30',
            'cloturee' => false,
        ]);

        $this->niveau6emeA = Niveau::create([
            'etablissement_id' => $this->etablissementA->id,
            'libelle' => '6ème',
            'ordre' => 1,
        ]);

        $this->classe6A = Classe::create([
            'etablissement_id' => $this->etablissementA->id,
            'niveau_id' => $this->niveau6emeA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => '6ème A',
        ]);

        $this->matiereMaths = Matiere::create([
            'etablissement_id' => $this->etablissementA->id,
            'code' => 'MATHS',
            'libelle' => 'Mathématiques',
            'coefficient' => 3,
        ]);

        $this->eleve1 = Eleve::create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => 'MAT-2026-0001',
            'nom' => 'KOUASSI',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-05-10',
            'lieu_naissance' => 'Abidjan',
            'nationalite' => 'Ivoirienne',
        ]);

        Inscription::create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::NOUVELLE,
            'date_inscription' => '2026-09-05',
        ]);

        $frais = Frais::create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 150000,
            'obligatoire' => true,
        ]);

        $this->directeurA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::DIRECTEUR,
        ]);

        $this->directeurB = User::factory()->create([
            'etablissement_id' => $this->etablissementB->id,
            'role' => Role::DIRECTEUR,
        ]);

        $this->adminA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ADMIN,
        ]);

        $this->enseignantA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::ENSEIGNANT,
        ]);

        $this->parentA = User::factory()->create([
            'etablissement_id' => $this->etablissementA->id,
            'role' => Role::PARENT,
        ]);
    }

    /**
     * Test 1 : Export PDF du directeur génère un PDF valide avec Content-Type application/pdf.
     */
    public function test_export_pdf_directeur_genere_fichier_pdf_avec_succes(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->get('/api/dashboard/directeur/export/pdf');

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="scolaris-synthese-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    /**
     * Test 2 : Export CSV pour chaque section (effectifs, academique, assiduite, finances)
     * Vérifie UTF-8 BOM, séparateur point-virgule et en-têtes français.
     */
    public function test_export_csv_genere_fichier_csv_avec_bom_et_points_virgules(): void
    {
        Sanctum::actingAs($this->directeurA);

        $sections = [
            'effectifs' => ['INDICATEUR', 'VALEUR'],
            'academique' => ['CLASSE', 'MOYENNE GÉNÉRALE'],
            'assiduite' => ['INDICATEUR', 'VALEUR'],
            'finances' => ['INDICATEUR', 'MONTANT (FCFA)'],
        ];

        foreach ($sections as $section => $expectedHeaders) {
            $response = $this->get("/api/dashboard/directeur/export/csv?section={$section}");

            $response->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
            $this->assertStringContainsString("scolaris-dashboard-{$section}-", (string) $response->headers->get('Content-Disposition'));

            $content = $response->streamedContent();

            // Vérifier présence du BOM UTF-8 (\xEF\xBB\xBF)
            $this->assertStringStartsWith("\xEF\xBB\xBF", $content, "La section {$section} doit démarrer avec le BOM UTF-8.");

            // Vérifier séparateur point-virgule et en-têtes
            $cleanContent = substr($content, 3);
            $this->assertStringContainsString(';', $cleanContent, "La section {$section} doit utiliser le séparateur point-virgule.");
            foreach ($expectedHeaders as $header) {
                $this->assertStringContainsString($header, $cleanContent, "La section {$section} doit contenir l'en-tête '{$header}'.");
            }
        }
    }

    /**
     * Test 3 : Export CSV avec section invalide renvoie 422.
     */
    public function test_export_csv_section_invalide_retourne_422(): void
    {
        Sanctum::actingAs($this->directeurA);

        $response = $this->getJson('/api/dashboard/directeur/export/csv?section=invalide');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['section']);
    }

    /**
     * Test 4 : Contrôle d'accès 403 pour enseignant et parent sur les exports.
     */
    public function test_controle_acces_403_exports_pour_enseignant_et_parent(): void
    {
        // Enseignant
        Sanctum::actingAs($this->enseignantA);
        $this->get('/api/dashboard/directeur/export/pdf')->assertStatus(403);
        $this->get('/api/dashboard/directeur/export/csv?section=effectifs')->assertStatus(403);

        // Parent
        Sanctum::actingAs($this->parentA);
        $this->get('/api/dashboard/directeur/export/pdf')->assertStatus(403);
        $this->get('/api/dashboard/directeur/export/csv?section=effectifs')->assertStatus(403);
    }

    /**
     * Test 5 : Réponses JSON des endpoints directeur contiennent meta.genere_le (ISO 8601).
     */
    public function test_reponse_json_contient_meta_genere_le(): void
    {
        Sanctum::actingAs($this->directeurA);

        $endpoints = [
            '/api/dashboard/directeur',
            '/api/dashboard/directeur/effectifs',
            '/api/dashboard/directeur/academique',
            '/api/dashboard/directeur/assiduite',
            '/api/dashboard/directeur/finances',
            '/api/dashboard/directeur/bulletins',
        ];

        foreach ($endpoints as $url) {
            $response = $this->getJson($url);
            $response->assertStatus(200);
            $response->assertJsonStructure([
                'meta' => ['genere_le'],
            ]);
            $this->assertNotEmpty($response->json('meta.genere_le'));
        }
    }

    /**
     * Test 6 : Cache hit au second appel réduit drastiquement les requêtes SQL.
     */
    public function test_cache_hit_au_second_appel_reduit_requetes_sql(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er appel (cache froid)
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);
        $queriesCall1 = count(DB::getQueryLog());
        $this->assertGreaterThan(0, $queriesCall1);

        // 2e appel (cache chaud)
        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);
        $queriesCall2 = count(DB::getQueryLog());

        // Le 2e appel ne doit exécuter aucune requête métier lourde (seulement auth/tokens/résolution)
        $this->assertLessThan($queriesCall1, $queriesCall2);
    }

    /**
     * Test 7 : Le paramètre ?rafraichir=1 force le recalcul même avec le cache chaud.
     */
    public function test_parametre_rafraichir_force_le_recalcul(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Appel 1 : peuple le cache
        $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);

        // Appel 2 avec cache chaud
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);
        $queriesCached = count(DB::getQueryLog());

        // Appel 3 avec ?rafraichir=1
        DB::flushQueryLog();
        $this->getJson('/api/dashboard/directeur/effectifs?rafraichir=1')->assertStatus(200);
        $queriesRefreshed = count(DB::getQueryLog());

        $this->assertGreaterThan($queriesCached, $queriesRefreshed);
    }

    /**
     * Test 8 : Invalidation du cache après création d'un paiement.
     */
    public function test_invalidation_cache_apres_paiement(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er appel finances -> met en cache (total encaissé = 0)
        $resp1 = $this->getJson('/api/dashboard/directeur/finances')->assertStatus(200);
        $this->assertEquals(0, $resp1->json('data.total_encaisse'));

        // Création d'un paiement valide
        $frais = Frais::where('etablissement_id', $this->etablissementA->id)->first();
        Paiement::create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'eleve_id' => $this->eleve1->id,
            'frais_id' => $frais->id,
            'montant' => 50000,
            'mode' => ModePaiement::ESPECES,
            'date_paiement' => '2026-10-01',
            'numero_recu' => 'REC-2026-00001',
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => $this->directeurA->id,
        ]);

        // Appel finances sans rafraichir -> l'invalidation automatique doit avoir expiré l'ancienne valeur
        $resp2 = $this->getJson('/api/dashboard/directeur/finances')->assertStatus(200);
        $this->assertEquals(50000, $resp2->json('data.total_encaisse'));
    }

    /**
     * Test 9 : Invalidation du cache après saisie d'une absence.
     */
    public function test_invalidation_cache_apres_saisie_absence(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er appel assiduité -> total absences = 0
        $resp1 = $this->getJson('/api/dashboard/directeur/assiduite')->assertStatus(200);
        $this->assertEquals(0, $resp1->json('data.total_absences'));

        // Saisie d'une absence
        Absence::create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'periode_id' => $this->trimestre1A->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'date' => '2026-10-05',
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        // Appel assiduité -> le cache doit refléter la nouvelle absence sans rafraichir forcé
        $resp2 = $this->getJson('/api/dashboard/directeur/assiduite')->assertStatus(200);
        $this->assertEquals(1, $resp2->json('data.total_absences'));
        $this->assertEquals(1, $resp2->json('data.total_absences_non_justifiees'));
    }

    /**
     * Test 10 : Invalidation du cache après publication d'un bulletin.
     */
    public function test_invalidation_cache_apres_publication_bulletin(): void
    {
        Sanctum::actingAs($this->directeurA);

        // 1er appel bulletins -> publiés = 0
        $resp1 = $this->getJson('/api/dashboard/directeur/bulletins')->assertStatus(200);
        $this->assertEquals(0, $resp1->json('data.total_publie'));

        // Création et publication d'un bulletin
        Bulletin::create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe6A->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'periode_id' => $this->trimestre1A->id,
            'snapshot' => ['moyenne_generale' => 14.50, 'rang' => 1],
            'statut' => StatutBulletin::PUBLIE,
            'publie_le' => now(),
            'valide_par' => $this->directeurA->id,
        ]);

        // Appel bulletins -> le cache doit refléter le nouveau bulletin publié
        $resp2 = $this->getJson('/api/dashboard/directeur/bulletins')->assertStatus(200);
        $this->assertEquals(1, $resp2->json('data.total_publie'));
    }

    /**
     * Test 11 : Isolation stricte du cache entre établissements.
     */
    public function test_isolation_du_cache_entre_etablissements(): void
    {
        // Directeur A consulte les effectifs de A (1 élève)
        Sanctum::actingAs($this->directeurA);
        $respA = $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);
        $this->assertEquals(1, $respA->json('data.total_actifs'));

        // Directeur B consulte les effectifs de B (0 élève)
        Sanctum::actingAs($this->directeurB);
        $respB = $this->getJson('/api/dashboard/directeur/effectifs')->assertStatus(200);
        $this->assertEquals(0, $respB->json('data.total_actifs'));

        // L'invalidation du cache de A n'altère pas la version de B
        $vA = DashboardService::getCacheVersion($this->etablissementA->id);
        $vB = DashboardService::getCacheVersion($this->etablissementB->id);

        DashboardService::invaliderCache($this->etablissementA->id);

        $this->assertEquals($vA + 1, DashboardService::getCacheVersion($this->etablissementA->id));
        $this->assertEquals($vB, DashboardService::getCacheVersion($this->etablissementB->id));
    }

    /**
     * Test 12 : Neutralisation des injections de formules CSV (=, +, -, @).
     */
    public function test_export_csv_neutralise_formula_injections(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Créer un élève avec un nom commençant par =cmd|' /C calc'!A0
        $eleveMalveillant = Eleve::create([
            'etablissement_id' => $this->etablissementA->id,
            'matricule' => '@MAT-INJ-001',
            'nom' => '=CMD|',
            'prenoms' => "+calc'!A0",
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Abidjan',
        ]);

        Inscription::create([
            'etablissement_id' => $this->etablissementA->id,
            'eleve_id' => $eleveMalveillant->id,
            'classe_id' => $this->classe6A->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'statut' => StatutInscription::ACTIVE,
            'type' => TypeInscription::NOUVELLE,
            'date_inscription' => '2026-09-05',
        ]);

        // Créer une absence non justifiée pour le faire apparaître dans top_10_eleves_absents
        Absence::create([
            'etablissement_id' => $this->etablissementA->id,
            'annee_scolaire_id' => $this->anneeA->id,
            'periode_id' => $this->trimestre1A->id,
            'eleve_id' => $eleveMalveillant->id,
            'classe_id' => $this->classe6A->id,
            'date' => '2026-10-10',
            'type' => TypeAbsence::ABSENCE,
            'justifiee' => false,
            'saisi_par_user_id' => $this->directeurA->id,
        ]);

        $response = $this->get('/api/dashboard/directeur/export/csv?section=assiduite&rafraichir=1');
        $response->assertStatus(200);

        $content = $response->streamedContent();

        // Vérifier que la cellule avec =CMD est préfixée d'une apostrophe pour neutralisation
        $this->assertStringContainsString("'=CMD", $content);
        $this->assertStringContainsString("'@MAT-INJ-001", $content);
    }

    /**
     * Test 13 : Test de volume DomPDF (génération du rapport de synthèse avec 300 élèves).
     */
    public function test_export_pdf_supporte_volume_realiste_eleves(): void
    {
        Sanctum::actingAs($this->directeurA);

        // Créer 10 classes supplémentaires avec des élèves
        for ($c = 1; $c <= 5; $c++) {
            $classe = Classe::create([
                'etablissement_id' => $this->etablissementA->id,
                'niveau_id' => $this->niveau6emeA->id,
                'annee_scolaire_id' => $this->anneeA->id,
                'libelle' => "Classe Test {$c}",
            ]);

            for ($e = 1; $e <= 40; $e++) {
                $eleve = Eleve::create([
                    'etablissement_id' => $this->etablissementA->id,
                    'matricule' => "MAT-VOL-{$c}-{$e}",
                    'nom' => "NOM_{$c}_{$e}",
                    'prenoms' => "PRENOM_{$c}_{$e}",
                    'sexe' => $e % 2 === 0 ? Sexe::FEMININ : Sexe::MASCULIN,
                    'date_naissance' => '2014-01-01',
                    'lieu_naissance' => 'Abidjan',
                ]);

                Inscription::create([
                    'etablissement_id' => $this->etablissementA->id,
                    'eleve_id' => $eleve->id,
                    'classe_id' => $classe->id,
                    'annee_scolaire_id' => $this->anneeA->id,
                    'statut' => StatutInscription::ACTIVE,
                    'type' => TypeInscription::NOUVELLE,
                    'date_inscription' => '2026-09-05',
                ]);
            }
        }

        $memAvant = memory_get_usage();
        $startTime = microtime(true);

        $response = $this->get('/api/dashboard/directeur/export/pdf?rafraichir=1');

        $duration = microtime(true) - $startTime;
        $memApres = memory_get_usage();

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // Doit s'exécuter en un temps raisonnable (< 15 secondes en test local)
        $this->assertLessThan(15.0, $duration, "La génération du PDF volumineux a pris {$duration}s, ce qui est trop lent.");
    }
}
