<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MarcheBeninModulesTest extends TestCase
{
    use RefreshDatabase;

    private function creerContexte(): array
    {
        $etab = Etablissement::create([
            'nom' => 'Complexe Scolaire Cotonou',
            'type' => 'lycee',
            'code' => 'CSC-BJ-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2026-2027',
            'regime' => 'trimestriel',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-07-15',
            'est_courante' => true,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '6ème',
            'cycle' => 'premier_cycle',
            'ordre' => 7,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '6ème A',
            'effectif_max' => 45,
        ]);

        $matiere = Matiere::create([
            'etablissement_id' => $etab->id,
            'code' => 'MATH',
            'libelle' => 'Mathématiques',
            'categorie' => 'scientifique',
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);

        $userEns = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);
        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userEns->id,
            'nom' => 'ADJANOH',
            'prenoms' => 'Brice',
            'sexe' => 'M',
            'specialite' => 'Mathématiques',
        ]);

        Affectation::create([
            'etablissement_id' => $etab->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'annee_scolaire_id' => $annee->id,
        ]);

        return compact('etab', 'annee', 'niveau', 'classe', 'matiere', 'directeur', 'userEns', 'enseignant');
    }

    public function test_rh_vacations_calcul_etat_paie_et_pdf(): void
    {
        $ctx = $this->creerContexte();
        Sanctum::actingAs($ctx['directeur']);

        $this->postJson('/api/rh/contrats', [
            'enseignant_id' => $ctx['enseignant']->id,
            'type_contrat' => 'vacataire',
            'salaire_mensuel_fcfa' => 0,
            'taux_horaire_fcfa' => 5000,
        ])->assertCreated();

        $mois = now()->format('Y-m');
        $this->postJson('/api/rh/heures', [
            'enseignant_id' => $ctx['enseignant']->id,
            'classe_id' => $ctx['classe']->id,
            'matiere_id' => $ctx['matiere']->id,
            'date_cours' => now()->toDateString(),
            'heures' => 6,
            'valider_immediatement' => true,
        ])->assertCreated();

        $this->getJson("/api/rh/etat-paie?mois={$mois}")
            ->assertOk()
            ->assertJsonPath('data.masse_salariale_fcfa', 30000)
            ->assertJsonPath('data.lignes.0.net_a_payer_fcfa', 30000);

        $this->get("/api/rh/etat-paie/pdf?mois={$mois}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_depenses_et_budget_calcul_solde_net(): void
    {
        $ctx = $this->creerContexte();
        Sanctum::actingAs($ctx['directeur']);

        $this->putJson('/api/budgets', [
            'budgets' => [
                ['categorie' => 'electricite_eau', 'montant_prevu_fcfa' => 200000],
            ],
        ])->assertOk();

        $this->postJson('/api/depenses', [
            'categorie' => 'electricite_eau',
            'libelle' => 'Facture SBEE Octobre',
            'montant_fcfa' => 85000,
            'date_depense' => now()->toDateString(),
            'beneficiaire' => 'SBEE',
        ])->assertCreated();

        $this->getJson('/api/depenses')
            ->assertOk()
            ->assertJsonPath('data.bilan.total_depenses_fcfa', 85000)
            ->assertJsonPath('data.bilan.total_budget_prevu_fcfa', 200000);
    }

    public function test_pre_inscription_publique_et_validation_en_un_clic(): void
    {
        $ctx = $this->creerContexte();

        $this->getJson('/api/public/etablissements/CSC-BJ-01')
            ->assertOk()
            ->assertJsonPath('data.nom', 'Complexe Scolaire Cotonou');

        $piece = UploadedFile::fake()->create('acte.pdf', 50, 'application/pdf');
        $sub = $this->post('/api/public/pre-inscriptions/CSC-BJ-01', [
            'niveau_souhaite_id' => $ctx['niveau']->id,
            'nom_eleve' => 'TOSSOU',
            'prenoms_eleve' => 'Nadia',
            'sexe' => 'F',
            'date_naissance' => '2014-05-20',
            'lieu_naissance' => 'Cotonou',
            'nom_parent' => 'TOSSOU',
            'prenoms_parent' => 'Marc',
            'telephone_parent' => '+229 01 97 22 33 44',
            'piece_justificative' => $piece,
        ])->assertCreated();

        $preId = $sub->json('data.id');

        Sanctum::actingAs($ctx['directeur']);
        $this->postJson("/api/pre-inscriptions/{$preId}/valider", [
            'classe_id' => $ctx['classe']->id,
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['eleve_id', 'matricule']]);

        $this->assertTrue(Eleve::withoutGlobalScopes()->where('nom', 'TOSSOU')->exists());
    }

    public function test_primaire_edt_auto_et_circulaires(): void
    {
        $ctx = $this->creerContexte();
        Sanctum::actingAs($ctx['directeur']);

        // 1. Cycle Primaire CI -> CM2
        $this->postJson('/api/niveaux/initialiser-primaire')
            ->assertCreated()
            ->assertJsonPath('data.crees', 6);

        // 2. Génération automatique EDT sans conflit
        $this->postJson('/api/emploi-du-temps/generer-auto', [
            'classe_id' => $ctx['classe']->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.creneaux_crees', 1);

        // 3. Circulaire officielle visible par l'enseignant
        $this->postJson('/api/circulaires', [
            'cible' => 'tous',
            'titre' => 'Réunion de rentrée',
            'contenu' => 'Rendez-vous samedi à 9h.',
            'priorite' => 'importante',
        ])->assertCreated();

        Sanctum::actingAs($ctx['userEns']);
        $this->getJson('/api/circulaires')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Réunion de rentrée');
    }
}
