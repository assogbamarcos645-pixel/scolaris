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
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\SessionExamenBlanc;
use App\Models\User;
use App\Services\BulletinService;
use App\Services\MoyenneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BulletinTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissement;
    private Etablissement $autreEtablissement;
    private AnneeScolaire $anneeSemestrielle;
    private Periode $s1;
    private Periode $s2;
    private Classe $classe;
    private Matiere $maths;
    private Matiere $francais;
    private Eleve $eleve1;
    private Eleve $eleve2;
    private User $directeur;
    private User $admin;
    private User $userProfPrincipal;
    private Enseignant $profPrincipal;
    private User $parentUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etablissement = Etablissement::create([
            'nom' => 'Collège Catholique Père Aupiais',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CCPA-BULL',
            'email' => 'contact@ccpa-bull.bj',
            'statut' => true,
        ]);

        $this->anneeSemestrielle = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);
        $this->anneeSemestrielle->genererPeriodesParDefaut();

        $this->s1 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $this->anneeSemestrielle->id)
            ->where('numero', 1)
            ->firstOrFail();

        $this->s2 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $this->anneeSemestrielle->id)
            ->where('numero', 2)
            ->firstOrFail();

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Troisième',
            'ordre' => 4,
        ]);

        $this->userProfPrincipal = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::ENSEIGNANT->value,
            'actif' => true,
        ]);

        $this->profPrincipal = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'user_id' => $this->userProfPrincipal->id,
            'nom' => 'BIO',
            'prenoms' => 'Gérard',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);

        $this->classe = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'niveau_id' => $niveau->id,
            'libelle' => '3ème A',
            'professeur_principal_id' => $this->profPrincipal->id,
            'est_classe_examen' => true,
        ]);

        $this->maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $this->francais = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => 'Français',
            'code' => 'FRAN',
        ]);

        $niveau->matieres()->sync([
            $this->maths->id => ['coefficient' => 3.0],
            $this->francais->id => ['coefficient' => 2.0],
        ]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
        ]);
        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->francais->id,
            'enseignant_id' => $this->profPrincipal->id,
        ]);

        // Élève 1
        $this->eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'ADANHODJE',
            'prenoms' => 'Béatrice',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2011-04-12',
            'lieu_naissance' => 'Cotonou',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        // Élève 2
        $this->eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'matricule' => '2026-00002',
            'nom' => 'BOKO',
            'prenoms' => 'Calixte',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2011-08-20',
            'lieu_naissance' => 'Porto-Novo',
            'actif' => true,
        ]);
        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $this->eleve2->id,
            'classe_id' => $this->classe->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-01',
        ]);

        $this->directeur = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        $this->admin = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::ADMIN->value,
            'actif' => true,
        ]);

        $this->parentUser = User::factory()->create([
            'etablissement_id' => $this->etablissement->id,
            'role' => Role::PARENT->value,
            'actif' => true,
        ]);
        $parent = ParentEleve::create([
            'etablissement_id' => $this->etablissement->id,
            'user_id' => $this->parentUser->id,
            'nom' => 'ADANHODJE',
            'prenoms' => 'Gervais',
            'telephone' => '22997112233',
            'actif' => true,
        ]);
        DB::table('eleve_parent')->insert([
            'eleve_id' => $this->eleve1->id,
            'parent_id' => $parent->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->autreEtablissement = Etablissement::create([
            'nom' => 'Autre CEG',
            'type' => TypeEtablissement::CEG,
            'code' => 'AUTRE-CEG',
            'email' => 'contact@autre.bj',
            'statut' => true,
        ]);
    }

    private function creerEvaluationsPublieesSemestre1(): void
    {
        // Maths : Interro 1 (14/20), Devoir 1 (16/20)
        // Moyenne Maths Eleve 1 = 15.00
        // Moyenne Maths Eleve 2 = (10 + 12) / 2 = 11.00
        $interroMaths = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s1->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::INTERROGATION,
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $interroMaths->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 14,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);
        Note::create([
            'evaluation_id' => $interroMaths->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 10,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        $devoirMaths = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s1->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2026-11-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $devoirMaths->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 16,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);
        Note::create([
            'evaluation_id' => $devoirMaths->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 12,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        // Français : Devoir 1 (18/20 pour élève 1, 14/20 pour élève 2)
        $devoirFr = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s1->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->francais->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2026-11-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $devoirFr->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 18,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);
        Note::create([
            'evaluation_id' => $devoirFr->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 14,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        // Absences Eleve 1
        Absence::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $this->classe->id,
            'periode_id' => $this->s1->id,
            'date' => '2026-10-15',
            'type' => TypeAbsence::ABSENCE->value,
            'justifiee' => true,
            'motif' => 'Grippe',
            'saisi_par_user_id' => $this->directeur->id,
        ]);
    }

    public function test_notes_non_publiees_provoque_erreur_422(): void
    {
        // Créer une évaluation au statut brouillon
        Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s1->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::INTERROGATION,
            'date_evaluation' => '2026-10-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);

        Sanctum::actingAs($this->directeur);

        $response = $this->postJson("/api/classes/{$this->classe->id}/bulletins/generer?periode_id={$this->s1->id}");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['evaluations']);
    }

    public function test_bulletin_identique_avec_et_sans_examen_blanc_publie(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        // 1. Génération du bulletin de l'élève 1 SANS examen blanc
        $bulletinSansExamenBlanc = $service->generer($this->eleve1, $this->s1, $this->classe);
        $snapshotSansEB = $bulletinSansExamenBlanc->snapshot;

        // 2. Création d'une session et d'une évaluation d'EXAMEN BLANC PUBLIEE avec une note de 04/20
        $sessionEB = SessionExamenBlanc::create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'nom' => 'Examen Blanc 1',
            'date_debut' => '2027-02-15',
        ]);

        $evalEB = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'session_examen_blanc_id' => $sessionEB->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::EXAMEN_BLANC,
            'date_evaluation' => '2027-02-15',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $evalEB->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 4,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        // Régénération du bulletin
        $bulletinApresEB = $service->generer($this->eleve1, $this->s1, $this->classe);
        $snapshotApresEB = $bulletinApresEB->snapshot;

        // Vérification stricte : la moyenne générale, les moyennes de matières et le rang sont TOTALEMENT IDENTIQUES
        $this->assertEquals($snapshotSansEB['moyenne_generale'], $snapshotApresEB['moyenne_generale']);
        $this->assertEquals($snapshotSansEB['rang'], $snapshotApresEB['rang']);
        $this->assertEquals($snapshotSansEB['matieres'], $snapshotApresEB['matieres']);
    }

    public function test_moyennes_et_rangs_bulletin_calcules_a_la_main(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        // Élève 1 :
        // Maths (coeff 3) : Moyenne = 15.00
        // Français (coeff 2) : Moyenne = 18.00
        // Moyenne générale Eleve 1 = (15*3 + 18*2) / 5 = (45 + 36) / 5 = 81 / 5 = 16.20
        // Rang 1

        // Élève 2 :
        // Maths (coeff 3) : Moyenne = 11.00
        // Français (coeff 2) : Moyenne = 14.00
        // Moyenne générale Eleve 2 = (11*3 + 14*2) / 5 = (33 + 28) / 5 = 61 / 5 = 12.20
        // Rang 2

        $bulletin1 = $service->generer($this->eleve1, $this->s1, $this->classe);
        $bulletin2 = $service->generer($this->eleve2, $this->s1, $this->classe);

        $this->assertEquals(16.20, $bulletin1->snapshot['moyenne_generale']);
        $this->assertEquals(1, $bulletin1->snapshot['rang']);
        $this->assertEquals('Très Bien', $bulletin1->snapshot['decision']);

        $this->assertEquals(12.20, $bulletin2->snapshot['moyenne_generale']);
        $this->assertEquals(2, $bulletin2->snapshot['rang']);
        $this->assertEquals('Assez Bien', $bulletin2->snapshot['decision']);
    }

    public function test_snapshot_fige_apres_publication(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        $bulletin = $service->generer($this->eleve1, $this->s1, $this->classe);
        $this->assertEquals(16.20, $bulletin->snapshot['moyenne_generale']);

        // Publication du bulletin
        Sanctum::actingAs($this->directeur);
        $this->postJson("/api/bulletins/{$bulletin->id}/publier")->assertOk();
        $this->assertTrue($bulletin->fresh()->estPublie());

        // Modification ultérieure d'une note en base : note de maths passe de 16 à 20
        $devoir = Evaluation::where('matiere_id', $this->maths->id)
            ->where('type', TypeEvaluation::DEVOIR->value)
            ->firstOrFail();

        Note::where('evaluation_id', $devoir->id)
            ->where('eleve_id', $this->eleve1->id)
            ->update(['valeur' => 20]);

        // Tentative de régénération : le bulletin publié DOIT garder son snapshot d'origine (16.20 et non la nouvelle note)
        $bulletinApresModif = $service->generer($this->eleve1, $this->s1, $this->classe);
        $this->assertEquals(16.20, $bulletinApresModif->snapshot['moyenne_generale']);
    }

    public function test_bulletin_annuel_semestriel_et_trimestriel(): void
    {
        // 1. Annuel Semestriel : (S1 + 2×S2) / 3
        $this->creerEvaluationsPublieesSemestre1();

        // Ajout d'évaluations publiées au Semestre 2
        // Eleve 1 a 12.00 en Maths et 12.00 en Français -> Moyenne Générale S2 = 12.00
        $devoirS2 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s2->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2027-04-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $devoirS2->id,
            'eleve_id' => $this->eleve1->id,
            'valeur' => 12,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        // Moyenne S1 = 16.20 (coeff 1), Moyenne S2 = 12.00 (coeff 2)
        // Moyenne Annuelle = (16.20*1 + 12.00*2) / 3 = (16.20 + 24.00) / 3 = 40.20 / 3 = 13.40
        $service = app(BulletinService::class);
        $bulletinAnnuelSemestriel = $service->genererAnnuel($this->eleve1, $this->anneeSemestrielle, $this->classe);

        $this->assertEquals(13.40, $bulletinAnnuelSemestriel->snapshot['moyenne_annuelle']);
        $this->assertEquals('Passe en classe supérieure', $bulletinAnnuelSemestriel->snapshot['decision']);

        // 2. Annuel Trimestriel : (T1 + T2 + T3) / 3
        $anneeTrimestrielle = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'libelle' => '2027-2028 Trimestriel',
            'date_debut' => '2027-09-14',
            'date_fin' => '2028-06-30',
            'regime' => RegimePeriode::TRIMESTRIEL,
            'est_courante' => false,
        ]);
        $anneeTrimestrielle->genererPeriodesParDefaut();

        $t1 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $anneeTrimestrielle->id)->where('numero', 1)->firstOrFail();
        $t2 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $anneeTrimestrielle->id)->where('numero', 2)->firstOrFail();
        $t3 = Periode::withoutGlobalScopes()->where('annee_scolaire_id', $anneeTrimestrielle->id)->where('numero', 3)->firstOrFail();

        $classeTrim = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $anneeTrimestrielle->id,
            'niveau_id' => $this->classe->niveau_id,
            'libelle' => '4ème Trim',
        ]);

        Inscription::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'eleve_id' => $this->eleve1->id,
            'classe_id' => $classeTrim->id,
            'annee_scolaire_id' => $anneeTrimestrielle->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2027-09-01',
        ]);

        // T1 = 12.00, T2 = 14.00, T3 = 16.00 -> Annuelle = (12 + 14 + 16) / 3 = 14.00
        foreach ([[$t1, 12], [$t2, 14], [$t3, 16]] as [$trim, $note]) {
            $eval = Evaluation::withoutGlobalScopes()->create([
                'etablissement_id' => $this->etablissement->id,
                'annee_scolaire_id' => $anneeTrimestrielle->id,
                'periode_id' => $trim->id,
                'classe_id' => $classeTrim->id,
                'matiere_id' => $this->maths->id,
                'enseignant_id' => $this->profPrincipal->id,
                'type' => TypeEvaluation::DEVOIR,
                'date_evaluation' => $trim->date_debut->addDays(5),
                'bareme' => 20,
                'statut' => StatutEvaluation::PUBLIEE,
            ]);
            Note::create([
                'evaluation_id' => $eval->id,
                'eleve_id' => $this->eleve1->id,
                'valeur' => $note,
                'saisi_par' => $this->userProfPrincipal->id,
            ]);
        }

        $bulletinAnnuelTrim = $service->genererAnnuel($this->eleve1, $anneeTrimestrielle, $classeTrim);
        $this->assertEquals(14.00, $bulletinAnnuelTrim->snapshot['moyenne_annuelle']);
    }

    public function test_parent_ne_voit_que_les_bulletins_publies_de_ses_enfants(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        $bulletinEleve1 = $service->generer($this->eleve1, $this->s1, $this->classe);
        $bulletinEleve2 = $service->generer($this->eleve2, $this->s1, $this->classe);

        Sanctum::actingAs($this->parentUser);

        // 1. Bulletin non publié de son enfant -> Liste vide
        $resListeAvantPubli = $this->getJson("/api/eleves/{$this->eleve1->id}/bulletins");
        $resListeAvantPubli->assertOk()->assertJsonCount(0, 'data');

        // Tentative de téléchargement du PDF non publié -> 403 Forbidden
        $this->getJson("/api/bulletins/{$bulletinEleve1->id}/pdf")->assertForbidden();

        // 2. Publication du bulletin de l'élève 1
        $service->publier($bulletinEleve1);

        // Maintenant le parent peut le voir dans la liste et télécharger le PDF
        $resListeApresPubli = $this->getJson("/api/eleves/{$this->eleve1->id}/bulletins");
        $resListeApresPubli->assertOk()->assertJsonCount(1, 'data');

        $resPdf = $this->getJson("/api/bulletins/{$bulletinEleve1->id}/pdf");
        $resPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. Consultation d'un autre élève -> 403 Forbidden
        $this->getJson("/api/eleves/{$this->eleve2->id}/bulletins")->assertForbidden();
    }

    public function test_generation_pdf_bulletin_et_pdf_classe(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        $service->genererClasse($this->classe, $this->s1);

        Sanctum::actingAs($this->directeur);

        // PDF individuel
        $bulletin = Bulletin::firstOrFail();
        $resIndiv = $this->get("/api/bulletins/{$bulletin->id}/pdf");
        $resIndiv->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // PDF collectif de la classe
        $resClasse = $this->get("/api/classes/{$this->classe->id}/bulletins/pdf?periode_id={$this->s1->id}");
        $resClasse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_isolation_entre_etablissements(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);
        $bulletin = $service->generer($this->eleve1, $this->s1, $this->classe);

        $directeurAutre = User::factory()->create([
            'etablissement_id' => $this->autreEtablissement->id,
            'role' => Role::DIRECTEUR->value,
            'actif' => true,
        ]);

        Sanctum::actingAs($directeurAutre);

        // Le directeur d'un autre établissement ne peut pas accéder aux bulletins de la classe
        $this->postJson("/api/classes/{$this->classe->id}/bulletins/generer?periode_id={$this->s1->id}")->assertNotFound();
        $this->patchJson("/api/bulletins/{$bulletin->id}", ['appreciation_generale' => 'Test'])->assertNotFound();
        $this->postJson("/api/bulletins/{$bulletin->id}/valider")->assertNotFound();
        $this->postJson("/api/bulletins/{$bulletin->id}/publier")->assertNotFound();
        $this->get("/api/bulletins/{$bulletin->id}/pdf")->assertNotFound();
    }

    public function test_seuil_passage_configurable_par_etablissement(): void
    {
        // Créer un établissement avec un seuil de passage à 12/20 au lieu de 10/20
        $this->etablissement->update(['seuil_passage' => 12.00]);

        // Simuler un élève ayant une moyenne annuelle de 11.00 (>= 10 mais < 12)
        $this->creerEvaluationsPublieesSemestre1();

        // Ajout d'une évaluation S2 pour obtenir une moyenne annuelle de 11.00
        $devoirS2 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $this->etablissement->id,
            'annee_scolaire_id' => $this->anneeSemestrielle->id,
            'periode_id' => $this->s2->id,
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->maths->id,
            'enseignant_id' => $this->profPrincipal->id,
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2027-04-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'evaluation_id' => $devoirS2->id,
            'eleve_id' => $this->eleve2->id,
            'valeur' => 10.40,
            'saisi_par' => $this->userProfPrincipal->id,
        ]);

        $service = app(BulletinService::class);
        $bulletin = $service->genererAnnuel($this->eleve2, $this->anneeSemestrielle, $this->classe);

        // Avec une moyenne de 11.00 et un seuil fixé à 12.00, la décision doit être "Redouble la classe"
        $this->assertLessThan(12.00, $bulletin->snapshot['moyenne_annuelle']);
        $this->assertGreaterThanOrEqual(10.00, $bulletin->snapshot['moyenne_annuelle']);
        $this->assertEquals('Redouble la classe', $bulletin->snapshot['decision']);

        // Si l'établissement baisse le seuil à 10.00 et régénère (en mode brouillon)
        $this->etablissement->update(['seuil_passage' => 10.00]);
        $bulletin->delete(); // On supprime pour forcer le recalcul
        $bulletinRecalc = $service->genererAnnuel($this->eleve2, $this->anneeSemestrielle, $this->classe);
        $this->assertEquals('Passe en classe supérieure', $bulletinRecalc->snapshot['decision']);
    }

    public function test_rouvrir_bulletin_avec_tracabilite(): void
    {
        $this->creerEvaluationsPublieesSemestre1();
        $service = app(BulletinService::class);

        $bulletin = $service->generer($this->eleve1, $this->s1, $this->classe);
        $service->publier($bulletin);
        $this->assertTrue($bulletin->fresh()->estPublie());

        // Un enseignant ne peut pas rouvrir le bulletin
        Sanctum::actingAs($this->userProfPrincipal);
        $this->postJson("/api/bulletins/{$bulletin->id}/rouvrir", [
            'motif' => 'Correction d\'erreur de note',
        ])->assertForbidden();

        // Le directeur rouvre le bulletin avec motif
        Sanctum::actingAs($this->directeur);
        $response = $this->postJson("/api/bulletins/{$bulletin->id}/rouvrir", [
            'motif' => 'Erreur de saisie matérielle signalée par le professeur de mathématiques',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.statut', StatutBulletin::BROUILLON->value);

        $this->assertEquals(StatutBulletin::BROUILLON, $bulletin->fresh()->statut);

        // Vérification de la traçabilité dans bulletin_historiques
        $this->assertDatabaseHas('bulletin_historiques', [
            'bulletin_id' => $bulletin->id,
            'ancien_statut' => StatutBulletin::PUBLIE->value,
            'nouveau_statut' => StatutBulletin::BROUILLON->value,
            'motif' => 'Erreur de saisie matérielle signalée par le professeur de mathématiques',
            'modifie_par' => $this->directeur->id,
        ]);
    }
}
