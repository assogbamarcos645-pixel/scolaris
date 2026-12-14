<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEvaluation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Periode;
use App\Models\User;
use App\Services\GrilleCoefficientsBeninService;
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GrilleCoefficientsBeninTest extends TestCase
{
    use RefreshDatabase;

    public function test_grille_officielle_benin_2024_est_conforme_a_larrete_mestfp(): void
    {
        $service = app(GrilleCoefficientsBeninService::class);
        $grille = $service->grilleOfficielle();

        $this->assertGreaterThanOrEqual(50, count($service->catalogueMatieres()));
        $this->assertArrayHasKey('ECM', $service->catalogueMatieres());
        $this->assertArrayHasKey('LANG-NAT', $service->catalogueMatieres());
        $this->assertArrayHasKey('AGRO', $service->catalogueMatieres());
        $this->assertArrayHasKey('HOT-REST', $service->catalogueMatieres());

        // 6ème et 5ème : toutes les disciplines ont coefficient 1
        foreach (['6ème', '5ème'] as $niv) {
            foreach ($grille[$niv][''] as $coeff) {
                $this->assertSame(1, $coeff);
            }
        }

        // 4ème et 3ème : Total = 18 avec Français scindé (Lecture 2 + Communication écrite 2)
        foreach (['4ème', '3ème'] as $niv) {
            $g = $grille[$niv][''];
            $this->assertSame(18, array_sum($g));
            $this->assertSame(3, $g['MATH']);
            $this->assertSame(2, $g['PCT']);
            $this->assertSame(2, $g['SVT']);
            $this->assertSame(2, $g['FR-LEC']);
            $this->assertSame(2, $g['FR-CE']);
            $this->assertSame(2, $g['ANG']);
            $this->assertSame(2, $g['LV2-EA']);
            $this->assertSame(2, $g['HG']);
            $this->assertSame(1, $g['EPS']);
        }

        // 2nde, 1ère, Terminale : points clés officiels ESG + Lycées Techniques (14 séries)
        $this->assertCount(14, GrilleCoefficientsBeninService::SERIES_SECOND_CYCLE);
        foreach (['2nde', '1ère', 'Terminale'] as $niv) {
            foreach (GrilleCoefficientsBeninService::SERIES_SECOND_CYCLE as $serie) {
                $this->assertArrayHasKey($serie, $grille[$niv], "Série {$serie} manquante en {$niv}");
                $this->assertNotEmpty($grille[$niv][$serie]);
            }
        }
        $this->assertSame(3, $grille['2nde']['C']['MATH']);
        $this->assertSame(2, $grille['2nde']['B']['ECO']);
        $this->assertSame(6, $grille['1ère']['C']['MATH']);
        $this->assertSame(5, $grille['1ère']['C']['PCT']);
        $this->assertSame(5, $grille['1ère']['D']['SVT']);
        $this->assertSame(5, $grille['Terminale']['A1']['FR']);
        $this->assertSame(4, $grille['Terminale']['B']['ECO']);
        $this->assertSame(6, $grille['Terminale']['C']['MATH']);
        $this->assertSame(5, $grille['Terminale']['D']['SVT']);
        $this->assertSame(5, $grille['Terminale']['E']['MATH']);
        $this->assertSame(5, $grille['Terminale']['F3']['ELEC-T']);
        $this->assertSame(6, $grille['Terminale']['G2']['COMPTA']);
        $this->assertSame(6, $grille['Terminale']['G3']['TECH-COM']);
    }

    public function test_moyenne_generale_utilise_niveau_plus_serie_plus_matiere(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Lycée Béhanzin',
            'type' => 'lycee',
            'code' => 'LYC-BEH-2024',
            'actif' => true,
            'conduite_incluse' => false,
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);

        Sanctum::actingAs($directeur);

        // Application via API
        $this->postJson('/api/referentiel/coefficients-benin/appliquer')
            ->assertOk()
            ->assertJsonPath('data.niveaux_count', 7)
            ->assertJsonPath('data.series_count', 14);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-06-30',
            'regime' => 'semestriel',
            'est_courante' => true,
        ]);
        $periode = Periode::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'numero' => 1,
            'libelle' => 'Semestre 1',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-01-31',
            'coefficient' => 1,
        ]);

        $niveauTle = Niveau::withoutGlobalScopes()
            ->where('etablissement_id', $etab->id)
            ->where('libelle', 'Terminale')
            ->firstOrFail();

        $classeTleC = Classe::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveauTle->id,
            'serie' => 'C',
            'libelle' => 'Terminale C1',
        ]);
        $classeTleD = Classe::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveauTle->id,
            'serie' => 'D',
            'libelle' => 'Terminale D1',
        ]);

        $math = Matiere::withoutGlobalScopes()->where('etablissement_id', $etab->id)->where('code', 'MATH')->firstOrFail();
        $svt = Matiere::withoutGlobalScopes()->where('etablissement_id', $etab->id)->where('code', 'SVT')->firstOrFail();

        $profUser = User::factory()->create(['etablissement_id' => $etab->id, 'role' => Role::ENSEIGNANT]);
        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $profUser->id,
            'nom' => 'HOUNGBEDJI',
            'prenoms' => 'Sèna',
            'sexe' => 'M',
            'telephone' => '+229 01 97 11 22 33',
        ]);

        $eleveC = Eleve::create([
            'etablissement_id' => $etab->id, 'matricule' => '2026-90001',
            'nom' => 'ELEVE', 'prenoms' => 'SerieC', 'sexe' => 'M',
            'date_naissance' => '2009-01-10', 'lieu_naissance' => 'Porto-Novo',
        ]);
        $eleveD = Eleve::create([
            'etablissement_id' => $etab->id, 'matricule' => '2026-90002',
            'nom' => 'ELEVE', 'prenoms' => 'SerieD', 'sexe' => 'F',
            'date_naissance' => '2009-02-10', 'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::create([
            'etablissement_id' => $etab->id, 'eleve_id' => $eleveC->id,
            'classe_id' => $classeTleC->id, 'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle', 'statut' => StatutInscription::ACTIVE, 'date_inscription' => '2026-09-20',
        ]);
        Inscription::create([
            'etablissement_id' => $etab->id, 'eleve_id' => $eleveD->id,
            'classe_id' => $classeTleD->id, 'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle', 'statut' => StatutInscription::ACTIVE, 'date_inscription' => '2026-09-20',
        ]);

        // Mêmes notes pour les deux élèves : 16/20 en Maths, 10/20 en SVT
        foreach ([[$classeTleC, $eleveC], [$classeTleD, $eleveD]] as [$cl, $el]) {
            $evalMath = Evaluation::create([
                'etablissement_id' => $etab->id, 'annee_scolaire_id' => $annee->id,
                'periode_id' => $periode->id, 'classe_id' => $cl->id, 'matiere_id' => $math->id,
                'enseignant_id' => $enseignant->id, 'type' => TypeEvaluation::DEVOIR,
                'date_evaluation' => '2026-10-15', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE,
            ]);
            Note::create([
                'etablissement_id' => $etab->id, 'evaluation_id' => $evalMath->id,
                'eleve_id' => $el->id, 'valeur' => 16, 'absent' => false, 'saisi_par' => $profUser->id,
            ]);

            $evalSvt = Evaluation::create([
                'etablissement_id' => $etab->id, 'annee_scolaire_id' => $annee->id,
                'periode_id' => $periode->id, 'classe_id' => $cl->id, 'matiere_id' => $svt->id,
                'enseignant_id' => $enseignant->id, 'type' => TypeEvaluation::DEVOIR,
                'date_evaluation' => '2026-10-20', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE,
            ]);
            Note::create([
                'etablissement_id' => $etab->id, 'evaluation_id' => $evalSvt->id,
                'eleve_id' => $el->id, 'valeur' => 10, 'absent' => false, 'saisi_par' => $profUser->id,
            ]);
        }

        $moyenneService = app(MoyenneService::class);

        // En Terminale C : Maths coeff 6, SVT coeff 2 => (16*6 + 10*2) / (6+2) = 116 / 8 = 14.50
        $this->assertSame(14.5, $moyenneService->moyenneGenerale($eleveC, $periode, $classeTleC));

        // En Terminale D : Maths coeff 4, SVT coeff 5 => (16*4 + 10*5) / (4+5) = 114 / 9 = 12.67
        $this->assertSame(12.67, $moyenneService->moyenneGenerale($eleveD, $periode, $classeTleD));
    }
}
