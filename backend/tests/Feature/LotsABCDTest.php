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
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LotsABCDTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etab;
    private User $directeur;
    private User $parentUser;
    private User $eleveUser;
    private Eleve $eleve;
    private Classe $classe;
    private Matiere $matiere;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etab = Etablissement::create([
            'nom' => 'Lycée Scolaris Excellence',
            'code' => 'LSE-01',
            'type' => TypeEtablissement::LYCEE,
            'ville' => 'Cotonou',
            'est_actif' => true,
        ]);

        $this->directeur = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Directeur ABCD',
            'email' => 'dir.abcd@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::DIRECTEUR,
            'actif' => true,
        ]);

        $this->parentUser = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Parent ABCD',
            'email' => 'parent.abcd@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'actif' => true,
        ]);

        $parent = ParentEleve::create([
            'etablissement_id' => $this->etab->id,
            'user_id' => $this->parentUser->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Paul',
            'telephone' => '+2290197001122',
        ]);

        $this->eleveUser = User::create([
            'etablissement_id' => $this->etab->id,
            'name' => 'Eleve ABCD',
            'email' => 'eleve.abcd@scolaris.bj',
            'password' => bcrypt('password'),
            'role' => Role::ELEVE,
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

        $niveau = Niveau::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => '3ème',
            'ordre' => 4,
        ]);

        $this->classe = Classe::create([
            'etablissement_id' => $this->etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '3ème A',
        ]);

        $this->matiere = Matiere::create([
            'etablissement_id' => $this->etab->id,
            'libelle' => 'Mathématiques',
            'code' => 'MATH',
        ]);

        $this->eleve = Eleve::create([
            'etablissement_id' => $this->etab->id,
            'user_id' => $this->eleveUser->id,
            'matricule' => 'MAT-ABCD-01',
            'nom' => 'KOUASSI',
            'prenoms' => 'Junior',
            'sexe' => 'M',
            'date_naissance' => '2011-04-10',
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
            'classe_id' => $this->classe->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2025-09-16',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $p1 = Periode::create([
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
            'classe_id' => $this->classe->id,
            'periode_id' => $p1->id,
            'snapshot' => ['moyenne_generale' => 8.5, 'rang' => 1, 'effectif_classe' => 1],
        ]);
    }

    public function test_lot_a_decrochage_progression_orientation_livret_et_qcm(): void
    {
        Sanctum::actingAs($this->directeur);

        $this->getJson('/api/pedagogie/alertes-decrochage')
            ->assertOk()
            ->assertJsonPath('resume.total', 1);

        $this->getJson("/api/eleves/{$this->eleve->id}/progression")
            ->assertOk()
            ->assertJsonCount(1, 'points');

        $this->getJson("/api/eleves/{$this->eleve->id}/orientation")
            ->assertOk()
            ->assertJsonStructure(['avis_passage', 'filieres_suggerees']);

        $pdf = $this->get("/api/eleves/{$this->eleve->id}/livret-scolaire/pdf");
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));

        $qcmId = $this->postJson('/api/qcms', [
            'classe_id' => $this->classe->id,
            'matiere_id' => $this->matiere->id,
            'titre' => 'QCM Équations',
            'bareme' => 20,
            'questions' => [
                ['enonce' => '2 + 2 = ?', 'options' => ['3', '4', '5'], 'bonne_reponse_index' => 1, 'points' => 2],
            ],
        ])->assertCreated()->json('data.id');

        $qId = DB::table('qcm_questions')->where('qcm_id', $qcmId)->value('id');

        Sanctum::actingAs($this->eleveUser);
        $resQcm = $this->postJson("/api/qcms/{$qcmId}/soumettre", [
            'reponses' => [(string) $qId => 1],
        ])->assertCreated();
        $this->assertEquals(20.0, (float) $resQcm->json('data.note_sur_bareme'));
    }

    public function test_lot_b_qr_calendrier_rdv_sortie_et_materiel(): void
    {
        Sanctum::actingAs($this->directeur);

        $this->postJson('/api/pointage/qr', ['code' => 'MAT-ABCD-01'])
            ->assertCreated()
            ->assertJsonPath('data.type_personne', 'eleve');

        $this->getJson('/api/pointage/journal')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson('/api/calendrier', [
            'titre' => 'Compositions du 2e Semestre',
            'type' => 'composition',
            'date_debut' => '2026-05-10',
            'public_vitrine' => true,
        ])->assertCreated();

        $this->postJson('/api/autorisations-sortie', [
            'eleve_id' => $this->eleve->id,
            'date_sortie' => '2026-02-20',
            'heure_sortie' => '11:30',
            'motif' => 'Rendez-vous médical',
        ])->assertCreated();

        $this->postJson('/api/materiels', [
            'designation' => 'Vidéoprojecteur Epson',
            'quantite' => 2,
            'etat' => 'bon',
        ])->assertCreated();

        Sanctum::actingAs($this->parentUser);
        $this->postJson('/api/rendez-vous', [
            'enseignant_user_id' => $this->directeur->id,
            'eleve_id' => $this->eleve->id,
            'date_rdv' => '2026-03-05',
            'heure_debut' => '15:00',
            'motif' => 'Point sur les résultats',
        ])->assertCreated();
    }

    public function test_lot_c_et_lot_d_previsions_recherche_onboarding_demo_et_vitrine(): void
    {
        Sanctum::actingAs($this->directeur);

        $this->getJson('/api/finances/previsions-tresorerie')
            ->assertOk()
            ->assertJsonCount(3, 'projections');

        $this->getJson('/api/recherche-globale?q=KOUASSI')
            ->assertOk()
            ->assertJsonCount(1, 'eleves')
            ->assertJsonCount(1, 'parents');

        $this->getJson('/api/onboarding/statut')
            ->assertOk()
            ->assertJsonStructure(['etapes', 'progression_pct']);

        $this->getJson('/api/public/etablissements/LSE-01/vitrine')
            ->assertOk()
            ->assertJsonPath('etablissement.nom', 'Lycée Scolaris Excellence');

        $this->postJson('/api/auth/demo', ['role' => 'directeur'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }
}
