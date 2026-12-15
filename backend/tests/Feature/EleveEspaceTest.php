<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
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
use App\Models\FaitEleve;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EleveEspaceTest extends TestCase
{
    use RefreshDatabase;

    private function creerContexte(): array
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Privé Les Palmiers',
            'type' => 'ceg',
            'code' => 'CPLP-ELV-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2025-2026',
            'regime' => 'semestriel',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-07-15',
            'est_courante' => true,
        ]);

        $periode = Periode::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => 'Semestre 1',
            'numero' => 1,
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-01-31',
            'est_cloturee' => false,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '3ème',
            'cycle' => 'premier_cycle',
            'ordre' => 4,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '3ème A',
            'effectif_max' => 45,
        ]);

        $matiere = Matiere::create([
            'etablissement_id' => $etab->id,
            'code' => 'MATH',
            'libelle' => 'Mathématiques',
            'categorie' => 'scientifique',
        ]);

        $userEns = User::factory()->create([
            'name' => 'Prof Kossi',
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);
        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userEns->id,
            'nom' => 'KOSSI',
            'prenoms' => 'Alain',
            'sexe' => 'M',
            'specialite' => 'Mathématiques',
        ]);

        $affectation = Affectation::create([
            'etablissement_id' => $etab->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'annee_scolaire_id' => $annee->id,
            'est_professeur_principal' => true,
        ]);

        $userEleve1 = User::factory()->create([
            'name' => 'Afi AGON',
            'email' => 'afi.agon@scolaris.test',
            'etablissement_id' => $etab->id,
            'role' => Role::ELEVE,
        ]);

        $eleve1 = Eleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userEleve1->id,
            'matricule' => '2026-10001',
            'nom' => 'AGON',
            'prenoms' => 'Afi',
            'sexe' => 'F',
            'date_naissance' => '2011-04-18',
            'lieu_naissance' => 'Cotonou',
        ]);

        $eleve2 = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-10002',
            'nom' => 'HOUNTON',
            'prenoms' => 'Koffi',
            'sexe' => 'M',
            'date_naissance' => '2011-09-02',
            'lieu_naissance' => 'Porto-Novo',
        ]);

        foreach ([$eleve1, $eleve2] as $el) {
            Inscription::create([
                'etablissement_id' => $etab->id,
                'eleve_id' => $el->id,
                'classe_id' => $classe->id,
                'annee_scolaire_id' => $annee->id,
                'type' => 'nouvelle',
                'statut' => StatutInscription::ACTIVE->value,
                'date_inscription' => '2025-09-15',
            ]);
        }

        return compact('etab', 'annee', 'periode', 'classe', 'matiere', 'userEns', 'enseignant', 'affectation', 'userEleve1', 'eleve1', 'eleve2');
    }

    public function test_directeur_peut_activer_compte_utilisateur_eleve(): void
    {
        $ctx = $this->creerContexte();
        $directeur = User::factory()->create([
            'etablissement_id' => $ctx['etab']->id,
            'role' => Role::DIRECTEUR,
        ]);

        Sanctum::actingAs($directeur);

        $this->postJson("/api/eleves/{$ctx['eleve2']->id}/compte-utilisateur", [
            'email' => 'koffi.hounton@scolaris.test',
            'password' => 'Secret2026!',
        ])
            ->assertCreated()
            ->assertJsonPath('compte.email', 'koffi.hounton@scolaris.test')
            ->assertJsonPath('compte.role', 'eleve');

        $ctx['eleve2']->refresh();
        $this->assertNotNull($ctx['eleve2']->user_id);

        // Un second appel sur le même élève échoue (422)
        $this->postJson("/api/eleves/{$ctx['eleve2']->id}/compte-utilisateur", [
            'email' => 'autre@scolaris.test',
            'password' => 'Secret2026!',
        ])->assertStatus(422);
    }

    public function test_eleve_voit_uniquement_ses_notes_bulletins_publies_et_faits_partages(): void
    {
        $ctx = $this->creerContexte();

        // Évaluation publiée (visible)
        $evalPubliee = Evaluation::create([
            'etablissement_id' => $ctx['etab']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'titre' => 'Devoir 1 Maths',
            'type' => TypeEvaluation::DEVOIR,
            'date_evaluation' => '2025-11-10',
            'bareme' => 20,
            'statut' => StatutEvaluation::PUBLIEE,
        ]);
        Note::create([
            'etablissement_id' => $ctx['etab']->id,
            'evaluation_id' => $evalPubliee->id,
            'eleve_id' => $ctx['eleve1']->id,
            'valeur' => 15.5,
            'absent' => false,
            'saisi_par' => $ctx['userEns']->id,
        ]);

        // Évaluation brouillon (doit rester masquée)
        $evalBrouillon = Evaluation::create([
            'etablissement_id' => $ctx['etab']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'periode_id' => $ctx['periode']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'titre' => 'Interro brouillon',
            'type' => TypeEvaluation::INTERROGATION,
            'date_evaluation' => '2025-11-12',
            'bareme' => 20,
            'statut' => StatutEvaluation::BROUILLON,
        ]);
        Note::create([
            'etablissement_id' => $ctx['etab']->id,
            'evaluation_id' => $evalBrouillon->id,
            'eleve_id' => $ctx['eleve1']->id,
            'valeur' => 8.0,
            'absent' => false,
            'saisi_par' => $ctx['userEns']->id,
        ]);

        // Bulletin publié + bulletin brouillon
        $bulletinPublie = Bulletin::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve1']->id,
            'classe_id' => $ctx['classe']->id,
            'periode_id' => $ctx['periode']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'statut' => StatutBulletin::PUBLIE,
            'publie_le' => now(),
            'snapshot' => [
                'type' => 'periodique',
                'etablissement' => [
                    'id' => $ctx['etab']->id,
                    'nom' => $ctx['etab']->nom,
                    'code' => $ctx['etab']->code,
                    'email' => null,
                ],
                'annee_scolaire' => [
                    'id' => $ctx['annee']->id,
                    'libelle' => $ctx['annee']->libelle,
                ],
                'periode' => [
                    'id' => $ctx['periode']->id,
                    'numero' => 1,
                    'libelle' => 'Semestre 1',
                    'coefficient' => 1.0,
                ],
                'classe' => [
                    'id' => $ctx['classe']->id,
                    'libelle' => $ctx['classe']->libelle,
                ],
                'eleve' => [
                    'id' => $ctx['eleve1']->id,
                    'matricule' => $ctx['eleve1']->matricule,
                    'nom' => $ctx['eleve1']->nom,
                    'prenoms' => $ctx['eleve1']->prenoms,
                    'sexe' => 'F',
                    'date_naissance' => '2011-04-18',
                ],
                'effectif' => 2,
                'moyenne_generale' => 15.5,
                'rang' => 1,
                'statistiques' => ['moyenne_classe' => 13.75, 'plus_forte_moyenne' => 15.5, 'plus_faible_moyenne' => 12.0],
                'matieres' => [],
                'absences' => ['absences_justifiees' => 0, 'absences_non_justifiees' => 1, 'retards' => 0, 'total_heures' => 2],
                'decision' => 'Tableau d\'honneur',
            ],
        ]);

        $periode2 = Periode::create([
            'etablissement_id' => $ctx['etab']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'libelle' => 'Semestre 2',
            'numero' => 2,
            'date_debut' => '2026-02-01',
            'date_fin' => '2026-06-30',
            'est_cloturee' => false,
        ]);

        $bulletinBrouillon = Bulletin::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve1']->id,
            'classe_id' => $ctx['classe']->id,
            'periode_id' => $periode2->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'statut' => StatutBulletin::BROUILLON,
            'snapshot' => [
                'moyenne_generale' => 11.0,
                'rang' => 2,
                'effectif_classe' => 2,
                'matieres' => [],
            ],
        ]);

        $bulletinAutreEleve = Bulletin::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve2']->id,
            'classe_id' => $ctx['classe']->id,
            'periode_id' => $ctx['periode']->id,
            'annee_scolaire_id' => $ctx['annee']->id,
            'statut' => StatutBulletin::PUBLIE,
            'publie_le' => now(),
            'snapshot' => [
                'moyenne_generale' => 12.0,
                'rang' => 2,
                'effectif_classe' => 2,
                'matieres' => [],
            ],
        ]);

        // Faits : 1 partagé, 1 interne
        FaitEleve::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve1']->id,
            'date_fait' => '2025-11-15',
            'type' => 'felicitation',
            'gravite' => 'info',
            'titre' => 'Excellente participation en classe',
            'description' => 'Toujours active et sérieuse pendant les cours.',
            'visible_parent' => true,
        ]);
        FaitEleve::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve1']->id,
            'date_fait' => '2025-11-16',
            'type' => 'administratif',
            'gravite' => 'attention',
            'titre' => 'Note interne confidentielle',
            'description' => 'Réservée à la direction.',
            'visible_parent' => false,
        ]);

        // Absence
        Absence::create([
            'etablissement_id' => $ctx['etab']->id,
            'eleve_id' => $ctx['eleve1']->id,
            'classe_id' => $ctx['classe']->id,
            'periode_id' => $ctx['periode']->id,
            'date' => '2025-11-18',
            'type' => TypeAbsence::ABSENCE,
            'duree_minutes' => 120,
            'justifiee' => false,
            'motif' => null,
            'saisi_par_user_id' => $ctx['userEns']->id,
        ]);

        Sanctum::actingAs($ctx['userEleve1']);

        // Dashboard élève
        $this->getJson('/api/dashboard/eleve')
            ->assertOk()
            ->assertJsonPath('data.eleve.matricule', '2026-10001')
            ->assertJsonCount(1, 'data.notes_recentes')
            ->assertJsonPath('data.notes_recentes.0.evaluation_titre', 'Devoir 1 Maths')
            ->assertJsonCount(1, 'data.faits')
            ->assertJsonPath('data.faits.0.titre', 'Excellente participation en classe')
            ->assertJsonPath('data.dernier_bulletin.id', $bulletinPublie->id);

        // Notes détaillées : uniquement publiées
        $this->getJson('/api/eleve/notes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.valeur', 15.5);

        // Bulletins : uniquement publiés
        $this->getJson('/api/eleve/bulletins')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bulletinPublie->id);

        // Absences
        $this->getJson('/api/eleve/absences')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.justifiee', false);

        // PDF bulletin : autorisé sur le sien publié, refusé (403) sur brouillon ou autre élève
        $this->get("/api/bulletins/{$bulletinPublie->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/api/bulletins/{$bulletinBrouillon->id}/pdf")->assertForbidden();
        $this->get("/api/bulletins/{$bulletinAutreEleve->id}/pdf")->assertForbidden();

        // Isolation des rôles : l'élève ne peut accéder aux dashboards direction / parent / enseignant
        $this->getJson('/api/dashboard/directeur')->assertForbidden();
        $this->getJson('/api/dashboard/parent')->assertForbidden();
        $this->getJson('/api/dashboard/enseignant')->assertForbidden();
    }

    public function test_scolabot_eleve_repond_aux_notes_et_bloque_finances_et_autres_eleves(): void
    {
        $ctx = $this->creerContexte();

        Sanctum::actingAs($ctx['userEleve1']);

        $this->getJson('/api/scolabot/suggestions')
            ->assertOk()
            ->assertJsonPath('role', 'eleve')
            ->assertJsonPath('salutation', 'Bonjour, Afi');

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quelle est ma moyenne générale ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'eleve_moyennes');

        // Tentative d'accès aux finances / impayés bloquée
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quels sont les impayés de scolarité ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'acces_refuse');

        // Tentative d'accès aux notes d'un autre élève bloquée
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Donne-moi les notes des autres élèves de ma classe',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'acces_refuse');
    }
}
