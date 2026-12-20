<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerformanceBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etab;
    private User $directeur;
    private User $admin;
    private Eleve $sampleEleve;
    private Classe $sampleClasse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etab = Etablissement::create([
            'nom' => 'Collège Benchmark Scolaris',
            'code' => 'BENCH-01',
            'type' => TypeEtablissement::CPEG,
            'ville' => 'Cotonou',
            'actif' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin Bench',
            'email' => 'admin.bench@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'actif' => true,
        ]);

        $this->directeur = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Directeur Bench',
            'email' => 'dir.bench@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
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

        $p1 = Periode::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'numero' => 1,
            'libelle' => '1er Semestre',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-01-31',
        ]);

        $niveauxLabels = ['6ème', '5ème', '4ème', '3ème', '2nde C', 'Terminale D'];
        $classes = [];
        foreach ($niveauxLabels as $idx => $lbl) {
            $niv = Niveau::create([
                'etablissement_id' => $this->etab->id,
                'libelle' => $lbl,
                'ordre' => $idx + 1,
            ]);
            $classes[] = Classe::create([
                'etablissement_id' => $this->etab->id,
                'annee_scolaire_id' => $annee->id,
                'niveau_id' => $niv->id,
                'libelle' => $lbl . ' A',
            ]);
        }
        $this->sampleClasse = $classes[3]; // 3ème A

        $matieres = [];
        foreach (['Mathématiques', 'Français', 'PCT', 'SVT', 'Anglais', 'Histoire-Géo'] as $idx => $mLib) {
            $matieres[] = Matiere::create([
                'etablissement_id' => $this->etab->id,
                'libelle' => $mLib,
                'code' => 'M' . ($idx + 1),
            ]);
        }

        $ensUser = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Prof Bench',
            'email' => 'prof.bench@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::ENSEIGNANT,
            'actif' => true,
        ]);

        $enseignant = Enseignant::create([
            'etablissement_id' => $this->etab->id,
            'user_id' => $ensUser->id,
            'matricule' => 'ENS-BENCH-01',
            'nom' => 'AGBO',
            'prenoms' => 'Luc',
            'sexe' => 'M',
        ]);

        // 120 élèves répartis dans 6 classes (20/classe), bulletins, absences, créneaux EDT
        $now = now();
        $eleves = [];
        for ($i = 1; $i <= 120; $i++) {
            $classe = $classes[($i - 1) % count($classes)];
            $eleve = Eleve::create([
                'etablissement_id' => $this->etab->id,
                'matricule' => sprintf('BENCH-%04d', $i),
                'nom' => 'ELEVE' . $i,
                'prenoms' => 'Prenom' . $i,
                'sexe' => $i % 2 === 0 ? 'F' : 'M',
                'date_naissance' => '2011-05-10',
                'lieu_naissance' => 'Cotonou',
            ]);
            $eleves[] = ['eleve' => $eleve, 'classe' => $classe];
            if ($i === 1) {
                $this->sampleEleve = $eleve;
            }
        }

        $inscriptionsRows = [];
        $bulletinsRows = [];
        $absencesRows = [];
        foreach ($eleves as $idx => $pair) {
            $el = $pair['eleve'];
            $cl = $pair['classe'];
            $inscriptionsRows[] = [
                'etablissement_id' => $this->etab->id,
                'eleve_id' => $el->id,
                'classe_id' => $cl->id,
                'annee_scolaire_id' => $annee->id,
                'type' => 'nouvelle',
                'statut' => StatutInscription::ACTIVE->value,
                'date_inscription' => '2025-09-16',
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $moy = 7.0 + (($idx % 12) * 1.0);
            $bulletinsRows[] = [
                'etablissement_id' => $this->etab->id,
                'annee_scolaire_id' => $annee->id,
                'eleve_id' => $el->id,
                'classe_id' => $cl->id,
                'periode_id' => $p1->id,
                'snapshot' => json_encode([
                    'moyenne_generale' => $moy,
                    'rang' => ($idx % 20) + 1,
                    'effectif_classe' => 20,
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($idx < 40) {
                $absencesRows[] = [
                    'etablissement_id' => $this->etab->id,
                    'eleve_id' => $el->id,
                    'classe_id' => $cl->id,
                    'periode_id' => $p1->id,
                    'saisi_par_user_id' => $this->directeur->id,
                    'date' => now()->subDays($idx % 15)->toDateString(),
                    'type' => 'absence',
                    'justifiee' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('inscriptions')->insert($inscriptionsRows);
        DB::table('bulletins')->insert($bulletinsRows);
        DB::table('absences')->insert($absencesRows);

        // 36 créneaux d'emploi du temps (6 par classe)
        $creneauxRows = [];
        foreach ($classes as $cl) {
            foreach ($matieres as $j => $mat) {
                $creneauxRows[] = [
                    'etablissement_id' => $this->etab->id,
                    'annee_scolaire_id' => $annee->id,
                    'classe_id' => $cl->id,
                    'matiere_id' => $mat->id,
                    'enseignant_id' => $enseignant->id,
                    'jour_semaine' => ($j % 6) + 1,
                    'heure_debut' => '08:00',
                    'heure_fin' => '10:00',
                    'salle' => 'S' . $cl->id,
                    'type_seance' => 'regulier',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('creneaux_emploi_du_temps')->insert($creneauxRows);

        // Évaluation + notes pour l'orientation
        $eval = Evaluation::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'classe_id' => $classes[0]->id,
            'matiere_id' => $matieres[0]->id,
            'periode_id' => $p1->id,
            'enseignant_id' => $enseignant->id,
            'type' => 'devoir',
            'titre' => 'Devoir 1 Maths',
            'date_evaluation' => '2025-11-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        DB::table('notes')->insert([
            'evaluation_id' => $eval->id,
            'eleve_id' => $this->sampleEleve->id,
            'valeur' => 15.5,
            'absent' => false,
            'saisi_par' => $this->directeur->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_benchmark_complet_de_toutes_les_fonctionnalites(): void
    {
        Sanctum::actingAs($this->directeur);

        $endpoints = [
            ['label' => 'Dashboard Directeur', 'method' => 'GET', 'uri' => '/api/dashboard/directeur', 'max_ms' => 1500, 'max_queries' => 55],
            ['label' => 'Liste Élèves (paginée)', 'method' => 'GET', 'uri' => '/api/eleves', 'max_ms' => 500, 'max_queries' => 15],
            ['label' => 'Tableau Général EDT (toutes classes)', 'method' => 'GET', 'uri' => '/api/emploi-du-temps', 'max_ms' => 500, 'max_queries' => 15],
            ['label' => 'Cahier de texte', 'method' => 'GET', 'uri' => '/api/cahier-texte', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Ressources PDF', 'method' => 'GET', 'uri' => '/api/ressources', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Alertes décrochage (120 élèves)', 'method' => 'GET', 'uri' => '/api/pedagogie/alertes-decrochage', 'max_ms' => 600, 'max_queries' => 15],
            ['label' => 'Progression élève', 'method' => 'GET', 'uri' => "/api/eleves/{$this->sampleEleve->id}/progression", 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Orientation scolaire', 'method' => 'GET', 'uri' => "/api/eleves/{$this->sampleEleve->id}/orientation", 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Livret Scolaire PDF', 'method' => 'GET', 'uri' => "/api/eleves/{$this->sampleEleve->id}/livret-scolaire/pdf", 'max_ms' => 1800, 'max_queries' => 15],
            ['label' => 'QCM en ligne', 'method' => 'GET', 'uri' => '/api/qcms', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Stats BEPC / BAC', 'method' => 'GET', 'uri' => '/api/examens/statistiques-officielles', 'max_ms' => 800, 'max_queries' => 45],
            ['label' => 'Rapport Inspection PDF', 'method' => 'GET', 'uri' => '/api/examens/rapport-inspection/pdf', 'max_ms' => 2000, 'max_queries' => 45],
            ['label' => 'Finances Impayés', 'method' => 'GET', 'uri' => '/api/finances/impayes', 'max_ms' => 800, 'max_queries' => 30],
            ['label' => 'Prévisions trésorerie', 'method' => 'GET', 'uri' => '/api/finances/previsions-tresorerie', 'max_ms' => 400, 'max_queries' => 15],
            ['label' => 'Journal d\'audit', 'method' => 'GET', 'uri' => '/api/audit', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Messagerie contacts', 'method' => 'GET', 'uri' => '/api/messagerie/contacts', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Messagerie messages', 'method' => 'GET', 'uri' => '/api/messagerie/messages', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Discipline sanctions', 'method' => 'GET', 'uri' => '/api/discipline/sanctions', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Dossiers santé & infirmerie', 'method' => 'GET', 'uri' => '/api/sante/dossiers', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Services annexes (Biblio/Cantine/Bus)', 'method' => 'GET', 'uri' => '/api/services-annexes/synthese', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Pointage QR journal', 'method' => 'GET', 'uri' => '/api/pointage/journal', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Calendrier scolaire', 'method' => 'GET', 'uri' => '/api/calendrier', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Rendez-vous', 'method' => 'GET', 'uri' => '/api/rendez-vous', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Autorisations de sortie', 'method' => 'GET', 'uri' => '/api/autorisations-sortie', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Inventaire matériel', 'method' => 'GET', 'uri' => '/api/materiels', 'max_ms' => 400, 'max_queries' => 10],
            ['label' => 'Export complet JSON', 'method' => 'GET', 'uri' => '/api/exports/complet', 'max_ms' => 800, 'max_queries' => 25],
            ['label' => 'Recherche globale Ctrl+K', 'method' => 'GET', 'uri' => '/api/recherche-globale?q=ELEVE1', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Onboarding statut', 'method' => 'GET', 'uri' => '/api/onboarding/statut', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Mon abonnement SaaS', 'method' => 'GET', 'uri' => '/api/saas/mon-abonnement', 'max_ms' => 400, 'max_queries' => 12],
            ['label' => 'Vitrine publique école', 'method' => 'GET', 'uri' => '/api/public/etablissements/BENCH-01/vitrine', 'max_ms' => 400, 'max_queries' => 12],
        ];

        $report = [];
        $violations = [];
        foreach ($endpoints as $ep) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $t0 = microtime(true);

            $response = $this->get($ep['uri']);

            $elapsedMs = round((microtime(true) - $t0) * 1000, 2);
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            $status = $response->getStatusCode();
            $report[] = [
                'feature' => $ep['label'],
                'uri' => $ep['uri'],
                'status' => $status,
                'ms' => $elapsedMs,
                'sql_queries' => $queries,
                'budget_ms' => $ep['max_ms'],
                'budget_sql' => $ep['max_queries'],
                'ok' => $status === 200 && $elapsedMs <= $ep['max_ms'] && $queries <= $ep['max_queries'],
            ];

            if ($status !== 200) {
                $violations[] = "{$ep['label']} HTTP {$status}";
            }
            if ($elapsedMs > $ep['max_ms']) {
                $violations[] = "{$ep['label']} lent: {$elapsedMs}ms > {$ep['max_ms']}ms";
            }
            if ($queries > $ep['max_queries']) {
                $violations[] = "{$ep['label']} SQL N+1: {$queries} > {$ep['max_queries']}";
            }
        }

        // Sauvegarde du rapport JSON dans storage/logs pour analyse détaillée
        file_put_contents(
            storage_path('logs/perf_benchmark.json'),
            json_encode([
                'generated_at' => now()->toIso8601String(),
                'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'results' => $report,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $this->assertEmpty($violations, "Goulots détectés :\n- " . implode("\n- ", $violations));
        $this->assertCount(count($endpoints), $report);
    }
}
