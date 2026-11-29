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
use App\Enums\TypeInscription;
use App\Models\Affectation;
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
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoyenneApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un contexte complet pour tester les endpoints API de moyennes, les statistiques de classe,
     * l'accès parent limité à ses enfants et l'isolation entre établissements.
     *
     * @return array<string, mixed>
     */
    private function creerContexteApiMoyennes(string $code = 'CEG-MOY-API'): array
    {
        $etablissement = Etablissement::create([
            'nom' => 'Établissement '.$code,
            'type' => TypeEtablissement::CEG,
            'code' => $code,
        ]);

        $directeur = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $userEns = User::factory()->create([
            'role' => Role::ENSEIGNANT,
            'etablissement_id' => $etablissement->id,
            'actif' => true,
        ]);

        $enseignant = Enseignant::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'user_id' => $userEns->id,
            'nom' => 'AKPLOGAN',
            'prenoms' => 'Serge',
            'sexe' => Sexe::MASCULIN,
            'specialite' => 'Mathématiques',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-14',
            'date_fin' => '2027-06-30',
            'regime' => RegimePeriode::SEMESTRIEL,
            'est_courante' => true,
        ]);
        $annee->genererPeriodesParDefaut();

        $s1 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->where('numero', 1)
            ->firstOrFail();

        $s2 = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->where('numero', 2)
            ->firstOrFail();

        $niveau = Niveau::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => '6e',
            'ordre' => 1,
        ]);

        $classe = Classe::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '6e A',
        ]);

        $maths = Matiere::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $niveau->matieres()->sync([$maths->id => ['coefficient' => 3]]);

        Affectation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $maths->id,
        ]);

        $eleve1 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'matricule' => '2026-00001',
            'nom' => 'ABALO',
            'prenoms' => 'Koffi',
            'sexe' => Sexe::MASCULIN,
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'matricule' => '2026-00002',
            'nom' => 'BELLO',
            'prenoms' => 'Amina',
            'sexe' => Sexe::FEMININ,
            'date_naissance' => '2014-02-02',
            'lieu_naissance' => 'Cotonou',
        ]);

        foreach ([$eleve1, $eleve2] as $el) {
            Inscription::withoutGlobalScopes()->create([
                'etablissement_id' => $etablissement->id,
                'eleve_id' => $el->id,
                'classe_id' => $classe->id,
                'annee_scolaire_id' => $annee->id,
                'type' => TypeInscription::NOUVELLE,
                'statut' => StatutInscription::ACTIVE,
                'date_inscription' => '2026-09-10',
            ]);
        }

        // Semestre 1 : Eleve 1 = 15/20, Eleve 2 = 11/20
        // Statistiques classe S1 : moyenne_classe = (15+11)/2 = 13.00, plus_forte = 15.00, plus_faible = 11.00
        $evalS1 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'periode_id' => $s1->id,
            'classe_id' => $classe->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $enseignant->id,
            'type' => TypeEvaluation::DEVOIR,
            'titre' => 'Devoir S1',
            'date_evaluation' => '2026-11-10',
            'bareme' => 20.0,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::create([
            'evaluation_id' => $evalS1->id,
            'eleve_id' => $eleve1->id,
            'valeur' => 15.0,
            'absent' => false,
            'saisi_par' => $directeur->id,
        ]);

        Note::create([
            'evaluation_id' => $evalS1->id,
            'eleve_id' => $eleve2->id,
            'valeur' => 11.0,
            'absent' => false,
            'saisi_par' => $directeur->id,
        ]);

        // Semestre 2 : Eleve 1 = 12/20, Eleve 2 = 14/20
        // Moyenne annuelle Eleve 1 = (15×1 + 12×2) / 3 = 39 / 3 = 13.00
        $evalS2 = Evaluation::withoutGlobalScopes()->create([
            'etablissement_id' => $etablissement->id,
            'annee_scolaire_id' => $annee->id,
            'periode_id' => $s2->id,
            'classe_id' => $classe->id,
            'matiere_id' => $maths->id,
            'enseignant_id' => $enseignant->id,
            'type' => TypeEvaluation::DEVOIR,
            'titre' => 'Devoir S2',
            'date_evaluation' => '2027-03-10',
            'bareme' => 20.0,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);

        Note::create([
            'evaluation_id' => $evalS2->id,
            'eleve_id' => $eleve1->id,
            'valeur' => 12.0,
            'absent' => false,
            'saisi_par' => $directeur->id,
        ]);

        Note::create([
            'evaluation_id' => $evalS2->id,
            'eleve_id' => $eleve2->id,
            'valeur' => 14.0,
            'absent' => false,
            'saisi_par' => $directeur->id,
        ]);

        return compact(
            'etablissement',
            'directeur',
            'userEns',
            'enseignant',
            'annee',
            's1',
            's2',
            'niveau',
            'classe',
            'maths',
            'eleve1',
            'eleve2'
        );
    }

    public function test_endpoints_moyennes_classe_eleve_annuelle_et_statistiques_de_classe(): void
    {
        $ctx = $this->creerContexteApiMoyennes('CEG-MOY-1');

        Sanctum::actingAs($ctx['directeur'], [Role::DIRECTEUR->value]);

        // 1. GET /api/classes/{classe}/moyennes?periode_id=
        $this->getJson("/api/classes/{$ctx['classe']->id}/moyennes?periode_id={$ctx['s1']->id}")
            ->assertOk()
            ->assertJsonPath('effectif', 2)
            ->assertJsonPath('statistiques.moyenne_classe', 13)
            ->assertJsonPath('statistiques.plus_forte_moyenne', 15)
            ->assertJsonPath('statistiques.plus_faible_moyenne', 11)
            ->assertJsonPath('eleves.0.eleve_id', $ctx['eleve1']->id)
            ->assertJsonPath('eleves.0.moyenne_generale', 15)
            ->assertJsonPath('eleves.0.rang', 1)
            ->assertJsonPath('eleves.1.eleve_id', $ctx['eleve2']->id)
            ->assertJsonPath('eleves.1.moyenne_generale', 11)
            ->assertJsonPath('eleves.1.rang', 2);

        // 2. GET /api/eleves/{eleve}/moyennes?periode_id=
        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/moyennes?periode_id={$ctx['s1']->id}")
            ->assertOk()
            ->assertJsonPath('moyenne_generale', 15)
            ->assertJsonPath('rang', 1)
            ->assertJsonPath('effectif', 2)
            ->assertJsonPath('statistiques_classe.moyenne_classe', 13);

        // 3. GET /api/eleves/{eleve}/moyenne-annuelle?annee_scolaire_id=
        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/moyenne-annuelle?annee_scolaire_id={$ctx['annee']->id}")
            ->assertOk()
            ->assertJsonPath('moyenne_annuelle', 13)
            ->assertJsonCount(2, 'periodes');
    }

    public function test_parent_limite_a_ses_propres_enfants_sur_moyennes_et_moyenne_annuelle(): void
    {
        $ctx = $this->creerContexteApiMoyennes('CEG-MOY-PAR');

        $parentUser = User::factory()->create([
            'role' => Role::PARENT,
            'etablissement_id' => $ctx['etablissement']->id,
            'actif' => true,
        ]);

        $ficheParent = ParentEleve::withoutGlobalScopes()->create([
            'etablissement_id' => $ctx['etablissement']->id,
            'user_id' => $parentUser->id,
            'nom' => 'ABALO',
            'prenoms' => 'Parent',
            'telephone' => '+2290197000011',
        ]);

        $ctx['eleve1']->parents()->attach($ficheParent->id, [
            'lien' => LienParente::PERE->value,
            'est_contact_principal' => true,
        ]);

        Sanctum::actingAs($parentUser, [Role::PARENT->value]);

        // Accès autorisé pour son enfant (eleve1)
        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/moyennes?periode_id={$ctx['s1']->id}")
            ->assertOk()
            ->assertJsonPath('moyenne_generale', 15);

        $this->getJson("/api/eleves/{$ctx['eleve1']->id}/moyenne-annuelle")
            ->assertOk()
            ->assertJsonPath('moyenne_annuelle', 13);

        // Accès refusé (403) pour un autre élève (eleve2) et pour toute la classe
        $this->getJson("/api/eleves/{$ctx['eleve2']->id}/moyennes?periode_id={$ctx['s1']->id}")
            ->assertStatus(403);

        $this->getJson("/api/eleves/{$ctx['eleve2']->id}/moyenne-annuelle")
            ->assertStatus(403);

        $this->getJson("/api/classes/{$ctx['classe']->id}/moyennes?periode_id={$ctx['s1']->id}")
            ->assertStatus(403);
    }

    public function test_isolation_entre_etablissements_sur_les_moyennes(): void
    {
        $ctxA = $this->creerContexteApiMoyennes('CEG-MOY-ISO-A');
        $ctxB = $this->creerContexteApiMoyennes('CEG-MOY-ISO-B');

        Sanctum::actingAs($ctxA['directeur'], [Role::DIRECTEUR->value]);

        $this->getJson("/api/classes/{$ctxB['classe']->id}/moyennes?periode_id={$ctxB['s1']->id}")
            ->assertStatus(404);

        $this->getJson("/api/eleves/{$ctxB['eleve1']->id}/moyennes?periode_id={$ctxB['s1']->id}")
            ->assertStatus(404);

        $this->getJson("/api/eleves/{$ctxB['eleve1']->id}/moyenne-annuelle")
            ->assertStatus(404);
    }
}
