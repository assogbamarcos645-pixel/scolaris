<?php

namespace Tests\Feature;

use App\Enums\LienParente;
use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeFrais;
use App\Enums\TypeInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Echeance;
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
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\Remise;
use App\Models\User;
use App\Services\BulletinService;
use App\Services\FinanceService;
use App\Services\MatriculeGenerator;
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecetteReglesMetierTest extends TestCase
{
    use RefreshDatabase;

    private MoyenneService $moyenneService;
    private BulletinService $bulletinService;
    private FinanceService $financeService;
    private MatriculeGenerator $matriculeGenerator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moyenneService = app(MoyenneService::class);
        $this->bulletinService = app(BulletinService::class);
        $this->financeService = app(FinanceService::class);
        $this->matriculeGenerator = app(MatriculeGenerator::class);
    }

    private function creerEnvironnementBase(string $code = 'RECETTE-LYCEE', RegimePeriode $regime = RegimePeriode::TRIMESTRIEL): array
    {
        $etablissement = Etablissement::create([
            'nom' => "Etablissement {$code}",
            'type' => TypeEtablissement::LYCEE,
            'code' => $code,
            'conduite_incluse' => false,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-06-30',
            'est_courante' => true,
            'regime' => $regime->value,
        ]);

        $annee->genererPeriodesParDefaut();

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $userEnseignant = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'user_id' => $userEnseignant->id,
            'nom' => 'KONE',
            'prenoms' => 'Mamadou',
            'sexe' => Sexe::MASCULIN->value,
            'specialite' => 'Mathematiques',
            'telephone' => '+229 01 05 00 00 01',
            'actif' => true,
        ]);

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'Seconde C',
            'ordre' => 1,
        ]);

        $classe = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '2nde C1',
        ]);

        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Jean',
            'sexe' => Sexe::MASCULIN->value,
            'date_naissance' => '2010-05-10',
            'lieu_naissance' => 'Abomey-Calavi',
        ]);

        $inscription = Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => TypeInscription::NOUVELLE->value,
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-02',
        ]);

        return compact('etablissement', 'annee', 'directeur', 'enseignant', 'userEnseignant', 'niveau', 'classe', 'eleve', 'inscription');
    }

    public function test_moyenne_matiere_calcul_chiffre(): void
    {
        $env = $this->creerEnvironnementBase('MOY-MAT');
        $periode = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $env['annee']->id)->where('numero', 1)->firstOrFail();

        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $env['niveau']->matieres()->sync([$maths->id => ['coefficient' => 4]]);

        // 2 interrogations : 14/20 et 16/20 => moyenne interrogations = 15.00
        $i1 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'titre' => 'Interro 1',
            'date_evaluation' => '2026-09-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $i1->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 14.0, 'saisi_par' => $env['userEnseignant']->id]);

        $i2 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::INTERROGATION->value,
            'titre' => 'Interro 2',
            'date_evaluation' => '2026-09-22',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $i2->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 16.0, 'saisi_par' => $env['userEnseignant']->id]);

        // Devoir 1 : 12/20
        $d1 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 1',
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $d1->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 12.0, 'saisi_par' => $env['userEnseignant']->id]);

        // Devoir 2 : 18/20
        $d2 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 2',
            'date_evaluation' => '2026-11-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $d2->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 18.0, 'saisi_par' => $env['userEnseignant']->id]);

        $moyInterros = $this->moyenneService->moyenneInterrogations($env['eleve'], $env['classe'], $maths, $periode);
        $this->assertEquals(15.00, $moyInterros);

        // Moyenne matiere = (moy interros (15) + devoir 1 (12) + devoir 2 (18)) / 3 = 45 / 3 = 15.00
        $moyMatiere = $this->moyenneService->moyenneMatiere($env['eleve'], $env['classe'], $maths, $periode);
        $this->assertEquals(15.00, $moyMatiere);
    }

    public function test_moyenne_generale_ponderee_par_coefficients(): void
    {
        $env = $this->creerEnvironnementBase('MOY-GEN');
        $periode = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $env['annee']->id)->where('numero', 1)->firstOrFail();

        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $francais = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => 'Francais',
            'code' => 'FRAN',
        ]);

        // Coeff Maths = 3, Coeff Francais = 2
        $env['niveau']->matieres()->sync([
            $maths->id => ['coefficient' => 3],
            $francais->id => ['coefficient' => 2],
        ]);

        // Maths : Devoir 15/20 => Moyenne Maths = 15.00 (Points = 15 * 3 = 45)
        $evalMath = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir Maths',
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $evalMath->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 15.0, 'saisi_par' => $env['userEnseignant']->id]);

        // Francais : Devoir 10/20 => Moyenne Francais = 10.00 (Points = 10 * 2 = 20)
        $evalFr = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $francais->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir Francais',
            'date_evaluation' => '2026-10-11',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $evalFr->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 10.0, 'saisi_par' => $env['userEnseignant']->id]);

        // Somme points = 45 + 20 = 65, Somme coeff = 3 + 2 = 5 => Moyenne generale = 65 / 5 = 13.00
        $moyGenerale = $this->moyenneService->moyenneGenerale($env['eleve'], $periode, $env['classe']);
        $this->assertEquals(13.00, $moyGenerale);
    }

    public function test_moyenne_annuelle_semestrielle_et_trimestrielle(): void
    {
        // 1. Test Trimestriel : (T1 + T2 + T3) / 3
        $envTrim = $this->creerEnvironnementBase('ANN-TRIM', RegimePeriode::TRIMESTRIEL);
        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $envTrim['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $envTrim['niveau']->matieres()->sync([$maths->id => ['coefficient' => 1]]);

        $t1 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $envTrim['annee']->id)->where('numero', 1)->firstOrFail();
        $t2 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $envTrim['annee']->id)->where('numero', 2)->firstOrFail();
        $t3 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $envTrim['annee']->id)->where('numero', 3)->firstOrFail();

        // T1 = 11.00
        $e1 = Evaluation::withoutGlobalScopes()->create(['etablissement_id' => $envTrim['etablissement']->id, 'annee_scolaire_id' => $envTrim['annee']->id, 'periode_id' => $t1->id, 'classe_id' => $envTrim['classe']->id, 'matiere_id' => $maths->id, 'enseignant_id' => $envTrim['enseignant']->id, 'type' => TypeEvaluation::DEVOIR->value, 'date_evaluation' => '2026-10-01', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE->value]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $e1->id, 'eleve_id' => $envTrim['eleve']->id, 'valeur' => 11.0, 'saisi_par' => $envTrim['userEnseignant']->id]);

        // T2 = 14.00
        $e2 = Evaluation::withoutGlobalScopes()->create(['etablissement_id' => $envTrim['etablissement']->id, 'annee_scolaire_id' => $envTrim['annee']->id, 'periode_id' => $t2->id, 'classe_id' => $envTrim['classe']->id, 'matiere_id' => $maths->id, 'enseignant_id' => $envTrim['enseignant']->id, 'type' => TypeEvaluation::DEVOIR->value, 'date_evaluation' => '2027-02-01', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE->value]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $e2->id, 'eleve_id' => $envTrim['eleve']->id, 'valeur' => 14.0, 'saisi_par' => $envTrim['userEnseignant']->id]);

        // T3 = 17.00
        $e3 = Evaluation::withoutGlobalScopes()->create(['etablissement_id' => $envTrim['etablissement']->id, 'annee_scolaire_id' => $envTrim['annee']->id, 'periode_id' => $t3->id, 'classe_id' => $envTrim['classe']->id, 'matiere_id' => $maths->id, 'enseignant_id' => $envTrim['enseignant']->id, 'type' => TypeEvaluation::DEVOIR->value, 'date_evaluation' => '2027-05-01', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE->value]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $e3->id, 'eleve_id' => $envTrim['eleve']->id, 'valeur' => 17.0, 'saisi_par' => $envTrim['userEnseignant']->id]);

        // Moyenne annuelle trimestrielle = (11 + 14 + 17) / 3 = 42 / 3 = 14.00
        $annuelleTrim = $this->moyenneService->moyenneAnnuelle($envTrim['eleve'], $envTrim['annee']);
        $this->assertEquals(14.00, $annuelleTrim);

        // 2. Test Semestriel : (S1 + 2*S2) / 3
        $envSem = $this->creerEnvironnementBase('ANN-SEM', RegimePeriode::SEMESTRIEL);
        $mathsSem = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $envSem['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $envSem['niveau']->matieres()->sync([$mathsSem->id => ['coefficient' => 1]]);

        $s1 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $envSem['annee']->id)->where('numero', 1)->firstOrFail();
        $s2 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $envSem['annee']->id)->where('numero', 2)->firstOrFail();

        // S1 = 12.00
        $es1 = Evaluation::withoutGlobalScopes()->create(['etablissement_id' => $envSem['etablissement']->id, 'annee_scolaire_id' => $envSem['annee']->id, 'periode_id' => $s1->id, 'classe_id' => $envSem['classe']->id, 'matiere_id' => $mathsSem->id, 'enseignant_id' => $envSem['enseignant']->id, 'type' => TypeEvaluation::DEVOIR->value, 'date_evaluation' => '2026-11-01', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE->value]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $es1->id, 'eleve_id' => $envSem['eleve']->id, 'valeur' => 12.0, 'saisi_par' => $envSem['userEnseignant']->id]);

        // S2 = 15.00
        $es2 = Evaluation::withoutGlobalScopes()->create(['etablissement_id' => $envSem['etablissement']->id, 'annee_scolaire_id' => $envSem['annee']->id, 'periode_id' => $s2->id, 'classe_id' => $envSem['classe']->id, 'matiere_id' => $mathsSem->id, 'enseignant_id' => $envSem['enseignant']->id, 'type' => TypeEvaluation::DEVOIR->value, 'date_evaluation' => '2027-04-01', 'bareme' => 20, 'statut' => StatutEvaluation::PUBLIEE->value]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $es2->id, 'eleve_id' => $envSem['eleve']->id, 'valeur' => 15.0, 'saisi_par' => $envSem['userEnseignant']->id]);

        // Moyenne annuelle semestrielle = (12 + 2*15) / 3 = 42 / 3 = 14.00
        $annuelleSem = $this->moyenneService->moyenneAnnuelle($envSem['eleve'], $envSem['annee']);
        $this->assertEquals(14.00, $annuelleSem);
    }

    public function test_examens_blancs_n_influencent_jamais_les_moyennes_ni_les_bulletins(): void
    {
        $env = $this->creerEnvironnementBase('EXAM-BLANC');
        $periode = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $env['annee']->id)->where('numero', 1)->firstOrFail();

        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $env['niveau']->matieres()->sync([$maths->id => ['coefficient' => 1]]);

        // Devoir officiel = 16/20
        $dev = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 1',
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $dev->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 16.0, 'saisi_par' => $env['userEnseignant']->id]);

        $moyAvant = $this->moyenneService->moyenneGenerale($env['eleve'], $periode, $env['classe']);
        $this->assertEquals(16.00, $moyAvant);

        // Ajout d'une evaluation de type examen blanc avec note de 02/20
        $examBlanc = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::EXAMEN_BLANC->value,
            'titre' => 'Examen Blanc Regional',
            'date_evaluation' => '2026-10-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        Note::withoutGlobalScopes()->create(['evaluation_id' => $examBlanc->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 2.0, 'saisi_par' => $env['userEnseignant']->id]);

        // La moyenne de l'eleve DOIT rester strictement a 16.00 (non alteree par le 02/20)
        $moyApres = $this->moyenneService->moyenneGenerale($env['eleve'], $periode, $env['classe']);
        $this->assertEquals(16.00, $moyApres);

        // Generation du bulletin officiel
        $bulletin = $this->bulletinService->generer($env['eleve'], $periode, $env['classe']);
        $this->assertEquals(16.00, $bulletin->snapshot['moyenne_generale']);
    }

    public function test_bulletin_publie_reste_fige_en_snapshot_apres_modification_de_note(): void
    {
        $env = $this->creerEnvironnementBase('BUL-SNAPSHOT');
        $periode = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $env['annee']->id)->where('numero', 1)->firstOrFail();

        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => 'Mathematiques',
            'code' => 'MATH',
        ]);
        $env['niveau']->matieres()->sync([$maths->id => ['coefficient' => 1]]);

        $dev = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $env['classe']->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $env['enseignant']->id,
            'type' => TypeEvaluation::DEVOIR->value,
            'titre' => 'Devoir 1',
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE->value,
        ]);
        $note = Note::withoutGlobalScopes()->create(['evaluation_id' => $dev->id, 'eleve_id' => $env['eleve']->id, 'valeur' => 15.0, 'saisi_par' => $env['userEnseignant']->id]);

        // Generation puis publication du bulletin
        $bulletin = $this->bulletinService->generer($env['eleve'], $periode, $env['classe']);
        $this->bulletinService->publier($bulletin);

        $this->assertTrue($bulletin->estPublie());
        $this->assertEquals(15.00, $bulletin->snapshot['moyenne_generale']);

        // Modification ulterieure de la note en base (ex: abaissee a 05.00)
        $note->update(['valeur' => 5.0]);

        // Tentative de regeneration ou relecture du bulletin publie
        $bulletinRecherche = $this->bulletinService->generer($env['eleve'], $periode, $env['classe']);

        // Le bulletin DOIT conserver son snapshot d'origine a 15.00
        $this->assertEquals(15.00, $bulletinRecherche->fresh()->snapshot['moyenne_generale']);
    }

    public function test_matricule_format_annee_sequence_unique_et_perpetuel(): void
    {
        $env = $this->creerEnvironnementBase('MAT-SEQ');

        // Attribution du matricule pour eleve 1
        $mat1 = $this->matriculeGenerator->genererPourEleve($env['eleve'], $env['annee']);
        $this->assertEquals('2026-00001', $mat1);
        $this->assertEquals('2026-00001', $env['eleve']->fresh()->matricule);

        // Deuxieme eleve
        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'nom' => 'TOURE',
            'prenoms' => 'Awa',
            'sexe' => Sexe::FEMININ->value,
            'date_naissance' => '2010-08-20',
            'lieu_naissance' => 'Bouake',
        ]);
        $mat2 = $this->matriculeGenerator->genererPourEleve($eleve2, $env['annee']);
        $this->assertEquals('2026-00002', $mat2);

        // Reinscription de l'eleve 1 l'annee suivante : le matricule doit etre STRICTEMENT preserve
        $anneeSuivante = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'libelle' => '2027-2028',
            'date_debut' => '2027-09-01',
            'date_fin' => '2028-06-30',
            'est_courante' => false,
            'regime' => RegimePeriode::TRIMESTRIEL->value,
        ]);

        $mat1Apres = $this->matriculeGenerator->genererPourEleve($env['eleve']->fresh(), $anneeSuivante);
        $this->assertEquals('2026-00001', $mat1Apres);
    }

    public function test_finances_fcfa_entiers_et_soldes_echeancier_apres_paiements_partiels_et_remises(): void
    {
        $env = $this->creerEnvironnementBase('FIN-SOLDE');

        // Frais de 150 000 FCFA avec 3 echeances de 50 000 FCFA
        $frais = Frais::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'niveau_id' => $env['niveau']->id,
            'libelle' => 'Scolarite Annuelle',
            'type' => TypeFrais::SCOLARITE->value,
            'montant' => 150000,
            'obligatoire' => true,
        ]);

        $ech1 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'frais_id' => $frais->id,
            'libelle' => 'Echeance 1 - Octobre',
            'montant' => 50000,
            'date_limite' => '2026-10-15',
            'ordre' => 1,
        ]);

        $ech2 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'frais_id' => $frais->id,
            'libelle' => 'Echeance 2 - Janvier',
            'montant' => 50000,
            'date_limite' => '2027-01-15',
            'ordre' => 2,
        ]);

        $ech3 = Echeance::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'frais_id' => $frais->id,
            'libelle' => 'Echeance 3 - Avril',
            'montant' => 50000,
            'date_limite' => '2027-04-15',
            'ordre' => 3,
        ]);

        // Remise accordee de 20 000 FCFA
        Remise::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'eleve_id' => $env['eleve']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'frais_id' => $frais->id,
            'montant' => 20000,
            'motif' => 'Bourse au merite',
            'accordee_par_user_id' => $env['directeur']->id,
        ]);

        // Paiement partiel de 40 000 FCFA
        Paiement::withoutGlobalScopes()->create([
            'etablissement_id' => $env['etablissement']->id,
            'annee_scolaire_id' => $env['annee']->id,
            'eleve_id' => $env['eleve']->id,
            'frais_id' => $frais->id,
            'numero_recu' => 'REC-2026-00001',
            'montant' => 40000,
            'mode' => 'especes',
            'date_paiement' => '2026-10-10',
            'recu_par_user_id' => $env['directeur']->id,
            'statut' => 'valide',
        ]);

        // Situation financiere de l'eleve
        $situation = $this->financeService->situationEleve($env['eleve'], $env['annee']);

        $totaux = $situation['totaux'];
        $this->assertEquals(150000, $totaux['total_du']);
        $this->assertEquals(20000, $totaux['total_remises']);
        $this->assertEquals(130000, $totaux['total_attendu']);
        $this->assertEquals(40000, $totaux['total_paye']);
        // Solde restant : 150 000 - 20 000 - 40 000 = 90 000 FCFA
        $this->assertEquals(90000, $totaux['total_solde']);
    }

    public function test_etancheite_et_isolation_multi_tenant_et_roles(): void
    {
        $envA = $this->creerEnvironnementBase('ETAB-A');
        $envB = $this->creerEnvironnementBase('ETAB-B');

        // 1. Un parent ne peut acceder qu'aux donnees de ses propres enfants rattachés
        $parentUser = User::factory()->create(['role' => Role::PARENT, 'etablissement_id' => $envA['etablissement']->id]);
        $parent = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $envA['etablissement']->id,
            'user_id' => $parentUser->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Claire',
            'telephone' => '+225 01 02 03 04',
        ]);
        $envA['eleve']->parents()->sync([$parent->id => ['lien' => 'mere', 'est_contact_principal' => true]]);

        // Un second eleve sans lien avec ce parent
        $eleveAutre = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $envA['etablissement']->id,
            'nom' => 'INCONNU',
            'prenoms' => 'Autre',
            'sexe' => Sexe::MASCULIN->value,
            'date_naissance' => '2010-01-01',
            'lieu_naissance' => 'Abidjan',
        ]);

        Sanctum::actingAs($parentUser);

        // Acces autorise sur son enfant
        $resEnfant = $this->getJson("/api/eleves/{$envA['eleve']->id}/situation-financiere");
        $resEnfant->assertStatus(200);

        // Acces REFUSE (403) sur l'enfant d'un autre
        $resAutre = $this->getJson("/api/eleves/{$eleveAutre->id}/situation-financiere");
        $resAutre->assertStatus(403);

        // 2. Un enseignant a 403 sur les routes de gestion financiere
        Sanctum::actingAs($envA['userEnseignant']);
        $resFinanceProf = $this->getJson("/api/classes/{$envA['classe']->id}/situation-financiere");
        $resFinanceProf->assertStatus(403);

        // 3. Isolation cross-etablissement : Le directeur de l'etablissement A ne voit aucune classe de B
        Sanctum::actingAs($envA['directeur']);
        $resCrossEtab = $this->getJson("/api/classes/{$envB['classe']->id}");
        $resCrossEtab->assertStatus(404);
    }
}
