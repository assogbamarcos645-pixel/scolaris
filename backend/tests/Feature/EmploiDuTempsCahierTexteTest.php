<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmploiDuTempsCahierTexteTest extends TestCase
{
    use RefreshDatabase;

    private function creerContexte(): array
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Moderne Test',
            'type' => 'ceg',
            'code' => 'CMT-EDT-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2026-2027',
            'regime' => 'semestriel',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-07-15',
            'est_courante' => true,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '3ème',
            'cycle' => 'premier_cycle',
            'ordre' => 4,
        ]);

        $classeA = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '3ème A',
            'effectif_max' => 45,
        ]);

        $classeB = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '3ème B',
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
            'nom' => 'DOSSOU',
            'prenoms' => 'Alain',
            'sexe' => 'M',
            'specialite' => 'Mathématiques',
        ]);

        Affectation::create([
            'etablissement_id' => $etab->id,
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classeA->id,
            'matiere_id' => $matiere->id,
            'annee_scolaire_id' => $annee->id,
        ]);

        $userEleve = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ELEVE,
        ]);
        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userEleve->id,
            'matricule' => '2026-50001',
            'nom' => 'KOUASSI',
            'prenoms' => 'Aya',
            'sexe' => 'F',
            'date_naissance' => '2012-03-10',
            'lieu_naissance' => 'Cotonou',
        ]);
        Inscription::create([
            'etablissement_id' => $etab->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classeA->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2026-09-15',
        ]);

        return compact('etab', 'annee', 'classeA', 'classeB', 'matiere', 'directeur', 'userEns', 'enseignant', 'userEleve', 'eleve');
    }

    public function test_creation_creneau_et_detection_conflits_classe_enseignant_salle(): void
    {
        $ctx = $this->creerContexte();
        Sanctum::actingAs($ctx['directeur']);

        // 1. Création valide
        $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $ctx['classeA']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'jour_semaine' => 1,
            'heure_debut' => '08:00',
            'heure_fin' => '10:00',
            'salle' => 'Salle 101',
        ])->assertCreated()->assertJsonPath('data.jour_libelle', 'Lundi');

        // 2. Conflit même classe
        $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $ctx['classeA']->id,
            'matiere_id' => $ctx['matiere']->id,
            'jour_semaine' => 1,
            'heure_debut' => '09:00',
            'heure_fin' => '11:00',
            'salle' => 'Salle 102',
        ])->assertStatus(422);

        // 3. Conflit même enseignant dans une autre classe
        $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $ctx['classeB']->id,
            'matiere_id' => $ctx['matiere']->id,
            'enseignant_id' => $ctx['enseignant']->id,
            'jour_semaine' => 1,
            'heure_debut' => '09:00',
            'heure_fin' => '10:30',
            'salle' => 'Salle 103',
        ])->assertStatus(422);

        // 4. Conflit même salle
        $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $ctx['classeB']->id,
            'matiere_id' => $ctx['matiere']->id,
            'jour_semaine' => 1,
            'heure_debut' => '08:30',
            'heure_fin' => '09:30',
            'salle' => 'Salle 101',
        ])->assertStatus(422);

        // 5. L'élève voit son emploi du temps et ScolaBot répond
        Sanctum::actingAs($ctx['userEleve']);
        $this->getJson('/api/emploi-du-temps')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/scolabot/messages', ['message' => 'Quel est mon emploi du temps ?'])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'eleve_emploi_du_temps');
    }

    public function test_cahier_de_texte_enseignant_et_visibilite_eleve_scolabot(): void
    {
        $ctx = $this->creerContexte();
        Sanctum::actingAs($ctx['userEns']);

        // Enseignant peut créer sur sa classe affectée (3ème A)
        $this->postJson('/api/cahier-texte', [
            'classe_id' => $ctx['classeA']->id,
            'matiere_id' => $ctx['matiere']->id,
            'date_seance' => '2026-10-05',
            'titre' => 'Théorème de Thalès',
            'contenu' => 'Démonstration et applications directes.',
            'devoirs' => 'Exercices 4 et 5 page 42',
            'date_limite_devoir' => '2026-10-08',
            'publie' => true,
        ])->assertCreated();

        // Enseignant bloqué (403) sur une classe non affectée (3ème B)
        $this->postJson('/api/cahier-texte', [
            'classe_id' => $ctx['classeB']->id,
            'matiere_id' => $ctx['matiere']->id,
            'date_seance' => '2026-10-05',
            'titre' => 'Test non autorisé',
            'contenu' => 'Contenu',
        ])->assertForbidden();

        // L'élève voit le devoir et ScolaBot le retrouve
        Sanctum::actingAs($ctx['userEleve']);
        $this->getJson('/api/cahier-texte')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Théorème de Thalès');

        $this->postJson('/api/scolabot/messages', ['message' => 'Quels sont mes devoirs cette semaine ?'])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'eleve_devoirs');
    }
}
