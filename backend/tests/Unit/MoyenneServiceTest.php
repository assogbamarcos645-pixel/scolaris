<?php

namespace Tests\Unit;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Enums\TypeEvaluation;
use App\Enums\TypeInscription;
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
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoyenneServiceTest extends TestCase
{
    use RefreshDatabase;

    private MoyenneService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MoyenneService();
    }

    /**
     * Crée un contexte de base (établissement, année, périodes, niveau, classe, enseignant, auteur).
     *
     * @return array<string, mixed>
     */
    private function creerBase(
        RegimePeriode $regime = RegimePeriode::SEMESTRIEL,
        bool $conduiteIncluse = false,
        string $code = 'CEG-UNIT'
    ): array {
        $etablissement = Etablissement::create([
            'nom' => 'Établissement '.$code,
            'type' => TypeEtablissement::CEG,
            'code' => $code,
            'conduite_incluse' => $conduiteIncluse,
        ]);

        $auteur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'nom' => 'PROF',
            'prenoms' => 'Principal',
            'sexe' => Sexe::MASCULIN,
            'actif' => true,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => $regime,
            'est_courante' => true,
        ]);
        $annee->genererPeriodesParDefaut();

        $periodes = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->orderBy('numero')
            ->get()
            ->keyBy('numero');

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '4e',
            'ordre' => 3,
        ]);

        $classe = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '4e A',
        ]);

        return compact('etablissement', 'auteur', 'enseignant', 'annee', 'periodes', 'niveau', 'classe');
    }

    private function creerEleveInscrit(array $ctx, string $nom, string $matricule): Eleve
    {
        $eleve = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'matricule' => $matricule,
            'nom' => $nom,
            'prenoms' => 'Test',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2013-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $ctx['classe']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'type' => TypeInscription::NOUVELLE,
            'statut' => StatutInscription::ACTIVE,
            'date_inscription' => '2026-09-10',
        ]);

        return $eleve;
    }

    private function ajouterNoteEvaluation(
        array $ctx,
        Periode $periode,
        Matiere $matiere,
        Eleve $eleve,
        TypeEvaluation $type,
        ?float $valeur,
        bool $absent = false,
        float $bareme = 20.0,
        StatutEvaluation $statut = StatutEvaluation::PUBLIEE
    ): Evaluation {
        $evaluation = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'periode_id' => $periode->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $matiere->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'type' => $type,
            'titre' => $type->value,
            'date_evaluation' => '2026-10-15',
            'bareme' => $bareme,
            'statut' => $statut,
        ]);

        Note::create([
            'evaluation_id' => $evaluation->id,
            'eleve_id' => $eleve->id,
            'valeur' => $absent ? null : $valeur,
            'absent' => $absent,
            'saisi_par' => $ctx['auteur']->id,
        ]);

        return $evaluation;
    }

    public function test_moyenne_matiere_complete_et_moyenne_generale_avec_matiere_sans_note_ignoree(): void
    {
        $ctx = $this->creerBase();
        $eleve = $this->creerEleveInscrit($ctx, 'ELEVE 1', '2026-00001');
        $s1 = $ctx['periodes'][1];

        // Matières du cahier des charges (section 3.2, page 6) :
        // - Mathématiques (coef 4) : Interrogations 12, 14, 10 -> moy. interros = (12+14+10)/3 = 12
        //   Devoir 1 = 13, Devoir 2 = 11 -> moy. matière = (12 + 13 + 11) / 3 = 12.00
        // - Français (coef 4) : Interrogations 10, Devoir 1 = 10, Devoir 2 = 10 -> moy. matière = 10.00
        // - Anglais (coef 2) : Interrogations 14, Devoir 1 = 14, Devoir 2 = 14 -> moy. matière = 14.00
        // - SVT (coef 2) : aucune note saisie -> doit être ignorée dans la moyenne générale
        // Moyenne générale attendue = (12×4 + 10×4 + 14×2) / (4 + 4 + 2) = (48 + 40 + 28) / 10 = 116 / 10 = 11.60
        $maths = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Mathématiques', 'code' => 'MATH']);
        $francais = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Français', 'code' => 'FR']);
        $anglais = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Anglais', 'code' => 'ANG']);
        $svtSansNote = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'SVT', 'code' => 'SVT']);

        $ctx['niveau']->matieres()->sync([
            $maths->id => ['coefficient' => 4],
            $francais->id => ['coefficient' => 4],
            $anglais->id => ['coefficient' => 2],
            $svtSansNote->id => ['coefficient' => 2],
        ]);

        // Notes en Mathématiques : interros 12, 14, 10 ; devoirs 13, 11
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleve, TypeEvaluation::INTERROGATION, 12);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleve, TypeEvaluation::INTERROGATION, 14);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleve, TypeEvaluation::INTERROGATION, 10);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleve, TypeEvaluation::DEVOIR, 13);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleve, TypeEvaluation::DEVOIR, 11);

        // Notes en Français : moy 10
        $this->ajouterNoteEvaluation($ctx, $s1, $francais, $eleve, TypeEvaluation::INTERROGATION, 10);
        $this->ajouterNoteEvaluation($ctx, $s1, $francais, $eleve, TypeEvaluation::DEVOIR, 10);
        $this->ajouterNoteEvaluation($ctx, $s1, $francais, $eleve, TypeEvaluation::DEVOIR, 10);

        // Notes en Anglais : moy 14
        $this->ajouterNoteEvaluation($ctx, $s1, $anglais, $eleve, TypeEvaluation::INTERROGATION, 14);
        $this->ajouterNoteEvaluation($ctx, $s1, $anglais, $eleve, TypeEvaluation::DEVOIR, 14);
        $this->ajouterNoteEvaluation($ctx, $s1, $anglais, $eleve, TypeEvaluation::DEVOIR, 14);

        $this->assertSame(12.0, $this->service->moyenneInterrogations($eleve, $ctx['classe'], $maths, $s1));
        $this->assertSame(12.0, $this->service->moyenneMatiere($eleve, $ctx['classe'], $maths, $s1));
        $this->assertNull($this->service->moyenneMatiere($eleve, $ctx['classe'], $svtSansNote, $s1));
        $this->assertSame(11.6, $this->service->moyenneGenerale($eleve, $s1, $ctx['classe']));
    }

    public function test_interros_seules_un_devoir_manquant_absence_exclue_et_bareme_different_de_20(): void
    {
        $ctx = $this->creerBase();
        $eleve = $this->creerEleveInscrit($ctx, 'ELEVE 2', '2026-00002');
        $s1 = $ctx['periodes'][1];

        $matiereInterrosSeules = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Histoire', 'code' => 'HIST']);
        $matiereUnDevoirManquant = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'PCT', 'code' => 'PCT']);

        $ctx['niveau']->matieres()->sync([
            $matiereInterrosSeules->id => ['coefficient' => 2],
            $matiereUnDevoirManquant->id => ['coefficient' => 3],
        ]);

        // 1) Interros seules + barème sur 10 + une absence exclue :
        //    - Interro 1 : 7 / 10 -> ramenée sur 20 = (7/10)*20 = 14
        //    - Interro 2 : 16 / 20 -> 16
        //    - Interro 3 : absent (valeur = null, absent = true) -> exclue
        //    Moyenne interros = (14 + 16) / 2 = 15.00
        //    Aucun devoir -> 1 seul composant disponible (moy. interros) -> Moyenne matière = 15 / 1 = 15.00
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereInterrosSeules, $eleve, TypeEvaluation::INTERROGATION, 7, false, 10.0);
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereInterrosSeules, $eleve, TypeEvaluation::INTERROGATION, 16, false, 20.0);
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereInterrosSeules, $eleve, TypeEvaluation::INTERROGATION, null, true, 20.0);

        $this->assertSame(15.0, $this->service->moyenneInterrogations($eleve, $ctx['classe'], $matiereInterrosSeules, $s1));
        $this->assertSame(15.0, $this->service->moyenneMatiere($eleve, $ctx['classe'], $matiereInterrosSeules, $s1));

        // 2) Un devoir manquant (ou absent) :
        //    - Interro 1 : 11 / 20 -> moy. interros = 11
        //    - Devoir 1 : 15 / 20
        //    - Devoir 2 : absent -> exclu
        //    2 composants disponibles (moy. interros + devoir 1) -> Moyenne matière = (11 + 15) / 2 = 13.00
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereUnDevoirManquant, $eleve, TypeEvaluation::INTERROGATION, 11);
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereUnDevoirManquant, $eleve, TypeEvaluation::DEVOIR, 15);
        $this->ajouterNoteEvaluation($ctx, $s1, $matiereUnDevoirManquant, $eleve, TypeEvaluation::DEVOIR, null, true);

        $this->assertSame(13.0, $this->service->moyenneMatiere($eleve, $ctx['classe'], $matiereUnDevoirManquant, $s1));
    }

    public function test_moyenne_annuelle_semestrielle_trimestrielle_et_periode_manquante(): void
    {
        // A) Régime semestriel (cahier des charges section 3.2 page 6) :
        //    S1 (coef 1) = 11.00, S2 (coef 2) = 12.50
        //    Moyenne annuelle = (11×1 + 12.5×2) / (1 + 2) = (11 + 25) / 3 = 36 / 3 = 12.00
        $ctxSem = $this->creerBase(RegimePeriode::SEMESTRIEL, false, 'CEG-ANN-SEM');
        $eleveSem = $this->creerEleveInscrit($ctxSem, 'ELEVE SEM', '2026-00001');
        $mathsSem = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctxSem['etablissement']->id, 'libelle' => 'Maths', 'code' => 'MATH']);
        $ctxSem['niveau']->matieres()->sync([$mathsSem->id => ['coefficient' => 3]]);

        $this->ajouterNoteEvaluation($ctxSem, $ctxSem['periodes'][1], $mathsSem, $eleveSem, TypeEvaluation::DEVOIR, 11.0);
        $this->ajouterNoteEvaluation($ctxSem, $ctxSem['periodes'][2], $mathsSem, $eleveSem, TypeEvaluation::DEVOIR, 12.5);

        $this->assertSame(12.0, $this->service->moyenneAnnuelle($eleveSem, $ctxSem['annee']));

        // B) Régime trimestriel :
        //    T1 (coef 1) = 10, T2 (coef 1) = 13, T3 (coef 1) = 16
        //    Moyenne annuelle = (10 + 13 + 16) / 3 = 39 / 3 = 13.00
        $ctxTrim = $this->creerBase(RegimePeriode::TRIMESTRIEL, false, 'CEG-ANN-TRIM');
        $eleveTrim = $this->creerEleveInscrit($ctxTrim, 'ELEVE TRIM', '2026-00001');
        $mathsTrim = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctxTrim['etablissement']->id, 'libelle' => 'Maths', 'code' => 'MATH']);
        $ctxTrim['niveau']->matieres()->sync([$mathsTrim->id => ['coefficient' => 3]]);

        $this->ajouterNoteEvaluation($ctxTrim, $ctxTrim['periodes'][1], $mathsTrim, $eleveTrim, TypeEvaluation::DEVOIR, 10.0);
        $this->ajouterNoteEvaluation($ctxTrim, $ctxTrim['periodes'][2], $mathsTrim, $eleveTrim, TypeEvaluation::DEVOIR, 13.0);
        $this->ajouterNoteEvaluation($ctxTrim, $ctxTrim['periodes'][3], $mathsTrim, $eleveTrim, TypeEvaluation::DEVOIR, 16.0);

        $this->assertSame(13.0, $this->service->moyenneAnnuelle($eleveTrim, $ctxTrim['annee']));

        // C) Période manquante (ex: en trimestriel, T1 = 12, T2 = 14, T3 pas encore noté) :
        //    Diviseur = somme des coefficients des périodes disponibles (1 + 1 = 2)
        //    Moyenne annuelle = (12 + 14) / 2 = 13.00
        $elevePartiel = $this->creerEleveInscrit($ctxTrim, 'ELEVE PARTIEL', '2026-00002');
        $this->ajouterNoteEvaluation($ctxTrim, $ctxTrim['periodes'][1], $mathsTrim, $elevePartiel, TypeEvaluation::DEVOIR, 12.0);
        $this->ajouterNoteEvaluation($ctxTrim, $ctxTrim['periodes'][2], $mathsTrim, $elevePartiel, TypeEvaluation::DEVOIR, 14.0);

        $this->assertSame(13.0, $this->service->moyenneAnnuelle($elevePartiel, $ctxTrim['annee']));
    }

    public function test_ex_aequo_dans_le_rang_1_2_2_4_et_evaluations_non_publiees_ignorees_et_conduite(): void
    {
        $ctx = $this->creerBase(RegimePeriode::SEMESTRIEL, false, 'CEG-RANG');
        $s1 = $ctx['periodes'][1];

        $maths = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Maths', 'code' => 'MATH']);
        $conduite = Matiere::withoutGlobalScopes()->create(['etablissement_id' => $ctx['etablissement']->id, 'libelle' => 'Conduite', 'code' => 'COND']);

        $ctx['niveau']->matieres()->sync([
            $maths->id => ['coefficient' => 3],
            $conduite->id => ['coefficient' => 1],
        ]);

        // 4 élèves inscrits :
        // - Eleve A : 16.00 -> rang 1
        // - Eleve B : 14.00 -> rang 2 (ex æquo)
        // - Eleve C : 14.00 -> rang 2 (ex æquo)
        // - Eleve D : 11.00 -> rang 4
        $eleveA = $this->creerEleveInscrit($ctx, 'ELEVE A', '2026-00001');
        $eleveB = $this->creerEleveInscrit($ctx, 'ELEVE B', '2026-00002');
        $eleveC = $this->creerEleveInscrit($ctx, 'ELEVE C', '2026-00003');
        $eleveD = $this->creerEleveInscrit($ctx, 'ELEVE D', '2026-00004');

        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleveA, TypeEvaluation::DEVOIR, 16.0);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleveB, TypeEvaluation::DEVOIR, 14.0);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleveC, TypeEvaluation::DEVOIR, 14.0);
        $this->ajouterNoteEvaluation($ctx, $s1, $maths, $eleveD, TypeEvaluation::DEVOIR, 11.0);

        // Une évaluation VALIDEE (non publiée) avec 20/20 pour Eleve D doit être ignorée
        $this->ajouterNoteEvaluation(
            $ctx,
            $s1,
            $maths,
            $eleveD,
            TypeEvaluation::INTERROGATION,
            20.0,
            false,
            20.0,
            StatutEvaluation::VALIDEE
        );

        // Une note de Conduite de 18/20 pour Eleve D :
        // - quand conduite_incluse = false : ignorée -> moy(Eleve D) = 11.00
        // - quand conduite_incluse = true : incluse avec coef 1 -> (11×3 + 18×1) / (3 + 1) = 51 / 4 = 12.75
        $this->ajouterNoteEvaluation($ctx, $s1, $conduite, $eleveD, TypeEvaluation::DEVOIR, 18.0);

        $this->assertSame(11.0, $this->service->moyenneGenerale($eleveD, $s1, $ctx['classe']));

        $this->assertSame(1, $this->service->rang($eleveA, $ctx['classe'], $s1));
        $this->assertSame(2, $this->service->rang($eleveB, $ctx['classe'], $s1));
        $this->assertSame(2, $this->service->rang($eleveC, $ctx['classe'], $s1));
        $this->assertSame(4, $this->service->rang($eleveD, $ctx['classe'], $s1));

        // Activation de conduite_incluse sur l'établissement
        $ctx['etablissement']->update(['conduite_incluse' => true]);

        $this->assertSame(12.75, $this->service->moyenneGenerale($eleveD, $s1, $ctx['classe']));
    }
}
